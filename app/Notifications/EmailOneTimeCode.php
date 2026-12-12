<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email with the 6-digit verification code (valid for 10 minutes).
 */
class EmailOneTimeCode extends Notification
{
    public function __construct(private readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Pooja Go verification code: ' . $this->code)
            ->greeting('Namaste' . (!empty($notifiable->name) ? ' ' . $notifiable->name : '') . ',')
            ->line('Use this code to verify your email address on Pooja Go:')
            ->line('**' . $this->code . '**')
            ->line('The code is valid for 10 minutes. Never share it with anyone, including Pooja Go staff.')
            ->line('If you did not try to sign up or sign in, you can ignore this email.')
            ->salutation("Regards,\nTeam Pooja Go");
    }
}
