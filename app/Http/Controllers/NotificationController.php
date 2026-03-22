<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;

class NotificationController extends Controller
{
    /**
     * Initialize the controller with NotificationService.
     */
    public function __construct(private NotificationService $notificationService)
    {
    }

    /**
     * Get all notifications for the authenticated user.
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Get unread notifications for the authenticated user.
     */
    public function getUnreadNotifications(Request $request): JsonResponse
    {
        $notifications = $request->user()->unreadNotifications()->paginate(20);

        return response()->json([
            'success' => true,
            'count' => $request->user()->unreadNotifications()->count(),
            'data' => $notifications,
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
        ]);
    }

    /**
     * Delete a notification.
     */
    public function deleteNotification(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted',
        ]);
    }

    /**
     * Delete all notifications.
     */
    public function deleteAllNotifications(Request $request): JsonResponse
    {
        $request->user()->notifications()->delete();

        return response()->json([
            'success' => true,
            'message' => 'All notifications deleted',
        ]);
    }

    /**
     * Send a test welcome notification to a user.
     */
    public function sendTestWelcomeNotification(Request $request): JsonResponse
    {
        $user = User::find($request->input('user_id', $request->user()->id));

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $this->notificationService->sendWelcomeNotification($user);

        return response()->json([
            'success' => true,
            'message' => 'Welcome notification sent',
        ]);
    }

    /**
     * Get notification statistics.
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $user = $request->user();

        $stats = [
            'total_notifications' => $user->notifications()->count(),
            'unread_notifications' => $user->unreadNotifications()->count(),
            'read_notifications' => $user->notifications()->whereNotNull('read_at')->count(),
            'last_notification' => $user->notifications()->latest()->first(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
