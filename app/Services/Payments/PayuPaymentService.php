<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayU India (PayU Hosted Checkout).
 *
 * 1. checkoutForm() gives the fields the browser POSTs to PayU's payment page (signed with the salt).
 * 2. PayU POSTs the result back to our return URL and to the dashboard webhook; verifyResponseHash()
 *    checks that those posts really came from PayU.
 * 3. A result is only ever applied after verifyPayment() has asked PayU server to server, so a forged
 *    or replayed post can never mark anything paid.
 */
class PayuPaymentService
{
    /** PayU allows at most 25 characters in a transaction id. */
    public const MAX_TXNID_LENGTH = 25;

    private string $key;
    private string $salt;
    private bool $production;

    public function __construct()
    {
        $this->key = trim((string) config('services.payu.key'));
        $this->salt = trim((string) config('services.payu.salt'));
        $this->production = config('services.payu.environment') === 'production';
    }

    public static function configured(): bool
    {
        return filled(config('services.payu.key')) && filled(config('services.payu.salt'));
    }

    public function isProduction(): bool
    {
        return $this->production;
    }

    public function paymentUrl(): string
    {
        return $this->production ? 'https://secure.payu.in/_payment' : 'https://test.payu.in/_payment';
    }

    private function verifyUrl(): string
    {
        return $this->production
            ? 'https://info.payu.in/merchant/postservice.php?form=2'
            : 'https://test.payu.in/merchant/postservice.php?form=2';
    }

    /**
     * The signed form for PayU's hosted payment page.
     *
     * @param  array{name?: ?string, email?: ?string, phone?: ?string}  $customer
     * @return array{action: string, fields: array<string, string>}
     */
    public function checkoutForm(
        string $txnid,
        float $amount,
        string $productInfo,
        array $customer,
        string $module,
    ): array {
        $this->ensureConfigured();

        if ($txnid === '' || strlen($txnid) > self::MAX_TXNID_LENGTH || ! preg_match('/^[A-Za-z0-9_\-]+$/', $txnid)) {
            throw new RuntimeException('Invalid PayU transaction id.');
        }

        $phone = preg_replace('/\D/', '', (string) ($customer['phone'] ?? ''));
        $phone = strlen($phone) > 10 ? substr($phone, -10) : $phone;

        $fields = [
            'key' => $this->key,
            'txnid' => $txnid,
            'amount' => self::formatAmount($amount),
            'productinfo' => $this->clean($productInfo, 100) ?: 'Pooja Go payment',
            'firstname' => $this->clean((string) ($customer['name'] ?? ''), 60) ?: 'Devotee',
            'email' => trim((string) ($customer['email'] ?? '')) ?: 'noreply@poojago.com',
            'phone' => $phone !== '' ? $phone : '9999999999',
            // udf1 tells the shared return URL and webhook which part of the site this payment belongs to.
            'udf1' => $module,
            'udf2' => '',
            'udf3' => '',
            'udf4' => '',
            'udf5' => '',
            'surl' => route('payu.return'),
            'furl' => route('payu.return'),
        ];

        $fields['hash'] = $this->requestHash($fields);

        return ['action' => $this->paymentUrl(), 'fields' => $fields];
    }

    /**
     * Checks the hash on a result PayU posted to us (return URL or webhook).
     * sha512(SALT|status||||||udf5|udf4|udf3|udf2|udf1|email|firstname|productinfo|amount|txnid|key),
     * prefixed with additionalCharges| when PayU added charges.
     */
    public function verifyResponseHash(array $data): bool
    {
        if (! self::configured()) {
            return false;
        }

        $received = strtolower(trim((string) ($data['hash'] ?? '')));
        if ($received === '' || ($data['key'] ?? null) !== $this->key) {
            return false;
        }

        $parts = [
            $this->salt,
            (string) ($data['status'] ?? ''),
            '', '', '', '', '',
            (string) ($data['udf5'] ?? ''),
            (string) ($data['udf4'] ?? ''),
            (string) ($data['udf3'] ?? ''),
            (string) ($data['udf2'] ?? ''),
            (string) ($data['udf1'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['firstname'] ?? ''),
            (string) ($data['productinfo'] ?? ''),
            (string) ($data['amount'] ?? ''),
            (string) ($data['txnid'] ?? ''),
            $this->key,
        ];

        $sequence = implode('|', $parts);
        if (filled($data['additionalCharges'] ?? null)) {
            $sequence = $data['additionalCharges'] . '|' . $sequence;
        }

        return hash_equals(hash('sha512', $sequence), $received);
    }

    /**
     * Ask PayU for the transaction's real state (verify_payment API).
     *
     * @return array{txnid: string, status: string, mihpayid: string, amount: float, mode: ?string, message: ?string, raw: array}
     *   status is one of: success, failure, pending, not_found
     */
    public function verifyPayment(string $txnid): array
    {
        $this->ensureConfigured();

        $command = 'verify_payment';
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(30)
            ->post($this->verifyUrl(), [
                'key' => $this->key,
                'command' => $command,
                'var1' => $txnid,
                'hash' => hash('sha512', $this->key . '|' . $command . '|' . $txnid . '|' . $this->salt),
            ]);

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)) {
            throw new RuntimeException('PayU verify_payment request failed (HTTP ' . $response->status() . ').');
        }

