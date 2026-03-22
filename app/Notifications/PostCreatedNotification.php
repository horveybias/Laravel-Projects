<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected Post $post)
    {
        $this->onQueue('notifications');
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Post: {$this->post->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line('A new post has been published by ' . $this->post->author->name . '.')
            ->line('Title: ' . $this->post->title)
            ->action('View Post', url("/posts/{$this->post->id}"))
            ->line('Thank you for staying connected!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Post',
            'message' => "A new post '{$this->post->title}' has been published.",
            'post_id' => $this->post->id,
            'type' => 'post_created',
        ];
    }
}
