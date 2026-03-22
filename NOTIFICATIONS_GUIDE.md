# Laravel Notifications Setup Guide

This document explains how to use Laravel Notifications in your application.

## Overview

Laravel Notifications provide a simple way to notify users across multiple channels (email, SMS, Slack, database, etc.). Your application is configured with:

- **Mail Channel** - Email notifications
- **Database Channel** - Store notifications in the database
- **Queue Support** - Async notification delivery

## Notification Classes

The following notification classes have been created:

### 1. WelcomeNotification
Sent when a new user registers.
- **Channels**: Mail + Database
- **Triggered**: On user registration

```php
use App\Notifications\WelcomeNotification;

$user->notify(new WelcomeNotification());
```

### 2. PostCreatedNotification
Sent when a new post is published.
- **Channels**: Mail + Database
- **Triggered**: After a post is created

```php
use App\Notifications\PostCreatedNotification;

$user->notify(new PostCreatedNotification($post));
```

### 3. VerifyEmailNotification
Sent for email verification.
- **Channels**: Mail
- **Triggered**: User registration

```php
use App\Notifications\VerifyEmailNotification;

$user->notify(new VerifyEmailNotification());
```

### 4. PasswordResetNotification
Sent for password reset requests.
- **Channels**: Mail
- **Triggered**: Password reset request

```php
use App\Notifications\PasswordResetNotification;

$user->notify(new PasswordResetNotification($resetToken));
```

## NotificationService

A service class is available to handle common notification operations:

```php
use App\Services\NotificationService;

class MyController extends Controller
{
    public function __construct(private NotificationService $service)
    {
    }

    public function example()
    {
        // Send welcome notification
        $this->service->sendWelcomeNotification($user);

        // Notify all users of a new post
        $this->service->notifyPostCreation($post);

        // Notify specific users
        $this->service->notifyPostCreationToUsers($post, [1, 2, 3]);

        // Send email verification
        $this->service->sendVerifyEmailNotification($user);

        // Send password reset
        $this->service->sendPasswordResetNotification($user, $token);

        // Notify multiple users
        $this->service->notifyUsers([1, 2, 3], $notification);

        // Notify all users
        $this->service->notifyAllUsers($notification);
    }
}
```

## API Endpoints

### Get Notifications
- **Endpoint**: `GET /api/notifications`
- **Auth**: Required
- **Description**: Get all notifications for authenticated user (paginated)

### Get Unread Notifications
- **Endpoint**: `GET /api/notifications/unread`
- **Auth**: Required
- **Description**: Get unread notifications only

### Get Statistics
- **Endpoint**: `GET /api/notifications/statistics`
- **Auth**: Required
- **Description**: Get notification statistics (total, unread, read, last)

### Mark as Read
- **Endpoint**: `PATCH /api/notifications/{id}/read`
- **Auth**: Required
- **Description**: Mark a single notification as read

### Mark All as Read
- **Endpoint**: `PATCH /api/notifications/read-all`
- **Auth**: Required
- **Description**: Mark all notifications as read

### Delete Notification
- **Endpoint**: `DELETE /api/notifications/{id}`
- **Auth**: Required
- **Description**: Delete a single notification

### Delete All Notifications
- **Endpoint**: `DELETE /api/notifications`
- **Auth**: Required
- **Description**: Delete all notifications

### Send Test Welcome Notification
- **Endpoint**: `POST /api/notifications/test/welcome`
- **Auth**: Required
- **Body**: `{ "user_id": 1 }` (optional)
- **Description**: Send a test welcome notification

## Database Setup

A migration file has been created for storing notifications:
```bash
php artisan migrate
```

This creates the `notifications` table with the following structure:
- `id` - UUID primary key
- `type` - Notification class name
- `notifiable_type` - Polymorphic relationship type
- `notifiable_id` - Polymorphic relationship ID
- `data` - JSON data payload
- `read_at` - When the notification was read
- `created_at` - Notification creation time
- `updated_at` - Notification update time

## Creating Custom Notifications

To create a new notification:

```bash
php artisan make:notification MyNotification
```

Then implement the notification class:

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private $data)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Notification Subject')
            ->greeting("Hello {$notifiable->name},")
            ->line('Your notification message here.')
            ->action('Action Text', url('/action-url'))
            ->line('Thank you!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Notification Title',
            'message' => 'Notification message',
            'type' => 'custom_type',
        ];
    }
}
```

## Sending Notifications

### Direct Method
```php
$user->notify(new MyNotification($data));
```

### Using Notification Facade
```php
use Illuminate\Support\Facades\Notification;

Notification::send($user, new MyNotification($data));
Notification::send($users, new MyNotification($data)); // Multiple users
```

### Via NotificationService
```php
$this->notificationService->notifyUsers([1, 2, 3], new MyNotification($data));
```

## Queuing

All notifications are queued by default for better performance. Messages are placed on the `notifications` queue.

To process queued notifications:
```bash
php artisan queue:work
```

## Configuration

Mail configuration is in `config/mail.php`. Currently set to `log` driver for development.

For production, configure your preferred mail driver:
- **SMTP** - Standard email
- **Mailgun** - Mailgun integration
- **SES** - AWS SES
- **Postmark** - Postmark integration
- **Resend** - Resend integration

## User Notifications Methods

Available methods on the User model (via `Notifiable` trait):

```php
// Get all notifications
$user->notifications();

// Get unread notifications
$user->unreadNotifications();

// Check if has unread
$user->unreadNotifications()->count();

// Mark as read
$notification->markAsRead();

// Mark all as read
$user->unreadNotifications()->update(['read_at' => now()]);

// Delete notification
$notification->delete();

// Delete all notifications
$user->notifications()->delete();
```

## Best Practices

1. **Always use the Service** - Use `NotificationService` for consistency
2. **Queue Notifications** - Keep `ShouldQueue` interface for better performance
3. **Protect Sensitive Data** - Don't include passwords or tokens in database notifications
4. **Use Proper Channels** - Choose appropriate channels (email for verification, database for in-app)
5. **Handle Errors** - The service includes try-catch blocks for error handling
6. **Log Events** - All operations are logged for debugging
7. **Use Chunking** - For notifying all users, the service uses chunking to avoid memory issues

## Testing Notifications

Use the test endpoint to send a welcome notification:

```bash
curl -X POST http://localhost:8000/api/notifications/test/welcome \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

Or with a specific user:

```bash
curl -X POST http://localhost:8000/api/notifications/test/welcome \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1}'
```

## Troubleshooting

### Notifications not sending
- Check if queue worker is running: `php artisan queue:work`
- Verify mail configuration in `.env`
- Check logs in `storage/logs/`

### Database notifications not appearing
- Run migrations: `php artisan migrate`
- Verify `notifications` table exists
- Check database connection

### Email not delivering
- Verify MAIL_MAILER setting in `.env`
- Check mail server credentials
- Review application logs

## References

- [Laravel Notifications Documentation](https://laravel.com/docs/notifications)
- [Mail Configuration](https://laravel.com/docs/mail)
- [Queuing Guide](https://laravel.com/docs/queues)
