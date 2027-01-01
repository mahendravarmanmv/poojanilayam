<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BookingSlot;
use App\Models\BookingSlotLock;
use App\Models\BookingStatusHistory;
use App\Services\Email\TransactionalEmails;
use App\Services\Meetings\BookingMeetings;
use App\Services\Payments\PayuPaymentService;
use App\Services\Priests\PoojaPriests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Keeps a pooja booking in step with what PayU reports for its payment. Used by the browser
 * return and by the webhook, so the result is the same whichever arrives first (or twice).
 */
class PoojaBookingPayments
{
    public function __construct(private readonly PayuPaymentService $payu, private readonly PoojaPriests $priests, private readonly BookingMeetings $meetings)
    {
    }

    /**
     * Ask PayU for the transaction state and apply it.
     *
     * @return string confirmed | resolution_required | failed | pending
     */
    public function sync(BookingPayment $payment): string
    {
        if ($payment->payment_status === 'paid') {
            return $this->paidOutcome($payment);
        }

        $verified = $this->payu->verifyPayment((string) $payment->gateway_order_id);

        if ($verified['status'] === 'success') {
            if (! PayuPaymentService::isPaid($verified, (float) $payment->amount)) {
                throw new RuntimeException('PayU amount mismatch for ' . $payment->gateway_order_id . '.');
            }

            return $this->confirmPaid($payment->id, $verified);
        }

        if ($verified['status'] === 'failure') {
            $this->markFailed($payment->id, $verified);

            return 'failed';
        }

        return 'pending';
    }

    /**
     * Frees the slot of the devotee's own unpaid bookings for it, so they can book it again after
     * leaving the payment page. Only when PayU says no payment was made or it failed.
     *
     * @return bool false when a payment for this slot may still be going through
     */
    public function releaseOwnHolds(int $userId, int $slotId): bool
    {
        $payments = BookingPayment::query()
            ->where('gateway', 'payu')
            ->where('payment_status', 'pending')
            ->whereHas('booking', fn ($booking) => $booking
                ->where('status', 'pending_payment')
                ->where('booking_slot_id', $slotId)
                ->whereHas('slotLocks', fn ($lock) => $lock->active()->where('user_id', $userId)))
            ->get();

        foreach ($payments as $payment) {
            try {
                $verified = $this->payu->verifyPayment((string) $payment->gateway_order_id);
            } catch (Throwable $exception) {
                report($exception);

                return false;
            }

            if (! in_array($verified['status'], ['not_found', 'failure'], true)) {
                return false;
            }

            $this->markFailed($payment->id, $verified);
        }

        return true;
    }

    private function paidOutcome(BookingPayment $payment): string
    {
        $status = Booking::query()->whereKey($payment->booking_id)->value('status');

        return $status === 'payment_received_pending_resolution' ? 'resolution_required' : 'confirmed';
    }

    /** Idempotent: only the call that moves the payment to "paid" changes anything or sends email. */
    private function confirmPaid(int $paymentId, array $verified): string
    {
        $justPaidBookingId = null;

        $result = DB::transaction(function () use ($paymentId, $verified, &$justPaidBookingId) {
            $payment = BookingPayment::query()->lockForUpdate()->findOrFail($paymentId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

            if ($payment->payment_status === 'paid') {
                return $booking->status === 'payment_received_pending_resolution' ? 'resolution_required' : 'confirmed';
            }

            if (BookingPayment::query()
                ->where('gateway_payment_id', $verified['mihpayid'])
                ->whereKeyNot($payment->id)
                ->exists()) {
                throw new RuntimeException('PayU payment id is already linked to another booking payment.');
            }

            $slot = BookingSlot::query()->lockForUpdate()->findOrFail($booking->booking_slot_id);

            $slotLock = BookingSlotLock::query()
                ->where('booking_id', $booking->id)
                ->where('booking_slot_id', $slot->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            $otherActiveLocks = BookingSlotLock::query()
                ->where('booking_slot_id', $slot->id)
                ->where('booking_id', '!=', $booking->id)
                ->whereNull('released_at')
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count();

            $capacityAvailable = ((int) $slot->booked_count + $otherActiveLocks) < (int) $slot->capacity;
            $oldStatus = $booking->status;
            // Cancelled while the payment was going through: never bring it back by itself, the team decides.
            $wasCancelled = $oldStatus === 'cancelled';

            $payment->update([
                'payment_status' => 'paid',
                'gateway_payment_id' => $verified['mihpayid'],
                'gateway_response' => ['payu' => $verified['raw']],
                'paid_at' => now(),
            ]);

            $justPaidBookingId = $booking->id;

            if ($slotLock) {
                $slotLock->update(['released_at' => now()]);
            }

            if ($wasCancelled || ! $capacityAvailable) {
                $booking->update(['status' => 'payment_received_pending_resolution']);

                $this->history($booking, $oldStatus, 'payment_received_pending_resolution',
                    $wasCancelled
                        ? 'PayU payment received after this booking was cancelled. Please refund the devotee or confirm the booking with them.'
                        : 'PayU payment received successfully, but slot capacity was no longer available. Manual resolution is required.');

                return 'resolution_required';
            }

            $slot->booked_count = (int) $slot->booked_count + 1;
            $slot->save();

            $booking->update([
                'status' => 'confirmed',
                'payment_confirmed_at' => now(),
                'confirmed_at' => now(),
            ]);

            $this->history($booking, $oldStatus, 'confirmed', 'Payment confirmed successfully through PayU.');

            return 'confirmed';
        });

        // Settled on its own: a problem here must never undo or hide a paid booking.
        $priest = 'skipped';
        if ($justPaidBookingId && $result === 'confirmed') {
            try {
                $priest = $this->priests->assign($justPaidBookingId);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if ($justPaidBookingId && ($booking = Booking::query()->find($justPaidBookingId))) {
            $this->meetings->sync($booking); // the Google Meet link, so that the emails can carry it
            TransactionalEmails::poojaBookingConfirmed($booking, $result === 'resolution_required', $priest === 'unavailable');
        }

        return $result;
    }

    /** A failed PayU transaction is final for its txnid, so free the slot; the devotee books again. */
    private function markFailed(int $paymentId, array $verified): void
    {
        DB::transaction(function () use ($paymentId, $verified) {
            $payment = BookingPayment::query()->lockForUpdate()->findOrFail($paymentId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

            if (in_array($payment->payment_status, ['paid', 'failed'], true)) {
                return;
            }

            $payment->update([
                'payment_status' => 'failed',
                'gateway_payment_id' => $payment->gateway_payment_id ?: ($verified['mihpayid'] ?: null),
                'gateway_response' => ['payu' => $verified['raw']],
            ]);

            if ($booking->status !== 'pending_payment') {
                return;
            }

            $booking->update(['status' => 'payment_failed']);

            BookingSlotLock::query()
                ->where('booking_id', $booking->id)
                ->whereNull('released_at')
                ->update(['released_at' => now()]);

            $this->history($booking, 'pending_payment', 'payment_failed',
                Str::limit('PayU payment was not completed' . ($verified['message'] ? ': ' . $verified['message'] : '.'), 250)
                . ' Booking slot lock released.');
        });
    }

    private function history(Booking $booking, ?string $from, string $to, string $remarks): void
    {
        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by_user_id' => null,
            'remarks' => $remarks,
            'changed_at' => now(),
        ]);
    }
}
