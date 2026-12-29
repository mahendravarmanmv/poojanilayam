<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\PriestBooking;
use App\Models\PujariProfile;

/**
 * Tells a priest about a pooja they must perform, or that it is cancelled. The admin panel sends
 * the same emails when the team assigns or changes a priest (admin repo: App\Mail\PoojaPriestMail).
 *
 * The priest gets what the privacy policy says: name, phone, service address, date and time and
 * sankalpam details. Never the amount paid or the customer's email.
 */
class PriestBookingNoticeMail extends TransactionalMail
{
    public function __construct(public PujariProfile $priest, public Booking|PriestBooking $booking, public bool $cancelled = false)
    {
    }

    public function subjectLine(): string
    {
        return ($this->cancelled ? 'Booking cancelled: ' : 'New booking for you: ') . $this->service() . ', ' . $this->startsAt();
    }

    protected function preheader(): string
    {
        return $this->cancelled ? 'You do not need to go. Your time is free again.' : 'Please keep this time free. The details are inside.';
    }

    protected function template(): string
    {
        return 'emails.priests.booking-notice';
    }

    protected function templateData(): array
    {
        return [
            'name' => $this->priest->display_name,
            'cancelled' => $this->cancelled,
            'service' => $this->service(),
            'when' => $this->startsAt(),
            'details' => $this->cancelled
                ? array_slice($this->rows(), 0, 4)
                : $this->rows(),
            'sankalpam' => $this->cancelled ? [] : $this->sankalpam(),
        ];
    }

    private function service(): string
    {
        return (string) (($this->booking instanceof PriestBooking
            ? $this->booking->service_name
            : ($this->booking->pooja?->name ?: $this->booking->templePooja?->pooja?->name)) ?: 'Pooja');
    }

    private function startsAt(): string
    {
        return (string) self::istDateTime($this->booking->booking_date, $this->booking->start_time);
    }

    /** @return array<string, ?string> the first four rows are enough to recognise a cancelled booking */
    private function rows(): array
    {
        $b = $this->booking;

        if ($b instanceof PriestBooking) {
            return [
                'Booking number' => $b->booking_number,
                'Pooja' => $this->service(),
                'Date & time' => $this->startsAt(),
                'Devotee' => trim($b->first_name . ' ' . $b->last_name),
                'Duration' => $b->duration_minutes ? $b->duration_minutes . ' minutes' : null,
                'Devotee mobile' => $b->mobile,
                'Address' => PriestBookingConfirmedMail::details($b)['Address'],
            ];
        }

        $shared = PoojaBookingConfirmedMail::details($b);
        $minutes = $b->pooja?->duration_minutes;

        return [
            'Booking number' => $shared['Booking reference'],
            'Pooja' => $this->service(),
            'Date & time' => $this->startsAt(),
            'Devotee' => $b->devotee_name,
            'Duration' => $minutes ? $minutes . ' minutes' : null,
            'Devotee mobile' => $b->devotee_phone,
            'Address' => $shared['Pooja address'] ?: 'Not given. Our team will tell you the place.',
            'Temple' => $shared['Temple'],
            'Package' => $b->package_name ? $b->package_name . ($b->package_includes_samagri ? ' (samagri included)' : ' (samagri not included)') : null,
            'Add-ons' => $b->extras->map(fn ($extra) => $extra->name . ((int) $extra->quantity > 1 ? ' x ' . $extra->quantity : ''))->implode("\n"),
        ];
    }

    /** @return array<string, ?string> */
    private function sankalpam(): array
    {
        if ($this->booking instanceof PriestBooking) {
            return array_filter(['Names, gotram and nakshatram' => $this->booking->sankalpam]);
        }

        $s = $this->booking instanceof Booking ? $this->booking->sankalpam : null;

        return $s ? [
            'Gotram' => $s->gotram,
            'Nakshatram' => $s->nakshatram,
            'Family members' => $s->members->sortBy('sort_order')->map(fn ($m) => $m->name . ($m->relationship ? ' (' . $m->relationship . ')' : ''))->implode("\n"),
            'Purpose' => collect([$s->purpose_type ? ucfirst(str_replace('_', ' ', $s->purpose_type)) : null, $s->purpose_details])->filter()->implode("\n"),
            'Language' => $s->language?->name,
            'Special requests' => $s->special_instructions,
        ] : [];
    }
}
