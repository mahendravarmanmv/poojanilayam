<?php

namespace App\Mail;

use App\Support\SafeMail;
use App\Support\SupportContact;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Base for every Pooja Go email: branded layout (resources/views/emails/layout.blade.php),
 * subject + preheader, and small formatting helpers (rupees, Indian time).
 *
 * Queue-ready (Queueable + SerializesModels) but not ShouldQueue: App\Support\SafeMail
 * decides how each email leaves (config mail.delivery).
 */
abstract class TransactionalMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public const TZ = 'Asia/Kolkata';

    abstract public function subjectLine(): string;

    abstract protected function template(): string;

    /** @return array<string, mixed> */
    abstract protected function templateData(): array;

    /** One-line summary shown by inbox lists next to the subject. */
    protected function preheader(): string
    {
        return '';
    }

    /**
     * Customer emails send replies to the support inbox (App\Support\SupportContact::replyTo).
     * Team alerts turn this off and set the customer as Reply-To instead.
     */
    protected function repliesGoToSupport(): bool
    {
        return true;
    }

    /**
     * Support emails (Contact Us, tickets) are sent from the support inbox (config mail.support_from).
     * SafeMail turns this off to send the email again from the default address if that sender is refused.
     */
    protected function sendsFromSupport(): bool
    {
        return false;
    }

    /** Set by SafeMail for its one retry from the default "from" address. */
    public bool $useDefaultSender = false;

    /** The support sender this email goes out from, or null for the default "from" address. */
    public function supportSender(): ?Address
    {
        if (! $this->sendsFromSupport() || $this->useDefaultSender) {
            return null;
        }

        $address = SafeMail::cleanAddress(config('mail.support_from.address'));
        $name = config('mail.support_from.name');

        return $address ? new Address($address, is_string($name) && trim($name) !== '' ? trim($name) : null) : null;
    }

    public function envelope(): Envelope
    {
        $replyTo = [];

        if ($this->repliesGoToSupport() && empty($this->replyTo)) {
            $support = SupportContact::replyTo();
            $replyTo[] = new Address($support['address'], $support['name']);
        }

        return new Envelope(from: $this->supportSender(), subject: $this->subjectLine(), replyTo: $replyTo);
    }

    public function content(): Content
    {
        return new Content(view: $this->template(), with: $this->templateData() + ['preheader' => $this->preheader()]);
    }

    public static function money(float|int|string|null $amount): string
    {
        return '₹' . number_format((float) $amount, 2);
    }

    /** "Sat, 20 Dec 2026, 6:30 AM IST" from a stored IST date and time. */
    public static function istDateTime(mixed $date, ?string $time = null): ?string
    {
        if (! $date) {
            return null;
        }

        $day = $date instanceof CarbonInterface ? $date->format('Y-m-d') : Carbon::parse((string) $date)->format('Y-m-d');
        $moment = Carbon::parse($day . ' ' . ($time ?: '00:00:00'), self::TZ);

        return $time ? $moment->format('D, j M Y, g:i A') . ' IST' : $moment->format('D, j M Y');
    }

    /** A UTC timestamp shown in Indian time. */
    public static function istTimestamp(?CarbonInterface $at): ?string
    {
        return $at ? $at->copy()->timezone(self::TZ)->format('j M Y, g:i A') . ' IST' : null;
    }

    public static function firstName(?string $name): string
    {
        $first = trim((string) strtok(trim((string) $name), ' '));

        return $first !== '' ? $first : 'Devotee';
    }
}
