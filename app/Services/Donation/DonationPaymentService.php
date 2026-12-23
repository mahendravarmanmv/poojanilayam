<?php

namespace App\Services\Donation;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReceipt;
use App\Services\Email\TransactionalEmails;
use App\Services\Payments\PayuPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Keeps a donation and its PayU payment in step with what PayU reports.
 * Used by both the browser return URL and the server-to-server webhook, so the
 * result is the same whichever arrives first.
 */
class DonationPaymentService
{
    public function __construct(private PayuPaymentService $payu)
    {
    }

    /**
     * Ask PayU for the transaction state and apply it. Returns the fresh payment.
     */
    public function sync(DonationPayment $payment): DonationPayment
    {
        // Paid ones are final; older (Cashfree) attempts are no longer checked with any gateway.
        if ($payment->payment_status === 'success' || $payment->gateway !== 'payu') {
            return $payment;
        }

        $verified = $this->payu->verifyPayment((string) $payment->gateway_order_id);

        if ($verified['status'] === 'success') {
            if (! PayuPaymentService::isPaid($verified, (float) $payment->amount)) {
                throw new RuntimeException('PayU amount mismatch for ' . $payment->gateway_order_id . '.');
            }

            $this->markPaid($payment, $verified);
        } elseif ($verified['status'] === 'failure') {
            $this->markFailed(
                $payment,
                ['payu' => $verified['raw']],
                Str::limit('PayU payment failed' . ($verified['message'] ? ': ' . $verified['message'] : '.'), 250)
            );
        }

        return $payment->refresh();
    }

    private function markPaid(DonationPayment $payment, array $verified): void
    {
        $paidDonation = DB::transaction(function () use ($payment, $verified): ?Donation {
            $lockedPayment = DonationPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $donation = Donation::query()->whereKey($lockedPayment->donation_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->payment_status === 'success') {
                return null;
            }

            $gatewayPaymentId = (string) $verified['mihpayid'];

            $lockedPayment->update([
                'gateway_payment_id' => $gatewayPaymentId,
                'payment_status' => 'success',
                'paid_at' => now(),
                'gateway_response' => ['payu' => $verified['raw']],
            ]);

            $previous = $donation->status;

            $donation->update([
                'status' => 'successful',
                'payment_reference' => $gatewayPaymentId,
                'paid_at' => now(),
            ]);

            if ($previous !== 'successful') {
                $this->history($donation, $previous, 'successful', 'PayU payment verified successfully.');
            }

            $this->issueReceipt($donation, $gatewayPaymentId, $verified['mode']);

            return $previous !== 'successful' ? $donation : null;
        });

        // Only the request that made the donation paid gets it back, so the PayU return, the webhook
        // and page refreshes send one email between them. Sent after the commit: no lock waits on mail.
        if ($paidDonation) {
            TransactionalEmails::donationReceived($paidDonation);
        }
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

    private function issueReceipt(Donation $donation, string $gatewayPaymentId, ?string $paymentMode): void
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
                'gateway' => 'payu',
                'gateway_payment_id' => $gatewayPaymentId,
                'payment_group' => $paymentMode,
                'amount' => (float) $donation->amount,
                'currency' => $donation->currency_code,
                'pan' => $donation->pan,
            ],
        ]);
    }

    public function history(Donation $donation, ?string $from, string $to, string $remarks, string $source = 'payu', ?int $userId = null): void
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
