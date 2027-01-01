<?php

namespace App\Mail;

use App\Models\Booking;

/**
 * Sent once, when the PayU payment for a pooja booking is verified.
 * $needsResolution: the money arrived but the slot had filled up meanwhile (our team follows up).
 */
class PoojaBookingConfirmedMail extends TransactionalMail
{
    /** @param  ?array{url: ?string, when: string}  $meet  from BookingMeetings::details() */
    public function __construct(public Booking $booking, public bool $needsResolution = false, public ?array $meet = null)
    {
    }

    public function subjectLine(): string
    {
        return $this->needsResolution
            ? 'Payment received for booking ' . $this->booking->booking_id . ' - we will contact you'
            : 'Pooja booking confirmed: ' . $this->poojaName() . ' (' . $this->booking->booking_id . ')';
    }

    protected function preheader(): string
    {
        return $this->needsResolution
            ? 'Your payment is safe. The time slot filled up just before it went through, so our team will call you.'
            : 'Your pooja is booked for ' . self::istDateTime($this->booking->booking_date, $this->booking->start_time) . '.';
    }

    protected function template(): string
    {
        return 'emails.bookings.pooja-confirmed';
    }

    protected function templateData(): array
    {
        $b = $this->booking->loadMissing(['assignments.pujariProfile', 'pooja', 'templePooja.temple', 'address', 'extras', 'customerProfile.user']);

        return [
            'name' => self::firstName($b->devotee_name ?: $b->customerProfile?->user?->name),
            'needsResolution' => $this->needsResolution,
            'meet' => $this->meet,
            'priest' => $b->assignedPriest()?->display_name,
            'details' => self::details($b),
            'amounts' => self::amounts($b),
            'total' => self::money($b->total_amount),
            'url' => route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $b->booking_id ?: $b->id]),
        ];
    }

    private function poojaName(): string
    {
        return (string) ($this->booking->pooja?->name ?: $this->booking->templePooja?->pooja?->name ?: 'Pooja');
    }

    /** @return array<string, ?string> */
    public static function details(Booking $b): array
    {
        $address = $b->address
            ? collect([$b->address->recipient_name, $b->address->address_line_1, $b->address->address_line_2, $b->address->landmark,
                trim($b->address->city . ', ' . $b->address->state . ' ' . $b->address->postal_code, ', '), $b->address->phone])
                ->filter(fn ($line) => filled($line))->implode("\n")
            : null;

        return [
            'Booking reference' => (string) ($b->booking_id ?: $b->id),
            'Pooja' => $b->pooja?->name ?: $b->templePooja?->pooja?->name,
            'Package' => $b->package_name,
            'Date & time' => self::istDateTime($b->booking_date, $b->start_time),
            'Mode' => $b->serviceModeLabel(),
            'Temple' => $b->templePooja?->temple?->name,
            'Priest' => $b->assignedPriest()?->display_name,
            'Devotee' => $b->devotee_name,
            'Your address' => $address,
        ];
    }

    /** @return array<string, string> */
    public static function amounts(Booking $b): array
    {
        $rows = ['Pooja (' . ($b->package_name ?: 'package') . ')' => self::money($b->pooja_amount)];

        foreach ($b->extras as $extra) {
            $rows['Add-on: ' . $extra->name . ((int) $extra->quantity > 1 ? ' x ' . $extra->quantity : '')] = self::money($extra->total_price);
        }
        if ((float) $b->discount_amount > 0) {
            $rows['Discount'] = '- ' . self::money($b->discount_amount);
        }
        if ((float) $b->tax_amount > 0) {
            $rows['Taxes'] = self::money($b->tax_amount);
        }

        return $rows;
    }
}
