<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\WelcomeNotification;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Auth controller for authentication endpoints.
 * Per 07_api_specification.md §2
 */
class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Register a new user.
     * POST /auth/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'petugas',
        ]);

        try {
            $user->notify(new WelcomeNotification());
        } catch (\Throwable $e) {
            Log::error('Failed to send welcome email: ' . $e->getMessage());
        }

        // Auto-login: Create token immediately after registration
        $deviceName = $request->input('device_name', 'default');
        $token = $user->createToken($deviceName);

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'register',
            'model_type' => 'User',
            'model_id' => $user->id,
            'new_values' => [
                'email' => $user->email,
                'device_name' => $deviceName,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ],
            message: 'Registrasi berhasil. Selamat datang!',
            code: 201
        );
    }

    /**
     * Login user and create token.
     * POST /auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $normalizedEmail = strtolower(trim((string) $request->email));
        $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            ActivityLog::create([
                'user_id' => $user?->id,
                'action' => 'login_failed',
                'model_type' => 'User',
                'model_id' => $user?->id,
                'new_values' => [
                    'email' => $request->email,
                    'reason' => 'invalid_credentials',
                    'device_name' => $request->input('device_name', 'default'),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->errorResponse(
                message: 'Email atau password salah',
                code: 401
            );
        }

        // Delete old tokens for this device
        $deviceName = $request->device_name ?? 'default';
        $user->tokens()->where('name', $deviceName)->delete();

        // Create new token
        $token = $user->createToken($deviceName);
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'login_success',
            'model_type' => 'User',
            'model_id' => $user->id,
            'new_values' => [
                'email' => $user->email,
                'device_name' => $deviceName,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => now()->addDays(7)->toIso8601String(),
            ],
            message: 'Login berhasil'
        );
    }

    /**
     * Logout user (revoke current token).
     * POST /auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        ActivityLog::log('logout', 'User', $request->user()->id, [
            'token_name' => $request->user()->currentAccessToken()?->name,
        ]);
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(
            message: 'Logout berhasil'
        );
    }

    /**
     * Get current authenticated user.
     * GET /auth/me
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            data: ['user' => new UserResource($request->user())]
        );
    }

    /**
     * Update user profile information.
     * POST /auth/update-profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);

        $user->update($request->only('name', 'email'));

        return $this->successResponse(
            data: ['user' => new UserResource($user)],
            message: 'Profil berhasil diperbarui'
        );
    }

    /**
     * Change user password and revoke other device sessions.
     * POST /auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse(
                message: 'Kata sandi saat ini tidak sesuai',
                code: 422
            );
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        // Revoke all other active device tokens while preserving current session
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId !== null) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        ActivityLog::log('change_password', 'User', $user->id, [
            'ip' => $request->ip(),
        ]);

        try {
            $user->notify(new PasswordChangedNotification(
                methodLabel: 'Menu Ubah Kata Sandi',
                ipAddress: $request->ip()
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to send password changed notification: ' . $e->getMessage());
        }

        return $this->successResponse(message: 'Kata sandi berhasil diubah');
    }

    /**
     * Forgot password request (secure token-based flow).
     * Never alters the user's password before email ownership is verified,
     * and never returns passwords or tokens in unauthenticated HTTP responses.
     * POST /auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        $email = strtolower(trim((string) $request->input('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Anti-enumeration: return identical success message whether email exists or not
        if (!$user) {
            return $this->successResponse(
                data: ['email_sent' => true, 'mode' => 'token'],
                message: 'Jika email terdaftar, kode pemulihan kata sandi telah dikirim ke kotak masuk Anda.'
            );
        }

        $token = Password::broker()->createToken($user);

        try {
            $user->notify(new ResetPasswordNotification($token));
        } catch (\Throwable $e) {
            Log::error('Failed to send reset password email: ' . $e->getMessage());
            ActivityLog::log('forgot_password_email_failed', 'User', $user->id, [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(
                message: 'Layanan email sedang mengalami gangguan. Silakan coba kembali beberapa saat lagi atau hubungi administrator.',
                code: 503
            );
        }

        ActivityLog::log('forgot_password_token_sent', 'User', $user->id, [
            'email' => $user->email,
            'ip' => $request->ip(),
        ]);

        return $this->successResponse(
            data: ['email_sent' => true, 'mode' => 'token'],
            message: 'Jika email terdaftar, kode pemulihan kata sandi telah dikirim ke kotak masuk Anda.'
        );
    }

    /**
     * Reset password using verified broker token.
     * POST /auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $resetUser = null;
        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) use (&$resetUser) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();
                // Revoke all old tokens after password recovery
                $user->tokens()->delete();
                $resetUser = $user;
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if ($resetUser instanceof User) {
                ActivityLog::log('password_reset_completed', 'User', $resetUser->id, [
                    'ip' => $request->ip(),
                ]);

                try {
                    $resetUser->notify(new PasswordChangedNotification(
                        methodLabel: 'Pemulihan Token Email (Lupa Password)',
                        ipAddress: $request->ip()
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Failed to send password reset confirmation: ' . $e->getMessage());
                }
            }

            return $this->successResponse(message: 'Kata sandi berhasil diatur ulang. Silakan login kembali.');
        }

        return $this->errorResponse(
            message: 'Token tidak valid atau kadaluarsa.',
            code: 400
        );
    }
}
