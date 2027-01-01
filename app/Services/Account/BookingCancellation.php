<?php

namespace App\Services\Account;

use App\Models\AstrologyBooking;
use App\Models\AstrologyBookingStatusHistory;
use App\Models\Booking;
use App\Models\BookingCancellation as PoojaCancellationRecord;
use App\Models\BookingSlot;
use App\Models\BookingSlotLock;
use App\Models\BookingStatusHistory;
use App\Models\CustomerBookingCancellation;
use App\Models\Notification;
use App\Models\PriestBooking;
use App\Models\User;
use App\Notifications\BookingCancelledAlert;
use App\Services\Booking\ServiceMode;
use App\Services\Email\TransactionalEmails;
use App\Services\Meetings\BookingMeetings;
use App\Support\SafeMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Customer self-cancellation, following the Cancellation & Refund Policy page:
 *
 *  - Online poojas, online priest services and astrology consultations: more than
 *    24 hours before the start 100% back, otherwise nothing.
 *  - Poojas and priest bookings not saved as online, which are the ones made
 *    before these services moved to the online rule (and home visits, if they
 *    return): more than 72 hours before the start 100% back, 24 to 72 hours 50%,
 *    less than 24 hours nothing. See App\Services\Booking\ServiceMode.
 *  - Payment taken but the slot could not be confirmed (our side): 100% back.
 *  - Unpaid bookings: cancelled, nothing to refund.
 *  - A booking that has started, is completed or already cancelled cannot be
 *    cancelled here.
 *
 * Money is never moved automatically: a pending refund is paid by the admin
 * team (PayU dashboard), who then mark it processed in the admin panel.
 */
class BookingCancellation
{
    /** Pooja service modes that are performed online (digital poojas). */
    private const CANCELLABLE = [
        'pooja' => ['pending_payment', 'confirmed', 'assigned', 'payment_received_pending_resolution'],
        'priest' => ['pending_payment', 'payment_review', 'confirmed'],
        'astrology' => ['pending_payment', 'confirmed', 'accepted', 'rescheduled'],
    ];

    /** Statuses where we took the money but could not confirm the slot. */
    private const OUR_SIDE = ['payment_received_pending_resolution', 'payment_review'];

    /**
     * What cancelling now would mean for this booking.
     *
     * @return array{allowed:bool, blocked_reason:?string, paid:float, percent:int, refund:float,
     *               hours:?float, rule:string, rule_text:string, starts_at:?Carbon}
     */
    public function quote(string $type, object $booking, ?Carbon $now = null): array
    {
        $now ??= now();
        $status = $this->status($type, $booking);
        $startsAt = $this->startsAt($booking);
        $paid = $this->paidAmount($type, $booking);
        $hours = $startsAt ? round(($startsAt->getTimestamp() - $now->getTimestamp()) / 3600, 2) : null;

        $result = [
            'allowed' => false,
            'blocked_reason' => null,
            'paid' => $paid,
            'percent' => 0,
            'refund' => 0.0,
            'hours' => $hours,
            'rule' => 'none',
            'rule_text' => '',
            'starts_at' => $startsAt,
        ];

        if (CustomerBookingCancellation::query()->where('booking_type', $type)->where('booking_id', $booking->id)->exists()
            || in_array($status, ['cancelled', 'canceled', 'refunded'], true)) {
            return ['blocked_reason' => 'This booking is already cancelled.'] + $result;
        }

        if ($status === 'completed') {
            return ['blocked_reason' => 'This booking is completed, so it cannot be cancelled.'] + $result;
        }

        if (! in_array($status, self::CANCELLABLE[$type] ?? [], true)) {
            return ['blocked_reason' => 'This booking cannot be cancelled online. Please contact support.'] + $result;
        }

        if ($type === 'pooja' && $status === 'pending_payment' && ! $this->poojaStillHeld($booking)) {
            return ['blocked_reason' => 'The payment window for this booking has closed, so there is nothing to cancel.'] + $result;
        }

        if ($type === 'priest' && $status === 'pending_payment'
            && (! $booking->payment_expires_at || $booking->payment_expires_at->isPast())) {
            return ['blocked_reason' => 'The payment window for this booking has closed, so there is nothing to cancel.'] + $result;
        }

        if (! $startsAt || $hours === null || $hours <= 0) {
            return ['blocked_reason' => 'This booking has already started, so it cannot be cancelled online.'] + $result;
        }

        if ($type === 'astrology' && $booking->started_at) {
            return ['blocked_reason' => 'This consultation has already started, so it cannot be cancelled.'] + $result;
        }

        if ($type === 'astrology' && $booking->reports()->exists()) {
            return ['blocked_reason' => 'Work on your report has started, so it can no longer be cancelled.'] + $result;
        }

        $digital = $this->isDigital($type, $booking);
        $moreThanADay = $startsAt->getTimestamp() - $now->getTimestamp() > 24 * 3600; // $hours is rounded

        [$rule, $percent, $text] = match (true) {
            $paid <= 0 => ['unpaid', 0, 'No payment was taken, so there is nothing to refund.'],
            in_array($status, self::OUR_SIDE, true) => ['our_side', 100, 'Your payment came in after the slot was taken, so you get a full refund.'],
            $digital && $moreThanADay => ['digital_24h', 100, 'Cancelled more than 24 hours before: 100% refund.'],
            $digital => ['digital_24h', 0, 'Cancelled within 24 hours of the start time: no refund for online poojas, priest services and consultations.'],
            $hours > 72 => ['in_person_72h', 100, 'Cancelled more than 72 hours before: 100% refund.'],
            $hours >= 24 => ['in_person_72h', 50, 'Cancelled 24 to 72 hours before: 50% refund.'],
            default => ['in_person_72h', 0, 'Cancelled less than 24 hours before: no refund.'],
        };

        return [
            'allowed' => true,
            'percent' => $percent,
            'refund' => round($paid * $percent / 100, 2),
            'rule' => $rule,
            'rule_text' => $text,
        ] + $result;
    }

