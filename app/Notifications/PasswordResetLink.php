<?php

namespace App\Notifications;

use App\Support\SupportContact;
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
        $replyTo = SupportContact::replyTo();

        return (new MailMessage)
            ->replyTo($replyTo['address'], $replyTo['name'])
            ->subject('Reset your Pooja Go password')
            ->greeting('Namaste' . (!empty($notifiable->name) ? ' ' . $notifiable->name : '') . ',')
            ->line('We received a request to reset the password for your Pooja Go account.')
            ->action('Reset Password', $this->url)
            ->line('This link is valid for 60 minutes and can be used only once.')
            ->line('If you did not ask for a password reset, you can ignore this email. Your password will not change.')
            ->salutation("Regards,\nTeam Pooja Go")
            // Same text as above, shown on the Pooja Go email layout.
            ->view('emails.auth.notification', [
                'title' => 'Reset your password',
                'eyebrow' => 'Password reset',
                'preheader' => 'Use the link inside to choose a new password. It is valid for 60 minutes.',
                'lead' => 'We received a request to reset the password for your Pooja Go account.',
                'notes' => [
                    'This link is valid for 60 minutes and can be used only once.',
                    'If you did not ask for a password reset, you can ignore this email. Your password will not change.',
                ],
            ]);
    }
}
