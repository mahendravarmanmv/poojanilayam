<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay (Orders API + Standard Checkout), used for Store orders.
 *
 * 1. createOrder() makes a Razorpay order for the exact amount; the browser can only pay that order.
 * 2. Checkout hands back a signed payment id and the dashboard webhook posts signed events;
 *    verifyCheckoutSignature() and verifyWebhookSignature() check that they really came from Razorpay.
 * 3. A result is only ever applied after verifyOrder() has asked Razorpay server to server.
 */
class RazorpayPaymentService
{
    private const API = 'https://api.razorpay.com/v1';

    private string $keyId;
    private string $keySecret;

    public function __construct()
    {
        $this->keyId = trim((string) config('services.razorpay.key_id'));
        $this->keySecret = trim((string) config('services.razorpay.key_secret'));
    }

    /** Test keys are refused on the production site: there a test card would buy real goods for free. */
    public static function configured(): bool
    {
        $key = trim((string) config('services.razorpay.key_id'));

        return $key !== ''
            && filled(config('services.razorpay.key_secret'))
            && ! (app()->isProduction() && str_starts_with($key, 'rzp_test_'));
    }

    /** The public key id, safe to show in the browser. */
    public function keyId(): string
    {
        return $this->keyId;
    }

    /**
     * @param  array<string, string>  $notes
     * @return string the Razorpay order id (order_...)
     */
    public function createOrder(string $receipt, float $amount, string $currency, array $notes, int $captureMinutes): string
    {
        $response = $this->http()->post(self::API . '/orders', [
            'amount' => self::toPaise($amount),
            'currency' => $currency,
            'receipt' => $receipt,
            'notes' => $notes,
            // Take the money as soon as the bank approves it. An approval that arrives after the
            // payment window is not captured, and Razorpay returns that money by itself.
            'payment' => [
                'capture' => 'automatic',
                'capture_options' => [
                    'automatic_expiry_period' => min(7200, max(12, $captureMinutes)),
                    'manual_expiry_period' => 7200,
                    'refund_speed' => 'normal',
                ],
            ],
        ]);

        $id = (string) $response->json('id');
        if (! $response->successful() || ! str_starts_with($id, 'order_')) {
            throw $this->failure('create order', $response);
        }
        if ((int) $response->json('amount') !== self::toPaise($amount)) {
            throw new RuntimeException('Razorpay order ' . $id . ' has a different amount.');
        }

        return $id;
    }

    /** The notes we stored on a Razorpay order, or null when the order is not in our account. */
    public function orderNotes(string $razorpayOrderId): ?array
    {
        $response = $this->http()->get(self::API . '/orders/' . rawurlencode($razorpayOrderId));

        if (in_array($response->status(), [400, 404], true)) {
            return null;
        }
        if (! $response->successful()) {
            throw $this->failure('fetch order', $response);
        }

        return (array) $response->json('notes');
    }

    /**
     * Ask Razorpay for the real state of an order's payments.
     *
     * @return array{status: string, payment_id: string, amount: int, refunded: int, currency: string, mode: ?string, message: ?string}
     *   status is one of: success (money captured), failure, pending, not_found. Amounts are in paise.
     */
    public function verifyOrder(string $razorpayOrderId): array
    {
        $response = $this->http()->get(self::API . '/orders/' . rawurlencode($razorpayOrderId) . '/payments');
        if (! $response->successful() || ! is_array($response->json('items'))) {
            throw $this->failure('fetch order payments', $response);
        }

        $payments = collect($response->json('items'))
            ->filter(fn ($p) => is_array($p) && ($p['order_id'] ?? null) === $razorpayOrderId)
            ->sortByDesc('created_at');

        // A refunded payment was captured first, so it still counts as paid; the refund is applied after.
        $taken = $payments->first(fn ($p) => ($p['status'] ?? '') === 'captured')
            ?? $payments->first(fn ($p) => ($p['status'] ?? '') === 'refunded' && ($p['captured'] ?? false));
        $open = $payments->first(fn ($p) => in_array($p['status'] ?? '', ['created', 'authorized'], true));
        $payment = $taken ?? $open ?? $payments->first();

        return [
            'status' => match (true) {
                $taken !== null => 'success',
                $open !== null => 'pending',
                $payment !== null => 'failure',
                default => 'not_found',
            },
            'payment_id' => (string) ($payment['id'] ?? ''),
            'amount' => (int) ($payment['amount'] ?? 0),
            'refunded' => (int) ($payment['amount_refunded'] ?? 0),
            'currency' => (string) ($payment['currency'] ?? ''),
            'mode' => isset($payment['method']) ? (string) $payment['method'] : null,
            'message' => isset($payment['error_description']) ? (string) $payment['error_description'] : null,
        ];
    }

    /** True when the money was taken in full. The amount can only be higher when Razorpay adds its fee to it. */
    public static function isPaid(array $verified, float $expectedAmount, string $currency): bool
    {
        return $verified['status'] === 'success'
            && $verified['payment_id'] !== ''
            && $verified['currency'] === $currency
            && $verified['amount'] >= self::toPaise($expectedAmount);
    }

    public function verifyCheckoutSignature(string $razorpayOrderId, string $paymentId, string $signature): bool
    {
        return self::configured()
            && hash_equals(hash_hmac('sha256', $razorpayOrderId . '|' . $paymentId, $this->keySecret), $signature);
    }

    /** The webhook has its own secret, and the signature covers the raw body exactly as received. */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = trim((string) config('services.razorpay.webhook_secret'));

        return $secret !== '' && hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public static function toPaise(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function http(): PendingRequest
    {
        if (! self::configured()) {
            throw new RuntimeException('Razorpay keys are not configured.');
        }

        return Http::withBasicAuth($this->keyId, $this->keySecret)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    private function failure(string $action, Response $response): RuntimeException
    {
        return new RuntimeException('Razorpay could not ' . $action . ' (HTTP ' . $response->status() . '): '
            . ($response->json('error.description') ?: 'no details'));
    }
}
