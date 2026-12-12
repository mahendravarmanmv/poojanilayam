<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email with the one-time password reset link (valid for 60 minutes).
 */
class PasswordResetLink extends Notification
{
    public function __construct(private readonly string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your Pooja Go password')
            ->greeting('Namaste' . (!empty($notifiable->name) ? ' ' . $notifiable->name : '') . ',')
            ->line('We received a request to reset the password for your Pooja Go account.')
            ->action('Reset Password', $this->url)
            ->line('This link is valid for 60 minutes and can be used only once.')
            ->line('If you did not ask for a password reset, you can ignore this email. Your password will not change.')
            ->salutation("Regards,\nTeam Pooja Go");
    }
}
