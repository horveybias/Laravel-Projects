<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Notifications\PostCreatedNotification;
use App\Notifications\VerifyEmailNotification;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send welcome notification to a new user.
     */
    public function sendWelcomeNotification(User $user): void
    {
        try {
            $user->notify(new WelcomeNotification());
            Log::info("Welcome notification sent to user {$user->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send welcome notification to user {$user->id}: {$e->getMessage()}");
        }
    }

    /**
     * Send post creation notification to all users.
     */
    public function notifyPostCreation(Post $post): void
    {
        try {
            // Get all users except the post author
            $users = User::where('id', '!=', $post->user_id)->get();

            foreach ($users as $user) {
                $user->notify(new PostCreatedNotification($post));
            }

            Log::info("Post created notification sent for post {$post->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send post created notification: {$e->getMessage()}");
        }
    }

    /**
     * Send post creation notification to specific users.
     */
    public function notifyPostCreationToUsers(Post $post, array $userIds): void
    {
        try {
            $users = User::whereIn('id', $userIds)->get();

            foreach ($users as $user) {
                $user->notify(new PostCreatedNotification($post));
            }

            Log::info("Post created notification sent to specific users for post {$post->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send post created notification to users: {$e->getMessage()}");
        }
    }

    /**
     * Send email verification notification.
     */
    public function sendVerifyEmailNotification(User $user): void
    {
        try {
            $user->notify(new VerifyEmailNotification());
            Log::info("Email verification notification sent to user {$user->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send email verification notification to user {$user->id}: {$e->getMessage()}");
        }
    }

    /**
     * Send password reset notification.
     */
    public function sendPasswordResetNotification(User $user, string $token): void
    {
        try {
            $user->notify(new PasswordResetNotification($token));
            Log::info("Password reset notification sent to user {$user->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send password reset notification to user {$user->id}: {$e->getMessage()}");
        }
    }

    /**
     * Notify multiple users.
     */
    public function notifyUsers(array $userIds, $notification): void
    {
        try {
            $users = User::whereIn('id', $userIds)->get();

            foreach ($users as $user) {
                $user->notify($notification);
            }

            Log::info("Notification sent to " . count($userIds) . " users");
        } catch (\Exception $e) {
            Log::error("Failed to notify users: {$e->getMessage()}");
        }
    }

    /**
     * Send notification to all users.
     */
    public function notifyAllUsers($notification): void
    {
        try {
            User::chunk(100, function ($users) use ($notification) {
                foreach ($users as $user) {
                    $user->notify($notification);
                }
            });

            Log::info("Notification sent to all users");
        } catch (\Exception $e) {
            Log::error("Failed to notify all users: {$e->getMessage()}");
        }
    }
}
