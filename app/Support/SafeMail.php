<?php

namespace App\Support;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification as NotificationFacade;

use function Illuminate\Support\defer;

/**
 * The one way Pooja Go sends a transactional email.
 *
 * An email is never allowed to break what the customer is doing: a bad address, a mail
 * server that is down or a template error is caught and logged (without the address or
 * any secret), and the page carries on.
 *
 * When the email leaves is set by config('mail.delivery'):
 *  - "defer": after the response has gone to the browser (default; no slow pages),
 *  - "sync":  straight away,
 *  - "queue": through the queue (only with a queue worker running).
 */
class SafeMail
{
    /**
     * Send a mailable to one customer. Returns false when there is no usable address.
     *
     * @param  array<string, scalar|null>  $context  ids only (booking number, order number...), for the log
     */
    public static function send(?string $to, Mailable $mail, array $context = []): bool
    {
        $to = self::cleanAddress($to);
        if ($to === null) {
            return false;
        }

        self::dispatch(function () use ($to, $mail) {
            $pending = Mail::to($to);
            self::mode() === 'queue' ? $pending->queue($mail) : $pending->send($mail);
        }, $mail::class, $context);

        return true;
    }

    /** Send a mailable to the Pooja Go team (see adminAddress()). */
    public static function toAdmin(Mailable $mail, array $context = []): bool
    {
        return self::send(self::adminAddress(), $mail, $context);
    }

    /** Send a notification (e.g. the OTP or password reset email) to a user or an on-demand address. */
    public static function notify(object $notifiable, Notification $notification, array $context = []): void
    {
        self::dispatch(function () use ($notifiable, $notification) {
            if (self::mode() === 'queue') {
                $notifiable->notify($notification);
            } else {
                // notifyNow: never queued, even if the notification class is made queueable later.
                method_exists($notifiable, 'notifyNow')
                    ? $notifiable->notifyNow($notification)
                    : NotificationFacade::sendNow($notifiable, $notification);
            }
        }, $notification::class, $context);
    }

    /**
     * Where admin alerts go: MAIL_ADMIN_ADDRESS, else BOOKING_ALERT_EMAIL, else the support inbox (MAIL_SUPPORT_ADDRESS).
     */
    public static function adminAddress(): ?string
    {
        foreach ([config('mail.admin_address'), config('booking.admin_alert_email'), SupportContact::supportAddress()] as $candidate) {
            if ($address = self::cleanAddress($candidate)) {
                return $address;
            }
        }

        return null;
    }

    public static function cleanAddress(mixed $address): ?string
    {
        $address = is_string($address) ? trim($address) : '';

        return $address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    private static function mode(): string
    {
        $mode = (string) config('mail.delivery', 'defer');

        if ($mode === 'queue' && config('queue.default') === 'sync') {
            return 'sync';
        }

        // Outside a web request there is no "after the response": send now.
        if ($mode === 'defer' && app()->runningInConsole()) {
            return 'sync';
        }

        return in_array($mode, ['sync', 'defer', 'queue'], true) ? $mode : 'defer';
    }

    private static function dispatch(\Closure $send, string $what, array $context): void
    {
        $guarded = function () use ($send, $what, $context) {
            try {
                $send();
            } catch (\Throwable $e) {
                Log::warning('Transactional email could not be sent.', $context + [
                    'email' => class_basename($what),
                    'error' => class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 300),
                ]);
            }
        };

        if (self::mode() === 'defer') {
            defer($guarded, always: true);

            return;
        }

        $guarded();
    }
}
