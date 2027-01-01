<?php

namespace App\Mail;

use App\Models\PriestBooking;

/**
 * Sent once, when the PayU payment for a priest booking is verified.
 * A booking "under review" (payment_review) is paid but its slot clashed; our team confirms it.
 */
class PriestBookingConfirmedMail extends TransactionalMail
{
    /** @param  ?array{url: ?string, when: string}  $meet  from BookingMeetings::details() */
    public function __construct(public PriestBooking $booking, public ?array $meet = null)
    {
    }

    public function underReview(): bool
    {
        return $this->booking->booking_status === 'payment_review';
    }

    public function subjectLine(): string
    {
        return $this->underReview()
            ? 'Payment received for priest booking ' . $this->booking->booking_number . ' - we will confirm shortly'
            : 'Priest booking confirmed: ' . ($this->booking->service_name ?: 'Priest service') . ' (' . $this->booking->booking_number . ')';
    }

    protected function preheader(): string
    {
        return $this->underReview()
            ? 'Your payment is safe. Our team is confirming the priest\'s time and will contact you.'
            : 'Your priest is booked for ' . self::istDateTime($this->booking->booking_date, $this->booking->start_time) . '.';
    }

    protected function template(): string
    {
        return 'emails.bookings.priest-confirmed';
    }

    protected function templateData(): array
    {
        $b = $this->booking->loadMissing('pujariProfile');

        return [
            'name' => self::firstName($b->first_name),
            'underReview' => $this->underReview(),
            'meet' => $this->meet,
            'details' => self::details($b),
            'amounts' => self::amounts($b),
            'total' => self::money($b->total_amount),
            'url' => route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $b->booking_number]),
        ];
    }

    /** @return array<string, ?string> */
    public static function details(PriestBooking $b): array
    {
        return [
            'Booking number' => $b->booking_number,
            'Service' => $b->service_name,
            'Priest' => $b->pujariProfile?->display_name,
            'Date & time' => self::istDateTime($b->booking_date, $b->start_time),
            'Duration' => $b->duration_minutes ? $b->duration_minutes . ' minutes' : null,
            'Booked by' => trim($b->first_name . ' ' . $b->last_name),
            'Your address' => collect([$b->address, trim($b->city . ', ' . $b->state . ' ' . $b->pincode, ', ')])->filter(fn ($l) => filled($l))->implode("\n"),
            'Sankalpam' => $b->sankalpam,
        ];
    }

    /** @return array<string, string> */
    public static function amounts(PriestBooking $b): array
    {
        $rows = ['Service charge' => self::money($b->service_amount)];

        foreach ((array) $b->tax_details as $tax) {
            if (is_array($tax) && isset($tax['amount']) && (float) $tax['amount'] > 0) {
                $rows[(string) ($tax['name'] ?? 'Tax') . (isset($tax['percentage']) ? ' (' . rtrim(rtrim(number_format((float) $tax['percentage'], 2), '0'), '.') . '%)' : '')] = self::money($tax['amount']);
            }
        }
        if (count($rows) === 1 && (float) $b->tax_amount > 0) {
            $rows['Taxes'] = self::money($b->tax_amount);
        }

        return $rows;
    }
}