    /**
     * Cancel the booking for the signed-in customer and record the refund due.
     * The booking is locked and the rules checked again inside the transaction.
     *
     * @param  ?float  $shownRefund  the refund the customer saw before confirming (null: not known)
     */
    public function cancel(User $user, string $type, object $booking, ?string $reason, ?float $shownRefund = null): CustomerBookingCancellation
    {
        $reason = filled($reason) ? Str::limit(trim(strip_tags($reason)), 490, '') : null;

        $record = DB::transaction(function () use ($user, $type, $booking, $reason, $shownRefund) {
            $fresh = $booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $quote = $this->quote($type, $fresh);

            if (! $quote['allowed']) {
                throw ValidationException::withMessages(['cancel' => $quote['blocked_reason']]);
            }

            // The page was open while the time limit passed: show the new amount before anything is cancelled.
            if ($shownRefund !== null && abs($shownRefund - $quote['refund']) >= 0.01) {
                throw ValidationException::withMessages(['cancel' => 'Your booking is not cancelled yet. The refund has changed since you opened this page: it is now ₹'
                    . number_format($quote['refund'], 2) . '. Please check it and confirm again.']);
            }

            $previous = $this->status($type, $fresh);
            $now = now();
            $refundStatus = $quote['refund'] > 0
                ? CustomerBookingCancellation::REFUND_PENDING
                : CustomerBookingCancellation::REFUND_NOT_APPLICABLE;

            $remarks = 'Cancelled by the customer from My Bookings. '
                . ($quote['refund'] > 0 ? 'Refund due: ₹' . number_format($quote['refund'], 2) . ' (' . $quote['percent'] . '%).' : 'No refund due.')
                . ($reason ? ' Reason: ' . $reason : '');

            match ($type) {
                'pooja' => $this->cancelPooja($user, $fresh, $previous, $refundStatus, $reason, $remarks, $now),
                'priest' => $fresh->forceFill(['booking_status' => 'cancelled'])->save(),
                'astrology' => $this->cancelAstrology($user, $fresh, $previous, $remarks, $now),
            };

            return CustomerBookingCancellation::query()->create([
                'booking_type' => $type,
                'booking_id' => $fresh->id,
                'booking_reference' => $this->reference($type, $fresh),
                'user_id' => $user->id,
                'previous_status' => $previous,
                'reason' => $reason,
                'service_starts_at' => $quote['starts_at']?->copy()->utc(),
                'hours_before' => $quote['hours'],
                'policy_rule' => $quote['rule'],
                'refund_percent' => $quote['percent'],
                'paid_amount' => $quote['paid'],
                'refund_amount' => $quote['refund'],
                'refund_status' => $refundStatus,
                'cancelled_at' => $now,
            ]);
        });

        if ($type !== 'astrology') {
            app(BookingMeetings::class)->sync($booking); // its Google Meet link is no longer shown
        }

        $this->notify($user, $type, $booking, $record);

        return $record;
    }

    public function isDigital(string $type, object $booking): bool
    {
        return match ($type) {
            'astrology' => true,
            'pooja', 'priest' => ServiceMode::isOnline($booking->service_mode),
            default => false,
        };
    }

    public function reference(string $type, object $booking): string
    {
        return (string) match ($type) {
            'priest' => $booking->booking_number,
            default => $booking->booking_id ?: $booking->id,
        };
    }

    public static function forBooking(string $type, int $id): ?CustomerBookingCancellation
    {
        return CustomerBookingCancellation::query()->where('booking_type', $type)->where('booking_id', $id)->first();
    }

    // ------------------------------------------------------------------

