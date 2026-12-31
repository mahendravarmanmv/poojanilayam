<?php

namespace App\Services\Priests;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\CustomerProfile;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may review a priest: only customers who booked that priest. Used by the
 * review form on the priest profile and again when the review is posted.
 */
class PriestReviewEligibility
{
    /** Paid priest bookings that are still on ("payment_review": paid, the team is checking the time). */
    private const PRIEST_BOOKING_STATUSES = ['confirmed', 'payment_review', 'completed'];

    /** Pooja bookings that are on; unpaid, failed, cancelled and unresolved ones are left out. */
    private const POOJA_BOOKING_STATUSES = ['confirmed', 'assigned', 'in_progress', 'completed'];

    public function hasBooked(User $user, CustomerProfile $customer, PujariProfile $priest): bool
    {
        return $this->hasPriestBooking($user, $priest) || $this->poojaBooking($customer, $priest) !== null;
    }

    /** A paid booking made directly with this priest. */
    public function hasPriestBooking(User $user, PujariProfile $priest): bool
    {
        return (bool) self::paidPriestBookings($user)?->where('pujari_profile_id', $priest->id)->exists();
    }

    /**
     * Paid priest bookings made while signed in or with the customer's email address.
     * The address counts only once it is verified, so nobody can use the booking of
     * someone else by signing up with their email. Null when there is nothing to match by.
     */
    public static function paidPriestBookings(User $user): ?Builder
    {
        $byUser = PriestBooking::supportsUserLink();
        $byEmail = filled($user->email) && $user->hasVerifiedEmail();

        if (! $byUser && ! $byEmail) {
            return null;
        }

        return PriestBooking::query()
            ->where('payment_status', 'paid')
            ->whereIn('booking_status', self::PRIEST_BOOKING_STATUSES)
            ->where(fn ($query) => $query
                ->when($byUser, fn ($q) => $q->orWhere('user_id', $user->id))
                ->when($byEmail, fn ($q) => $q->orWhere('email', $user->email)));
    }

    /** The latest paid or completed pooja booking this priest is assigned to (not only asked for). */
    public function poojaBooking(CustomerProfile $customer, PujariProfile $priest): ?Booking
    {
        return self::paidPoojaBookings($customer)
            ->whereHas('assignments', fn ($query) => $query
                ->where('pujari_profile_id', $priest->id)
                ->where('is_primary', true)
                ->where('status', '!=', BookingAssignment::REQUESTED))
            ->latest('id')
            ->first(['id']);
    }

    /** Pooja bookings of this customer that are paid or completed, and not cancelled. */
    public static function paidPoojaBookings(CustomerProfile $customer): Builder
    {
        return Booking::query()
            ->where('customer_profile_id', $customer->id)
            ->whereIn('status', self::POOJA_BOOKING_STATUSES)
            // A booking confirmed by hand after a late payment has only the paid payment row.
            ->where(fn ($query) => $query
                ->where('status', 'completed')
                ->orWhereNotNull('payment_confirmed_at')
                ->orWhereHas('payments', fn ($payment) => $payment->where('payment_status', 'paid')));
    }
}
