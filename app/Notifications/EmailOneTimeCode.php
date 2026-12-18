<?php

namespace App\Notifications;

use App\Support\SupportContact;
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
        $replyTo = SupportContact::replyTo();

        return (new MailMessage)
            ->replyTo($replyTo['address'], $replyTo['name'])
            ->subject('Your Pooja Go verification code: ' . $this->code)
            ->greeting('Namaste' . (!empty($notifiable->name) ? ' ' . $notifiable->name : '') . ',')
            ->line('Use this code to verify your email address on Pooja Go:')
            ->line('**' . $this->code . '**')
            ->line('The code is valid for 10 minutes. Never share it with anyone, including Pooja Go staff.')
            ->line('If you did not try to sign up or sign in, you can ignore this email.')
            ->salutation("Regards,\nTeam Pooja Go")
            // Same text as above, shown on the Pooja Go email layout.
            ->view('emails.auth.notification', [
                'title' => 'Your verification code',
                'eyebrow' => 'Verify your email',
                'preheader' => 'Your Pooja Go code is ' . $this->code . '. It is valid for 10 minutes.',
                'lead' => 'Use this code to verify your email address on Pooja Go:',
                'code' => $this->code,
                'notes' => [
                    'The code is valid for 10 minutes. Never share it with anyone, including Pooja Go staff.',
                    'If you did not try to sign up or sign in, you can ignore this email.',
                ],
            ]);
    }
}