    private function cancelPooja(User $user, Booking $booking, string $previous, string $refundStatus, ?string $reason, string $remarks, Carbon $now): void
    {
        $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => $now])->save();

        // A confirmed booking (with or without a priest assigned) holds one place in its slot: give it back.
        if (in_array($previous, ['confirmed', 'assigned'], true) && $booking->booking_slot_id) {
            $slot = BookingSlot::query()->whereKey($booking->booking_slot_id)->lockForUpdate()->first();
            if ($slot && (int) $slot->booked_count > 0) {
                $slot->booked_count = (int) $slot->booked_count - 1;
                $slot->save();
            }
        }

        // An unpaid booking holds the slot with a lock: release it.
        BookingSlotLock::query()->where('booking_id', $booking->id)->whereNull('released_at')->update(['released_at' => $now]);

        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $previous,
            'to_status' => 'cancelled',
            'changed_by_user_id' => $user->id,
            'remarks' => $remarks,
            'changed_at' => $now,
        ]);

        PoojaCancellationRecord::query()->create([
            'booking_id' => $booking->id,
            'cancelled_by_user_id' => $user->id,
            'reason_code' => 'customer_request',
            'reason' => $reason,
            'refund_status' => $refundStatus,
            'cancelled_at' => $now,
        ]);
    }

    private function cancelAstrology(User $user, AstrologyBooking $booking, string $previous, string $remarks, Carbon $now): void
    {
        $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => $now])->save();

        AstrologyBookingStatusHistory::query()->create([
            'astrology_booking_id' => $booking->id,
            'from_status' => $previous,
            'to_status' => 'cancelled',
            'changed_by_user_id' => $user->id,
            'source' => 'customer',
            'remarks' => $remarks,
            'changed_at' => $now,
        ]);
    }

    private function status(string $type, object $booking): string
    {
        return strtolower((string) ($type === 'priest' ? $booking->booking_status : $booking->status));
    }

    private function startsAt(object $booking): ?Carbon
    {
        if (! $booking->booking_date) {
            return null;
        }

        $day = Carbon::parse($booking->booking_date)->format('Y-m-d');

        return Carbon::parse($day . ' ' . ($booking->start_time ?: '00:00:00'), CustomerAccount::TZ);
    }

    private function paidAmount(string $type, object $booking): float
    {
        $sum = match ($type) {
            'pooja', 'priest' => (float) $booking->payments()->where('payment_status', 'paid')->sum('amount'),
            default => 0.0,
        };

        if ($sum <= 0 && ($booking->payment_confirmed_at ?? null)) {
            $sum = (float) $booking->total_amount;
        }
        if ($sum <= 0 && $type === 'priest' && $booking->payment_status === 'paid') {
            $sum = (float) $booking->total_amount;
        }

        // Never refund more than the booking cost.
        return round(min($sum, (float) $booking->total_amount ?: $sum), 2);
    }

    private function poojaStillHeld(Booking $booking): bool
    {
        return BookingSlotLock::query()
            ->where('booking_id', $booking->id)
            ->whereNull('released_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists()
            || $booking->created_at?->gt(now()->subMinutes(30));
    }

    /** Tell the customer (account notification + email) and the admin team (email), never failing the cancellation. */
    private function notify(User $user, string $type, object $booking, CustomerBookingCancellation $record): void
    {
        $label = ['pooja' => 'Pooja', 'priest' => 'Priest', 'astrology' => 'Astrology'][$type] ?? 'Booking';
        $url = route('dashboard.bookings.show', ['type' => $type, 'reference' => $record->booking_reference]);

        try {
            Notification::query()->create([
                'notification_id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'event_type' => 'booking.cancelled',
                'notifiable_type' => CustomerBookingCancellation::class,
                'notifiable_id' => $record->id,
                'title' => $label . ' booking ' . $record->booking_reference . ' cancelled',
                'body' => $record->refund_amount > 0
                    ? 'Your refund of ₹' . number_format((float) $record->refund_amount, 2) . ' is being processed. It usually reaches your account 5 to 7 working days after it is issued.'
                    : 'Your booking has been cancelled. No refund is due under our cancellation policy.',
                'data' => ['url' => $url, 'booking_type' => $type, 'reference' => $record->booking_reference],
                'priority' => 'normal',
                'status' => 'sent',
                'is_read' => false,
                'sent_at' => now(),
                'deduplication_key' => 'booking.cancelled.' . $type . '.' . $record->booking_id,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not store the cancellation notification.', ['cancellation' => $record->id, 'error' => $e->getMessage()]);
        }

        $service = match ($type) {
            'pooja' => $booking->pooja?->name,
            'priest' => $booking->service_name,
            default => null,
        };
        TransactionalEmails::bookingCancelled($user, $record, $label, $service);

        // The priest who was going to perform it. An unpaid or "under review" booking was never given to them.
        $priest = match ($type) {
            'pooja' => $booking->assignedPriest(),
            'priest' => $record->previous_status === 'confirmed' ? $booking->pujariProfile : null,
            default => null,
        };
        $priestEmailed = $priest && TransactionalEmails::priestNotice($priest, $booking, true);

        // Admin team: MAIL_ADMIN_ADDRESS, else BOOKING_ALERT_EMAIL, else the "from" address.
        $email = SafeMail::adminAddress();
        if (! $email) {
            return;
        }

        SafeMail::notify(NotificationFacade::route('mail', $email), new BookingCancelledAlert($record, $label, $user, $priest, $priestEmailed), [
            'cancellation' => $record->id,
        ]);
    }
}
