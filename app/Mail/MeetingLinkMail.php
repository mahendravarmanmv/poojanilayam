<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\PriestBooking;

/**
 * "Your Google Meet link", for a customer or priest whose booking email had to leave without the link.
 * Sent by App\Services\Meetings\MeetingLinkSender.
 */
class MeetingLinkMail extends TransactionalMail
{
    /** @param  array{url: ?string, when: string}  $meet */
    public function __construct(public Booking|PriestBooking $booking, public array $meet, public bool $toPriest = false)
    {
    }

    public function subjectLine(): string
    {
        return 'Your Google Meet link: ' . $this->service() . ', ' . $this->meet['when'];
    }

    protected function preheader(): string
    {
        return 'Open this link at the time of the pooja to join online.';
    }

    protected function template(): string
    {
        return 'emails.bookings.meeting-link';
    }

    protected function templateData(): array
    {
        $b = $this->booking;
        $direct = $b instanceof PriestBooking;
        $priest = $direct ? $b->pujariProfile : $b->assignedPriest();

        return [
            'name' => $this->toPriest ? $priest?->display_name : self::firstName($direct ? $b->first_name : $b->devotee_name),
            'service' => $this->service(),
            'meet' => $this->meet,
            'toPriest' => $this->toPriest,
            'details' => [
                'Booking number' => $direct ? $b->booking_number : $b->booking_id,
                'Pooja' => $this->service(),
                'Date & time' => $this->meet['when'],
                $this->toPriest ? 'Devotee' : 'Priest' => $this->toPriest
                    ? ($direct ? trim($b->first_name . ' ' . $b->last_name) : $b->devotee_name)
                    : $priest?->display_name,
            ],
        ];
    }

    private function service(): string
    {
        return (string) (($this->booking instanceof PriestBooking
            ? $this->booking->service_name
            : ($this->booking->pooja?->name ?: $this->booking->templePooja?->pooja?->name)) ?: 'Pooja');
    }
}
