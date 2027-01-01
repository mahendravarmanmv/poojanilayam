<?php

namespace App\Support;

use App\Mail\TransactionalMail;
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
 *  - "sync":  straight away (default; works on every host),
 *  - "defer": after the response has gone to the browser (only where the server keeps
 *             PHP running after the response; LiteSpeed hosting can drop it silently),
 *  - "queue": through the queue (only with a queue worker running).
 */
class SafeMail
{
    /**
     * Send a mailable to one customer. Returns false when there is no usable address.
     *
     * @param  array<string, scalar|null>  $context  ids only (booking number, order number...), for the log
     * @param  ?\Closure  $onSent  runs once the email has been handed to the mail server (never when it failed)
     */
    public static function send(?string $to, Mailable $mail, array $context = [], ?\Closure $onSent = null): bool
    {
        $to = self::cleanAddress($to);
        if ($to === null) {
            return false;
        }

        self::dispatch(function () use ($to, $mail, $context, $onSent) {
            if (self::mode() === 'queue') {
                Mail::to($to)->queue($mail);
                $onSent?->__invoke();

                return;
            }

            // A copy taken before sending: building the email fills in its sender.
            $fallback = $mail instanceof TransactionalMail && $mail->supportSender() ? clone $mail : null;

            try {
                Mail::to($to)->send($mail);
            } catch (\Throwable $e) {
                if ($fallback === null) {
                    throw $e;
                }

                // The support sender (e.g. info@) was refused, for example not yet verified in Brevo:
                // send the same email once more from the default address, so the customer still gets it.
                Log::warning('Support sender refused; sending from the default address instead.', $context + [
                    'email' => class_basename($mail),
                    'error' => class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 300),
                ]);
                $fallback->useDefaultSender = true;
                Mail::to($to)->send($fallback);
            }
            $onSent?->__invoke();
        }, $mail::class, $context + ['to_domain' => self::domainOf($to)]);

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
        }, $notification::class, $context + ['to_domain' => self::domainOf(
            method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail', $notification) : null
        )]);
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

    /** Only the part after "@" (gmail.com), so the log never holds a customer's address. */
    private static function domainOf(mixed $address): ?string
    {
        if (is_array($address)) {
            // ["a@b.com"] or ["a@b.com" => "Name"]
            $key = array_key_first($address);
            $address = is_string($key) ? $key : ($address[$key] ?? null);
        }

        $address = self::cleanAddress($address);

        return $address === null ? null : strtolower(substr(strrchr($address, '@'), 1));
    }

    public static function cleanAddress(mixed $address): ?string
    {
        $address = is_string($address) ? trim($address) : '';

        return $address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    private static function mode(): string
    {
        $mode = (string) config('mail.delivery', 'sync');

        if ($mode === 'queue' && config('queue.default') === 'sync') {
            return 'sync';
        }

        // Outside a web request there is no "after the response": send now.
        if ($mode === 'defer' && app()->runningInConsole()) {
            return 'sync';
        }

        return in_array($mode, ['sync', 'defer', 'queue'], true) ? $mode : 'sync';
    }

    private static function dispatch(\Closure $send, string $what, array $context): void
    {
        $guarded = function () use ($send, $what, $context) {
            try {
                $send();
                // One line per email handed to the mail server, so sends can be checked in laravel.log.
                Log::info('Transactional email sent.', $context + ['email' => class_basename($what)]);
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
