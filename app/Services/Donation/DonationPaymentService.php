<?php

namespace App\Services\Donation;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReceipt;
use App\Services\CashfreePaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Keeps a donation and its Cashfree payment in step with what Cashfree reports.
 * Used by both the browser return URL and the server-to-server webhook, so the
 * result is the same whichever arrives first.
 */
class DonationPaymentService
{
    public function __construct(private CashfreePaymentService $cashfree)
    {
    }

    /**
     * Ask Cashfree for the order state and apply it. Returns the fresh payment.
     */
    public function sync(DonationPayment $payment): DonationPayment
    {
        $order = $this->cashfree->fetchOrder($payment->gateway_order_id);

        if (($order['order_id'] ?? null) !== $payment->gateway_order_id) {
            throw new RuntimeException('Cashfree order ID mismatch.');
        }

        if (! $this->amountMatches($order['order_amount'] ?? 0, $payment->amount)
            || ($order['order_currency'] ?? '') !== $payment->currency) {
            throw new RuntimeException('Cashfree order amount or currency mismatch.');
        }

        $orderStatus = $order['order_status'] ?? '';

        if ($orderStatus === 'PAID') {
            $successful = collect($this->cashfree->fetchPayments($payment->gateway_order_id))
                ->first(fn ($item) => ($item['payment_status'] ?? null) === 'SUCCESS'
                    && ($item['payment_currency'] ?? '') === $payment->currency
                    && $this->amountMatches($item['payment_amount'] ?? 0, $payment->amount));

            if (! $successful) {
                throw new RuntimeException('Matching successful Cashfree payment not found.');
            }

            $this->markPaid($payment, $order, $successful);
        } elseif (in_array($orderStatus, ['EXPIRED', 'TERMINATED'], true)) {
            $this->markFailed($payment, ['order' => $order], 'Cashfree payment order expired or terminated.');
        } elseif ($orderStatus === 'ACTIVE') {
            // The donor closed or failed the checkout. Cashfree keeps the order open
            // for retries, so record the latest failed attempt without closing it.
            $attempts = $this->cashfree->fetchPayments($payment->gateway_order_id);
            $latest = collect($attempts)->sortByDesc('payment_time')->first();

            if ($latest && in_array($latest['payment_status'] ?? '', ['FAILED', 'USER_DROPPED', 'CANCELLED'], true)) {
                $this->markFailed(
                    $payment,
                    ['order' => $order, 'payment' => $latest],
                    'Cashfree payment ' . strtolower(str_replace('_', ' ', $latest['payment_status'])) . '.'
                );
            }
        }

        return $payment->refresh();
    }

    private function markPaid(DonationPayment $payment, array $order, array $successful): void
    {
        DB::transaction(function () use ($payment, $order, $successful) {
            $lockedPayment = DonationPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $donation = Donation::query()->whereKey($lockedPayment->donation_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->payment_status === 'success') {
                return;
            }

            $gatewayPaymentId = (string) ($successful['cf_payment_id'] ?? '');

            $lockedPayment->update([
                'gateway_payment_id' => $gatewayPaymentId,
                'payment_status' => 'success',
                'paid_at' => now(),
                'gateway_response' => ['order' => $order, 'payment' => $successful],
            ]);

            $previous = $donation->status;

            $donation->update([
                'status' => 'successful',
                'payment_reference' => $gatewayPaymentId,
                'paid_at' => now(),
            ]);

            if ($previous !== 'successful') {
                $this->history($donation, $previous, 'successful', 'Cashfree payment verified successfully.');
            }

            $this->issueReceipt($donation, $gatewayPaymentId, $successful);
        });
    }

    private function markFailed(DonationPayment $payment, array $response, string $remarks): void
    {
        DB::transaction(function () use ($payment, $response, $remarks) {
            $lockedPayment = DonationPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $donation = Donation::query()->whereKey($lockedPayment->donation_id)->lockForUpdate()->firstOrFail();

            // A paid donation never goes back to failed.
            if ($lockedPayment->payment_status === 'success' || $donation->status === 'successful') {
                return;
            }

            $lockedPayment->update(['payment_status' => 'failed', 'gateway_response' => $response]);

            $previous = $donation->status;

            if ($previous !== 'failed') {
                $donation->update(['status' => 'failed']);
                $this->history($donation, $previous, 'failed', $remarks);
            }
        });
    }

    private function issueReceipt(Donation $donation, string $gatewayPaymentId, array $payment): void
    {
        if (DonationReceipt::query()->where('donation_id', $donation->id)->exists()) {
            return;
        }

        do {
            $number = 'RCPT-' . now()->format('ymd') . '-' . Str::upper(Str::random(8));
        } while (DonationReceipt::query()->where('receipt_number', $number)->exists());

        DonationReceipt::create([
            'donation_id' => $donation->id,
            'receipt_number' => $number,
            'issued_at' => now(),
            'status' => 'issued',
            'metadata' => [
                'gateway' => 'cashfree',
                'gateway_payment_id' => $gatewayPaymentId,
                'payment_group' => $payment['payment_group'] ?? null,
                'amount' => (float) $donation->amount,
                'currency' => $donation->currency_code,
                'pan' => $donation->pan,
            ],
        ]);
    }

    public function history(Donation $donation, ?string $from, string $to, string $remarks, string $source = 'cashfree', ?int $userId = null): void
    {
        DB::table('donation_status_histories')->insert([
            'donation_id' => $donation->id,
            'changed_by_user_id' => $userId,
            'from_status' => $from,
            'to_status' => $to,
            'source' => $source,
            'remarks' => $remarks,
            'changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function amountMatches($a, $b): bool
    {
        return abs((float) $a - (float) $b) <= 0.001;
    }
}
