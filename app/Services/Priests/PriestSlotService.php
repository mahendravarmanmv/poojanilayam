<?php

namespace App\Services\Priests;

use App\Models\PriestBooking;
use App\Models\PujariProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Bookable time slots of a priest.
 *
 * Admin enters priest availability (Manage Priests > Availability) in Indian time,
 * while the app clock runs in UTC, so every "today" and "now" here is India time.
 * A slot is offered only when it fits an "available" window, does not overlap an
 * "unavailable" window, has not started yet, and is not taken by a confirmed booking
 * or by a payment that is still in progress.
 */
class PriestSlotService
{
    public const TIMEZONE = 'Asia/Kolkata';

    /** Days ahead shown on the booking page. */
    public const DAYS_AHEAD = 30;

    /** Booking states that hold a slot (a pending payment only until it expires). */
    public const HOLDING_STATUSES = ['confirmed', 'payment_review', 'completed'];

    public static function now(): Carbon
    {
        return Carbon::now(self::TIMEZONE);
    }

    public static function today(): Carbon
    {
        return Carbon::today(self::TIMEZONE);
    }

    /**
     * Time ranges already taken, keyed by date: ['2026-12-14' => [['09:00:00', '12:00:00'], ...]].
     * $exceptBookingId leaves out the visitor's own unpaid hold, so they can pick that time again.
     */
    public function bookedRanges(PujariProfile $priest, ?int $days = null, ?int $exceptBookingId = null): array
    {
        $from = self::today();
        $to = $from->copy()->addDays(($days ?? self::DAYS_AHEAD) - 1);

        $ranges = PriestBooking::query()
            ->where('pujari_profile_id', $priest->id)
            ->when($exceptBookingId, fn ($query) => $query->where(fn ($other) => $other
                ->whereKeyNot($exceptBookingId)->orWhere('booking_status', '!=', 'pending_payment')))
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])
            ->where(fn ($query) => $query
                ->whereIn('booking_status', self::HOLDING_STATUSES)
                ->orWhere(fn ($pending) => $pending
                    ->where('booking_status', 'pending_payment')
                    ->where('payment_expires_at', '>', now())))
            ->get(['booking_date', 'start_time', 'end_time'])
            ->groupBy(fn ($booking) => $booking->booking_date->toDateString())
            ->map(fn ($items) => $items->map(fn ($b) => [(string) $b->start_time, (string) $b->end_time])->all())
            ->all();

        // Poojas booked from the Poojas pages keep the priest busy too.
        foreach (PoojaPriests::poojaTimes([$priest->id], $from->toDateString(), $to->toDateString())[$priest->id] ?? [] as [$date, $start, $end]) {
            $ranges[$date][] = [$start, $end];
        }

        return $ranges;
    }

    /**
     * Free slots of the given length for the next DAYS_AHEAD days (or on $onDate only), oldest first.
     * Each slot: availability_id, date_value, start_time, end_time, time (label), period.
     */
    public function slots(PujariProfile $priest, int $durationMinutes, ?array $booked = null, ?int $days = null, ?string $onDate = null): Collection
    {
        $duration = max(5, $durationMinutes);
        $booked ??= $this->bookedRanges($priest, $days);
        $now = self::now();
        $availabilities = $priest->relationLoaded('availabilities') ? $priest->availabilities : $priest->availabilities()->get();
        $slots = collect();

        for ($i = 0, $date = self::today(); $i < ($days ?? self::DAYS_AHEAD); $i++, $date = $date->copy()->addDay()) {
            $dateValue = $date->toDateString();
            if ($onDate !== null && $dateValue !== $onDate) {
                continue;
            }
            $records = $availabilities->filter(fn ($item) => $this->appliesTo($item, $date));
            $blocked = $records->where('status', 'unavailable');
            $taken = $booked[$dateValue] ?? [];

            foreach ($records->where('status', 'available') as $window) {
                if (! $window->start_time || ! $window->end_time) {
                    continue;
                }

                $windowStart = Carbon::parse($dateValue . ' ' . $window->start_time, self::TIMEZONE);
                $windowEnd = Carbon::parse($dateValue . ' ' . $window->end_time, self::TIMEZONE);

                for ($start = $windowStart->copy(); $start->copy()->addMinutes($duration)->lte($windowEnd); $start->addMinutes($duration)) {
                    $end = $start->copy()->addMinutes($duration);

                    if ($start->lte($now)) {
                        continue;
                    }

                    $startTime = $start->format('H:i:s');
                    $endTime = $end->format('H:i:s');

                    if ($this->overlapsWindow($blocked, $dateValue, $start, $end) || $this->overlapsRanges($taken, $startTime, $endTime)) {
                        continue;
                    }

                    $slots->push([
                        'availability_id' => $window->id,
                        'date_value' => $dateValue,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'time' => $start->format('g:i A') . ' - ' . $end->format('g:i A'),
                        'start_label' => $start->format('g:i A'),
                        'end_label' => $end->format('g:i A'),
                        'period' => $start->hour < 12 ? 'Morning' : ($start->hour < 17 ? 'Afternoon' : 'Evening'),
                    ]);
                }
            }
        }

        return $slots
            ->unique(fn ($slot) => $slot['date_value'] . '|' . $slot['start_time'])
            ->sortBy(fn ($slot) => $slot['date_value'] . ' ' . $slot['start_time'])
            ->values();
    }

    /** Does this availability record apply to the date (one-off date or weekly day)? */
    public function appliesTo($availability, Carbon $date): bool
    {
        return match ($availability->availability_type) {
            'specific' => $availability->availability_date?->toDateString() === $date->toDateString(),
            'recurring' => (int) $availability->day_of_week === (int) $date->dayOfWeek,
            default => false,
        };
    }

    /** True when start..end overlaps a booking range on the same date. */
    public function overlapsRanges(array $ranges, string $start, string $end): bool
    {
        foreach ($ranges as [$takenStart, $takenEnd]) {
            if ($start < $takenEnd && $end > $takenStart) {
                return true;
            }
        }

        return false;
    }

    /** Does a pooja booking of this priest overlap the time? Call it with the priest row locked. */
    public function hasPooja(int $priestId, string $date, string $start, string $end): bool
    {
        return $this->overlapsRanges(array_map(fn ($taken) => [$taken[1], $taken[2]],
            PoojaPriests::poojaTimes([$priestId], $date, $date)[$priestId] ?? []), $start, $end);
    }

    private function overlapsWindow(Collection $blocked, string $dateValue, Carbon $start, Carbon $end): bool
    {
        return $blocked->contains(function ($window) use ($dateValue, $start, $end) {
            if (! $window->start_time || ! $window->end_time) {
                return false;
            }

            $blockedStart = Carbon::parse($dateValue . ' ' . $window->start_time, self::TIMEZONE);
            $blockedEnd = Carbon::parse($dateValue . ' ' . $window->end_time, self::TIMEZONE);

            return $start->lt($blockedEnd) && $end->gt($blockedStart);
        });
    }

    /**
     * Weekly opening hours from the recurring "available" records: [['Monday', '6:00 AM - 12:00 PM, 4:00 PM - 9:00 PM'], ...].
     * Days with no hours are left out.
     */
    public function weeklyHours(PujariProfile $priest): array
    {
        $names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $hours = [];

        foreach ([1, 2, 3, 4, 5, 6, 0] as $day) {
            $ranges = $priest->availabilities
                ->where('availability_type', 'recurring')
                ->where('status', 'available')
                ->filter(fn ($item) => (int) $item->day_of_week === $day && $item->start_time && $item->end_time)
                ->sortBy('start_time')
                ->map(fn ($item) => Carbon::parse($item->start_time)->format('g:i A') . ' - ' . Carbon::parse($item->end_time)->format('g:i A'))
                ->unique()
                ->values()
                ->all();

            if ($ranges) {
                $hours[] = [$names[$day], implode(', ', $ranges)];
            }
        }

        return $hours;
    }
}
