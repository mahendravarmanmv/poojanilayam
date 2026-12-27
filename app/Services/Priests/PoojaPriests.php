<?php

namespace App\Services\Priests;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingStatusHistory;
use App\Models\Pooja;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Who performs a pooja booked from the Poojas pages.
 *
 * Only priests who perform the pooja count: those ticked for it in the admin panel, or while
 * nobody is ticked, those whose own services name it.
 *
 * The devotee may pick one of them who is free at the chosen time. The pick is kept as a
 * "requested" assignment and becomes "assigned" once the payment is confirmed. Without a
 * pick, one of them who is free is assigned at that moment. Nobody free: the booking stays "confirmed"
 * and the team assigns a priest in the admin panel.
 *
 * All dates and times here are Indian time, as booking slots and priest hours are saved.
 */
class PoojaPriests
{
    /** Paid pooja bookings in these states keep their assigned priest busy. */
    private const BUSY_STATUSES = ['confirmed', 'assigned', 'in_progress', 'completed'];

    public function __construct(private readonly PriestSlotService $slots)
    {
    }

    /** Priests shown on the website: the same rule as the Priests pages. */
    public static function visible(): Builder
    {
        return PujariProfile::query()
            ->where('is_active', true)
            ->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved');
    }

    /**
     * Times taken by pooja bookings: [priest id => [['2026-12-14', '09:00:00', '10:30:00'], ...]].
     * A priest picked in an unpaid booking is held only while that booking holds its slot.
     *
     * @param  int|null  $exceptCustomerProfileId  leaves out this devotee's own unpaid bookings
     */
    public static function poojaTimes(array $priestIds, string $from, string $to, ?int $exceptBookingId = null, ?int $exceptCustomerProfileId = null): array
    {
        return BookingAssignment::query()
            ->join('bookings as b', 'b.id', '=', 'booking_assignments.booking_id')
            ->leftJoin('poojas as p', 'p.id', '=', 'b.pooja_id')
            ->whereNull('b.deleted_at')
            ->whereIn('booking_assignments.pujari_profile_id', $priestIds)
            ->where('booking_assignments.is_primary', true)
            ->whereBetween('b.booking_date', [$from, $to])
            ->when($exceptBookingId, fn ($query) => $query->where('b.id', '!=', $exceptBookingId))
            ->where(fn ($query) => $query
                ->where(fn ($paid) => $paid
                    ->whereIn('b.status', self::BUSY_STATUSES)
                    ->where('booking_assignments.status', '!=', BookingAssignment::REQUESTED))
                ->orWhere(fn ($unpaid) => $unpaid
                    ->where('b.status', 'pending_payment')
                    ->when($exceptCustomerProfileId, fn ($own) => $own->where('b.customer_profile_id', '!=', $exceptCustomerProfileId))
                    ->whereExists(fn ($lock) => $lock->selectRaw('1')->from('booking_slot_locks as l')
                        ->whereColumn('l.booking_id', 'b.id')
                        ->whereNull('l.released_at')
                        ->where(fn ($open) => $open->whereNull('l.expires_at')->orWhere('l.expires_at', '>', now())))))
            ->toBase()
            ->get(['booking_assignments.pujari_profile_id as priest_id', 'b.booking_date', 'b.start_time', 'b.end_time', 'p.duration_minutes'])
            ->groupBy('priest_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => [substr((string) $row->booking_date, 0, 10), (string) $row->start_time, self::endOf((string) $row->start_time, (string) $row->end_time, $row->duration_minutes)])->all())
            ->all();
    }

    /**
     * Priests who perform this pooja, are open and have no other booking for the whole time,
     * the most experienced first.
     */
    public function free(Pooja $pooja, string $date, string $start, string $end, ?int $exceptBookingId = null, ?int $exceptCustomerProfileId = null, ?array $onlyIds = null): Collection
    {
        $day = Carbon::parse($date, PriestSlotService::TIMEZONE)->startOfDay();
        [$start, $end] = [self::clock($start), self::endOf($start, $end, $pooja->duration_minutes)];
        $ticked = Pooja::priestTicksAvailable() ? $pooja->priests()->pluck('pujari_profiles.id')->map(fn ($id) => (int) $id)->all() : [];

        $priests = self::visible()
            ->when($onlyIds !== null, fn ($query) => $query->whereKey($onlyIds))
            ->with(['availabilities', 'user.profile', 'languages.language', 'services' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->filter(fn (PujariProfile $priest) => $ticked !== []
                ? in_array($priest->id, $ticked, true)
                : $priest->services->contains(fn ($service) => self::samePooja($pooja->name, $service->service_name)))
            ->filter(fn (PujariProfile $priest) => $this->isOpen($priest, $day, $start, $end));

        if ($priests->isEmpty()) {
            return collect();
        }

        $ids = $priests->pluck('id')->all();
        $direct = PriestBooking::query()
            ->whereIn('pujari_profile_id', $ids)
            ->where('booking_date', $day->toDateString())
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->where(fn ($query) => $query
                ->whereIn('booking_status', PriestSlotService::HOLDING_STATUSES)
                ->orWhere(fn ($pending) => $pending
                    ->where('booking_status', 'pending_payment')
                    ->where('payment_expires_at', '>', now())))
            ->pluck('pujari_profile_id')->map(fn ($id) => (int) $id)->all();
        $poojas = self::poojaTimes($ids, $day->toDateString(), $day->toDateString(), $exceptBookingId, $exceptCustomerProfileId);

        return $priests
            ->reject(fn (PujariProfile $priest) => in_array($priest->id, $direct, true)
                || collect($poojas[$priest->id] ?? [])->contains(fn ($taken) => $start < $taken[2] && $end > $taken[1]))
            ->sortBy([
                fn ($a, $b) => (int) $b->experience_years <=> (int) $a->experience_years,
                fn ($a, $b) => $a->id <=> $b->id,
            ])
            ->values();
    }

    /**
     * Settles the priest of a booking that has just been paid. Safe to call again.
     *
     * @return string assigned | unavailable (the picked priest is no longer free) | none | skipped
     */
    public function assign(int $bookingId): string
    {
        return DB::transaction(function () use ($bookingId) {
            // Booking first, then priests in one order: the priest booking form locks the same priest
            // rows, so two bookings can never both take a priest for the same time.
            $booking = Booking::query()->lockForUpdate()->find($bookingId);
            if (! $booking || $booking->status !== 'confirmed' || ! $booking->pooja_id) {
                return 'skipped';
            }

            // Nothing may be read before this lock, or a booking made a moment ago would go unseen.
            self::visible()->orderBy('id')->lockForUpdate()->get(['id']);

            $current = BookingAssignment::query()->where('booking_id', $booking->id)->where('is_primary', true)->first();
            if ($current && $current->status !== BookingAssignment::REQUESTED) {
                return 'skipped';
            }

            $free = $this->free($booking->pooja, $booking->booking_date->toDateString(), (string) $booking->start_time, (string) $booking->end_time,
                $booking->id, null, $current ? [$current->pujari_profile_id] : null);

            if ($free->isEmpty()) {
                if ($current) {
                    $this->history($booking, 'confirmed', 'The priest you chose is no longer available for this pooja at this time. Our team will contact you to arrange another priest.');
                }

                return $current ? 'unavailable' : 'none';
            }

            $priest = $current ? $free->first() : $this->bestFor($booking, $free);

            BookingAssignment::query()->updateOrCreate(
                ['booking_id' => $booking->id, 'is_primary' => true],
                ['pujari_profile_id' => $priest->id, 'assigned_by_user_id' => null, 'status' => 'assigned', 'assigned_at' => now()]
            );
            $booking->update(['status' => 'assigned']);
            $this->history($booking, 'assigned', 'Priest assigned: ' . $priest->display_name . ($current ? ', as you asked.' : '.'));

            return 'assigned';
        }, 3);
    }

    /** The devotee's city first, then whoever has the fewest poojas ahead. */
    private function bestFor(Booking $booking, Collection $free): PujariProfile
    {
        $city = Str::lower(trim((string) $booking->address?->city));
        $ahead = BookingAssignment::query()
            ->whereIn('pujari_profile_id', $free->pluck('id'))
            ->where('status', '!=', BookingAssignment::REQUESTED)
            ->whereHas('booking', fn ($query) => $query
                ->whereIn('status', self::BUSY_STATUSES)
                ->where('booking_date', '>=', PriestSlotService::today()->toDateString()))
            ->selectRaw('pujari_profile_id, COUNT(*) as total')->groupBy('pujari_profile_id')
            ->pluck('total', 'pujari_profile_id');
        $near = fn ($priest) => $city !== '' && str_contains(Str::lower((string) $priest->location), $city);

        // free() already put the most experienced first; that order stays for equals.
        return $free->sortBy([
            fn ($a, $b) => $near($b) <=> $near($a),
            fn ($a, $b) => (int) ($ahead[$a->id] ?? 0) <=> (int) ($ahead[$b->id] ?? 0),
        ])->first();
    }

    /** The whole time fits one "available" window of the priest and touches no "unavailable" one. */
    private function isOpen(PujariProfile $priest, Carbon $day, string $start, string $end): bool
    {
        $windows = $priest->availabilities->filter(fn ($item) => $item->start_time && $item->end_time && $this->slots->appliesTo($item, $day));

        return $windows->contains(fn ($item) => $item->status === 'available'
                && self::clock($item->start_time) <= $start && self::clock($item->end_time) >= $end)
            && ! $windows->contains(fn ($item) => $item->status === 'unavailable'
                && $start < self::clock($item->end_time) && $end > self::clock($item->start_time));
    }

    /**
     * Priests type their services freely ("Grah Pravesh", "Griha Pravesham"), so names are compared
     * by their consonants, without the word pooja. Every word of the pooja must be found.
     */
    public static function samePooja(string $pooja, string $service): bool
    {
        $words = function (string $name): array {
            $name = strtr(Str::lower(Str::ascii($name)) . ' ', ['havan' => 'homam', 'homa ' => 'homam ', 'x' => 'ks', 'w' => 'v']);
            $list = array_diff(preg_split('/[^a-z]+/', $name, -1, PREG_SPLIT_NO_EMPTY), ['pooja', 'puja', 'poojan', 'pujan', 'sri', 'shri', 'the']);

            return array_values(array_unique(array_filter(array_map(
                fn ($word) => $word[0] . preg_replace('/[aeiouh]+/', '', substr($word, 1)), $list))));
        };
        $offered = $words($service);
        $wanted = $words($pooja);

        return $wanted !== [] && collect($wanted)->every(fn ($word) => collect($offered)->contains(fn ($other) => $word === $other
            || (min(strlen($word), strlen($other)) >= 3 && (str_starts_with($word, $other) || str_starts_with($other, $word)))));
    }

    private function history(Booking $booking, string $to, string $remarks): void
    {
        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => 'confirmed',
            'to_status' => $to,
            'changed_by_user_id' => null,
            'remarks' => $remarks,
            'changed_at' => now(),
        ]);
    }

    /** A slot can be set shorter than the pooja takes; the priest is busy until the pooja is over. */
    private static function endOf(string $start, string $end, ?int $minutes): string
    {
        $from = Carbon::parse($start);
        $over = $from->copy()->addMinutes((int) $minutes);

        return max(self::clock($end), $over->isSameDay($from) ? $over->format('H:i:s') : '23:59:59');
    }

    /** "6:00", "06:00" and "06:00:00" as "06:00:00", so times compare as text. */
    private static function clock(string $time): string
    {
        return Carbon::parse($time)->format('H:i:s');
    }
}
