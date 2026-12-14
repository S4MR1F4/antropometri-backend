<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    /**
     * Get user notifications with accurate total unread count.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $query = $user->notifications();
        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate($perPage);
        $unreadCount = $user->unreadNotifications()->count();

        return $this->successResponse(
            data: [
                'notifications' => $notifications->items(),
                'unread_count' => $unreadCount,
                'pagination' => [
                    'total' => $notifications->total(),
                    'last_page' => $notifications->lastPage(),
                    'current_page' => $notifications->currentPage(),
                    'per_page' => $notifications->perPage(),
                ],
            ]
        );
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->successResponse(
            data: [
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
            message: 'Notifikasi ditandai sudah dibaca'
        );
    }

    /**
     * Mark all notifications as read using a single bulk SQL update (O(1)).
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->successResponse(
            data: ['unread_count' => 0],
            message: 'Semua notifikasi ditandai sudah dibaca'
        );
    }
}
