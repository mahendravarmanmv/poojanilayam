<?php

namespace App\Services\Booking;

use App\Models\BookingSlot;
use App\Models\BookingSlotLock;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingAvailabilityService
{
    /** Pooja schedules and slot times are entered in Indian time (admin > Pooja Availability). */
    public const TIMEZONE = 'Asia/Kolkata';

    /** Today's date where the poojas take place (the app clock itself runs in UTC). */
    public static function today(): Carbon
    {
        return Carbon::today(self::TIMEZONE);
    }

    /**
     * Bookable slots of a pooja on one date: active schedule, status available,
     * free capacity left, and (for today) a start time still in the future.
     * $ownUserId: that devotee's own unpaid hold does not count, so they can pick the slot again.
     */
    public function slotsForDate(int $poojaId, Carbon $date, ?int $ownUserId = null): Collection
    {
        $slots = BookingSlot::query()
            ->whereHas('templePoojaSchedule', function ($query) use ($poojaId, $date) {
                $query->where('pooja_id', $poojaId)
                    ->where('status', 'active')
                    ->where(function ($query) use ($date) {
                        $query->where(function ($q) use ($date) {
                            $q->where('schedule_type', 'specific')
                                ->whereDate('schedule_date', $date->toDateString());
                        })->orWhere(function ($q) use ($date) {
                            $q->where('schedule_type', 'recurring')
                                ->where('day_of_week', $date->dayOfWeek);
                        });
                    });
            })
            ->whereDate('slot_date', $date->toDateString())
            ->where('status', 'available')
            ->whereColumn('booked_count', '<', 'capacity')
            ->orderBy('start_time')
            ->get();

        if ($slots->isEmpty()) {
            return $slots;
        }

        // Active locks of all these slots in one query (not one query per slot).
        $locks = $this->activeLockCounts($slots->pluck('id')->all(), $ownUserId);

        $now = Carbon::now(self::TIMEZONE);
        $isToday = $date->toDateString() === $now->toDateString();

        return $slots
            ->each(function (BookingSlot $slot) use ($locks) {
                $slot->setAttribute('remaining_capacity', max(0, (int) $slot->capacity - (int) $slot->booked_count - (int) ($locks[$slot->id] ?? 0)));
            })
            ->filter(fn (BookingSlot $slot) => $slot->remaining_capacity > 0
                && (! $isToday || Carbon::parse($date->toDateString() . ' ' . $slot->start_time, self::TIMEZONE)->gt($now)))
            ->values();
    }

    /**
     * Dates between $from and $until that have at least one open slot
     * (one query; locks are checked later, when the date's slots are loaded).
     *
     * @return array<int, string> Y-m-d dates
     */
    public function datesWithSlots(int $poojaId, Carbon $from, Carbon $until): array
    {
        $now = Carbon::now(self::TIMEZONE);

        return BookingSlot::query()
            ->join('temple_pooja_schedules as s', 's.id', '=', 'booking_slots.temple_pooja_schedule_id')
            ->where('s.pooja_id', $poojaId)
            ->where('s.status', 'active')
            ->whereNull('s.deleted_at')
            ->where('booking_slots.status', 'available')
            ->whereColumn('booking_slots.booked_count', '<', 'booking_slots.capacity')
            ->whereBetween('booking_slots.slot_date', [$from->toDateString(), $until->toDateString()])
            ->where(function ($query) use ($now) {
                // Slots of today that already started do not count.
                $query->where('booking_slots.slot_date', '>', $now->toDateString())
                    ->orWhere('booking_slots.start_time', '>', $now->format('H:i:s'));
            })
            ->distinct()
            ->orderBy('booking_slots.slot_date')
            ->pluck('booking_slots.slot_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->values()
            ->all();
    }

    public function remainingCapacity(BookingSlot $slot): int
    {
        if ($slot->getAttribute('remaining_capacity') !== null) {
            return (int) $slot->getAttribute('remaining_capacity');
        }

        $activeLocks = $this->activeLockCounts([$slot->id])[$slot->id] ?? 0;

        return max(0, (int) $slot->capacity - (int) $slot->booked_count - (int) $activeLocks);
    }

    public function assertAvailable(BookingSlot $slot): void
    {
        if ($slot->status !== 'available') {
            throw new \DomainException('The selected time slot is no longer available.');
        }

        // Always recount here (the slot row is locked for update by the caller).
        $activeLocks = $this->activeLockCounts([$slot->id])[$slot->id] ?? 0;

        if ((int) $slot->capacity - (int) $slot->booked_count - (int) $activeLocks < 1) {
            throw new \DomainException('The selected time slot is already fully booked.');
        }
    }

    /** @return array<int, int> slot id => number of unreleased, unexpired locks */
    private function activeLockCounts(array $slotIds, ?int $exceptUserId = null): array
    {
        return BookingSlotLock::query()
            ->whereIn('booking_slot_id', $slotIds)
            ->when($exceptUserId, fn ($query) => $query->where(fn ($other) => $other
                ->whereNull('user_id')->orWhere('user_id', '!=', $exceptUserId)))
            ->whereNull('released_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->selectRaw('booking_slot_id, COUNT(*) as total')
            ->groupBy('booking_slot_id')
            ->pluck('total', 'booking_slot_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
