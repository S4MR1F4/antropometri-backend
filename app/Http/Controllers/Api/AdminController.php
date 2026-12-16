<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use App\Notifications\PasswordResetNotification;
use App\Services\DataRetentionService;
use App\Services\NotificationService;
use App\Services\StatisticsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * AdminController per 07_api_specification.md §6
 * Extended with full user CRUD for Phase 4
 */
class AdminController extends Controller
{
    use ApiResponse;

    private const PRIMARY_ADMIN_EMAIL = 'antropometri@samrifa.com';

    public function __construct(
        protected StatisticsService $statisticsService,
        protected DataRetentionService $dataRetentionService,
        protected NotificationService $notificationService
    ) {
    }

    /**
     * Get dashboard statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        $stats = $this->statisticsService->getDashboardStats($request->only(['from_date', 'to_date', 'category']));

        return $this->successResponse(
            data: $stats,
            message: 'Statistik dashboard berhasil dimuat'
        );
    }

    /**
     * List all users.
     */
    public function users(Request $request): JsonResponse
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 500);
        $users = $query->paginate($perPage);
        $currentUser = $request->user();

        $users->getCollection()->transform(function (User $user) use ($currentUser) {
            $data = $user->toArray();
            $data['is_current_user'] = $currentUser && $user->id === $currentUser->id;
            $data['is_primary'] = $this->isPrimaryAdminAccount($user);
            $data['can_manage'] = $this->canManageUser($currentUser, $user);

            return $data;
        });

        return $this->successResponse(
            data: [
                'users' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ]
        );
    }

    /**
     * Create a new user (petugas).
     */
    public function storeUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|min:3|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'sometimes|in:petugas,admin',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                message: 'Data tidak valid',
                errors: $validator->errors()->toArray(),
                code: 422
            );
        }

        $plainPassword = (string) $request->input('password');
        $user = User::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => Hash::make($plainPassword),
            'role' => $request->input('role', 'petugas'),
        ]);

        ActivityLog::log('admin_create_user', 'User', $user->id, $user->toArray());

        $emailSent = false;
        try {
            $user->notify(new AccountCreatedNotification($plainPassword, $request->user()?->name));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::warning('Failed to send account created email: ' . $e->getMessage());
        }

        return $this->successResponse(
            data: [
                'user' => $user,
                'email_sent' => $emailSent,
            ],
            message: $emailSent
                ? 'Petugas berhasil ditambahkan dan email aktivasi telah dikirim.'
                : 'Petugas berhasil ditambahkan.',
            code: 201
        );
    }

    /**
     * Update an existing user.
     */
    public function updateUser(Request $request, User $user): JsonResponse
    {
        if (!$this->canManageUser($request->user(), $user)) {
            return $this->primaryAccountDeniedResponse();
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|min:3|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|string|min:8|confirmed',
            'role' => 'sometimes|in:petugas,admin',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                message: 'Data tidak valid',
                errors: $validator->errors()->toArray(),
                code: 422
            );
        }

        $oldValues = $user->toArray();
        $oldRole = $user->role;

        $updateData = $request->only(['name', 'email', 'role']);
        $passwordChanged = $request->filled('password');
        if ($passwordChanged) {
            $updateData['password'] = Hash::make($request->input('password'));
        }

        $user->update($updateData);

        // Revoke active Sanctum tokens when password or role changes
        if ($passwordChanged || ($request->filled('role') && $request->input('role') !== $oldRole)) {
            $user->tokens()->delete();
        }

        ActivityLog::log(
            'admin_update_user',
            'User',
            $user->id,
            $user->fresh()->toArray(),
            $oldValues
        );

        return $this->successResponse(
            data: ['user' => $user->fresh()],
            message: 'User berhasil diperbarui'
        );
    }

    /**
     * Delete a user (soft delete).
     */
    public function destroyUser(User $user): JsonResponse
    {
        if (!$this->canManageUser(auth()->user(), $user)) {
            return $this->primaryAccountDeniedResponse();
        }

        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return $this->errorResponse(
                message: 'Tidak dapat menghapus akun sendiri',
                code: 403
            );
        }

        $oldValues = $user->toArray();
        try {
            $reassigned = $this->dataRetentionService->reassignUserDataToAdmin($user);
        } catch (\RuntimeException $e) {
            return $this->errorResponse(
                message: $e->getMessage(),
                code: 422
            );
        }

        $user->tokens()->delete();
        $user->delete();

        ActivityLog::log('admin_delete_user', 'User', $user->id, $reassigned, $oldValues);

        return $this->successResponse(
            message: 'User berhasil dihapus'
        );
    }

    /**
     * Reset a user's password to a temporary one and notify via email + database.
     * POST /admin/users/{user}/reset-password
     */
    public function resetPassword(User $user): JsonResponse
    {
        if (!$this->canManageUser(request()->user(), $user)) {
            return $this->primaryAccountDeniedResponse();
        }

        request()->validate([
            'password' => ['sometimes', 'string', 'min:8'],
        ]);

        $newPassword = request()->filled('password')
            ? request()->input('password')
            : Str::random(10);

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        // Revoke active sessions so old tokens cannot remain logged in
        $user->tokens()->delete();

        try {
            $adminName = request()->user()?->name;
            $user->notify(new PasswordResetNotification($newPassword, $adminName));

            ActivityLog::log('admin_reset_user_password', 'User', $user->id);

            return $this->successResponse(
                data: [
                    'email_sent' => true,
                    'new_password' => $newPassword,
                ],
                message: "Kata sandi untuk {$user->name} berhasil direset dan dikirim ke emailnya."
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send reset email: ' . $e->getMessage());
            ActivityLog::log('admin_reset_user_password_email_failed', 'User', $user->id, [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return $this->successResponse(
                data: [
                    'email_sent' => false,
                    'new_password' => $newPassword,
                ],
                message: 'Password berhasil direset, tetapi email gagal dikirim. Admin dapat menyalin password baru.'
            );
        }
    }

    /**
     * Trigger summary report email & notification dispatch to Admins and/or Petugas on demand.
     * POST /admin/reports/send-email
     */
    public function sendSummaryReport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'period' => 'sometimes|in:daily,weekly,monthly',
            'audience' => 'sometimes|in:all,admin,petugas',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                message: 'Parameter laporan tidak valid',
                errors: $validator->errors()->toArray(),
                code: 422
            );
        }

        $summary = $this->notificationService->dispatchPeriodicSummaryReports(
            period: (string) $request->input('period', 'weekly'),
            fromDate: $request->input('from_date'),
            toDate: $request->input('to_date'),
            audience: (string) $request->input('audience', 'all'),
        );

        return $this->successResponse(
            data: $summary,
            message: "Laporan ringkasan berhasil dikirim ke {$summary['total_sent']} penerima ({$summary['sent_admins']} admin, {$summary['sent_petugas']} petugas)."
        );
    }

    private function primaryAdminEmail(): string
    {
        return strtolower((string) config('app.primary_admin_email', self::PRIMARY_ADMIN_EMAIL));
    }

    private function isPrimaryAdminAccount(User $user): bool
    {
        return strtolower($user->email) === $this->primaryAdminEmail();
    }

    private function canManageUser(?User $actor, User $target): bool
    {
        if (!$actor) {
            return false;
        }

        if (!$this->isPrimaryAdminAccount($target)) {
            return true;
        }

        return $actor->id === $target->id;
    }

    private function primaryAccountDeniedResponse(): JsonResponse
    {
        return $this->errorResponse(
            message: 'Akun utama hanya dapat diubah oleh pemilik akun utama.',
            code: 403
        );
    }
}