        // {"status":0,"msg":"Invalid Hash."} and similar mean our key/salt are wrong, not that the payment is missing.
        if ((int) ($body['status'] ?? 0) === 0 && ! is_array($body['transaction_details'] ?? null)) {
            throw new RuntimeException('PayU verify_payment refused the request: ' . ($body['msg'] ?? 'unknown error'));
        }

        $details = data_get($body, 'transaction_details.' . $txnid);
        if (! is_array($details)) {
            // The txnid key can contain dots or dashes; fall back to the first entry.
            $all = data_get($body, 'transaction_details');
            $details = is_array($all) && count($all) === 1 ? reset($all) : null;
        }

        if (! is_array($details) || (string) ($details['txnid'] ?? $txnid) !== $txnid) {
            return ['txnid' => $txnid, 'status' => 'not_found', 'mihpayid' => '', 'amount' => 0.0, 'mode' => null, 'message' => null, 'raw' => $body];
        }

        $status = strtolower(trim((string) ($details['status'] ?? '')));
        $unmapped = strtolower(trim((string) ($details['unmappedstatus'] ?? '')));

        $normalised = match (true) {
            $status === 'success' && in_array($unmapped, ['', 'captured'], true) => 'success',
            in_array($status, ['failure', 'failed'], true) => 'failure',
            in_array($unmapped, ['failed', 'usercancelled', 'dropped', 'bounced', 'cancelled'], true) => 'failure',
            $status === 'not found' => 'not_found',
            default => 'pending',
        };

        return [
            'txnid' => $txnid,
            'status' => $normalised,
            'mihpayid' => (string) ($details['mihpayid'] ?? ''),
            'amount' => (float) ($details['amt'] ?? $details['transaction_amount'] ?? 0),
            'mode' => isset($details['mode']) ? (string) $details['mode'] : null,
            'message' => isset($details['error_Message']) ? (string) $details['error_Message'] : (isset($details['field9']) ? (string) $details['field9'] : null),
            'raw' => $details,
        ];
    }

    /** True when PayU says this transaction was captured for exactly this amount. */
    public static function isPaid(array $verified, float $expectedAmount): bool
    {
        return ($verified['status'] ?? null) === 'success'
            && ($verified['mihpayid'] ?? '') !== ''
            && abs((float) ($verified['amount'] ?? 0) - $expectedAmount) <= 0.009;
    }

    public static function formatAmount(float $amount): string
    {
        return number_format(round($amount, 2), 2, '.', '');
    }

    /** sha512(key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||SALT) */
    private function requestHash(array $f): string
    {
        return hash('sha512', implode('|', [
            $f['key'], $f['txnid'], $f['amount'], $f['productinfo'], $f['firstname'], $f['email'],
            $f['udf1'], $f['udf2'], $f['udf3'], $f['udf4'], $f['udf5'],
            '', '', '', '', '',
            $this->salt,
        ]));
    }

    /** PayU rejects some characters in hashed text fields; keep letters, digits and simple punctuation. */
    private function clean(string $value, int $max): string
    {
        $value = preg_replace('/[^\pL\pN\s\.,\-\/&()#]/u', '', $value) ?? '';

        return mb_substr(trim(preg_replace('/\s+/', ' ', $value) ?? ''), 0, $max);
    }

    private function ensureConfigured(): void
    {
        if (! self::configured()) {
            throw new RuntimeException('PayU key and salt are not configured.');
        }
    }
}
