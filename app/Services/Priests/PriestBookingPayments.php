<?php

namespace App\Services\Priests;

use App\Models\PriestBooking;
use App\Models\PriestBookingPayment;
use App\Models\PujariProfile;
use App\Services\Email\TransactionalEmails;
use App\Services\Meetings\BookingMeetings;
use App\Services\Payments\PayuPaymentService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Keeps a priest booking in step with what PayU reports for its payment. Used by the browser
 * return and by the webhook, so the result is the same whichever arrives first (or twice).
 */
class PriestBookingPayments
{
    public function __construct(private readonly PayuPaymentService $payu, private readonly BookingMeetings $meetings)
    {
    }

    /**
     * Ask PayU for the transaction state and apply it.
     *
     * @return string success | failed | pending (the payment's own status afterwards)
     */
    public function sync(PriestBookingPayment $payment): string
    {
        // Paid ones are final; older (Cashfree) attempts are no longer checked with any gateway.
        if ($payment->payment_status === 'success' || $payment->gateway !== 'payu') {
            return (string) $payment->payment_status;
        }

        $verified = $this->payu->verifyPayment((string) $payment->gateway_order_id);

        if ($verified['status'] === 'success') {
            if (! PayuPaymentService::isPaid($verified, (float) $payment->amount)) {
                throw new RuntimeException('PayU amount mismatch for ' . $payment->gateway_order_id . '.');
            }

            $this->markPaid($payment, $verified);
        } elseif ($verified['status'] === 'failure') {
            $this->markFailed($payment, $verified);
        }

        return (string) $payment->refresh()->payment_status;
    }

    /**
     * Gives up the slot of a booking whose devotee left the payment page and is booking again.
     * Only when PayU says no payment was made or it failed; a payment in progress keeps its slot.
     */
    public function releaseHold(PriestBooking $booking): bool
    {
        if ($booking->booking_status !== 'pending_payment') {
            return false;
        }

        try {
            foreach ($booking->payments()->where('gateway', 'payu')->pluck('gateway_order_id') as $orderId) {
                if (! in_array($this->payu->verifyPayment((string) $orderId)['status'], ['not_found', 'failure'], true)) {
                    return false;
                }
            }
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        // Still unpaid at this moment: a webhook may have confirmed it meanwhile.
        return (bool) PriestBooking::query()
            ->whereKey($booking->id)
            ->where('booking_status', 'pending_payment')
            ->update(['payment_expires_at' => now(), 'updated_at' => now()]);
    }

    /** Confirm a booking only after PayU has confirmed the payment server to server. */
    private function markPaid(PriestBookingPayment $payment, array $verified): void
    {
        // Set only by the request that actually marks the booking paid: one email per booking,
        // however many times the return page or the webhook is hit.
        $justPaidBookingId = null;

        $priestId = PriestBooking::query()
            ->whereKey($payment->priest_booking_id)
            ->value('pujari_profile_id');

        DB::transaction(function () use ($payment, $verified, $priestId, &$justPaidBookingId) {
            // Same lock order as the booking form: priest first, then booking.
            // This serializes payment confirmation against new slot reservations.

            PujariProfile::query()->whereKey($priestId)->lockForUpdate()->firstOrFail();

            $lockedPayment = PriestBookingPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $booking = PriestBooking::query()->whereKey($lockedPayment->priest_booking_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->payment_status === 'success') {
                return;
            }

            $gatewayPaymentId = (string) $verified['mihpayid'];

            if (PriestBookingPayment::query()
                ->where('gateway_payment_id', $gatewayPaymentId)
                ->where('id', '!=', $lockedPayment->id)
                ->exists()) {
                throw new RuntimeException('PayU payment id is already linked to another record.');
            }

            // Another booking may have taken this time while the devotee was paying.
            $overlapExists = PriestBooking::query()
                ->where('pujari_profile_id', $booking->pujari_profile_id)
                ->whereDate('booking_date', $booking->booking_date)
                ->where('id', '!=', $booking->id)
                ->where('start_time', '<', $booking->end_time)
                ->where('end_time', '>', $booking->start_time)
                ->where(function ($query) {
                    $query->whereIn('booking_status', PriestSlotService::HOLDING_STATUSES)
                        ->orWhere(function ($pending) {
                            $pending->where('booking_status', 'pending_payment')
                                ->where('payment_expires_at', '>', now());
                        });
                })
                ->exists()
                || app(PriestSlotService::class)->hasPooja($booking->pujari_profile_id, $booking->booking_date->toDateString(), (string) $booking->start_time, (string) $booking->end_time);

            $lockedPayment->update([
                'gateway_payment_id' => $gatewayPaymentId,
                'payment_status' => 'success',
                'paid_at' => now(),
                'gateway_response' => ['payu' => $verified['raw']],
            ]);

            $booking->update([
                'payment_status' => 'paid',
                'booking_status' => $overlapExists ? 'payment_review' : 'confirmed',
                'payment_expires_at' => null,
            ]);

            $justPaidBookingId = $booking->id;
        });

        if ($justPaidBookingId && ($paidBooking = PriestBooking::query()->find($justPaidBookingId))) {
            $this->meetings->sync($paidBooking); // the Google Meet link, so that the emails can carry it
            TransactionalEmails::priestBookingConfirmed($paidBooking);
        }
    }

    /** A failed PayU transaction is final for its txnid: close the booking so the time is free again. */
    private function markFailed(PriestBookingPayment $payment, array $verified): void
    {
        DB::transaction(function () use ($payment, $verified) {
            $lockedPayment = PriestBookingPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedPayment->payment_status, ['success', 'failed'], true)) {
                return;
            }

            $booking = PriestBooking::query()->whereKey($lockedPayment->priest_booking_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'payment_status' => 'failed',
                'gateway_response' => ['payu' => $verified['raw']],
            ]);

            if ($booking->payment_status !== 'paid') {
                $booking->update([
                    'payment_status' => 'failed',
                    'booking_status' => 'payment_failed',
                    'payment_expires_at' => now(),
                ]);
            }
        });
    }
}
