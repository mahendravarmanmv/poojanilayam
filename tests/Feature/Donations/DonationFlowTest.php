<?php

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReceipt;
use App\Models\DonationType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'services.cashfree.client_id' => 'test_client',
        'services.cashfree.client_secret' => 'test_secret',
        'services.cashfree.environment' => 'sandbox',
    ]);

    $code = 'T' . Str::upper(Str::random(6));
    $this->type = DonationType::query()->create([
        'type_code' => $code, 'name' => 'Birthday ' . $code, 'slug' => 'birthday-' . Str::lower($code),
        'description' => 'Celebrate with a meal for a child.', 'status' => 'active', 'sort_order' => 1,
    ]);

    $GLOBALS['donationCashfree'] = ['orderStatus' => 'ACTIVE', 'paymentStatus' => null, 'amount' => 1001];
    Http::fake(function ($request) {
        $state = $GLOBALS['donationCashfree'];
        $path = parse_url($request->url(), PHP_URL_PATH);

        if ($request->method() === 'POST' && str_ends_with($path, '/pg/orders')) {
            return Http::response(['order_id' => $request['order_id'], 'cf_order_id' => '999', 'payment_session_id' => 'session_donation_test']);
        }
        if (str_ends_with($path, '/payments')) {
            return Http::response($state['paymentStatus'] ? [[
                'cf_payment_id' => 'CFPAY555', 'order_id' => $GLOBALS['donationOrderId'] ?? null,
                'payment_status' => $state['paymentStatus'], 'payment_amount' => $state['amount'],
                'payment_currency' => 'INR', 'payment_group' => 'upi', 'payment_time' => now()->toIso8601String(),
            ]] : []);
        }

        return Http::response([
            'order_id' => rawurldecode(basename($path)), 'order_amount' => $state['amount'],
            'order_currency' => 'INR', 'order_status' => $state['orderStatus'],
        ]);
    });
});

function donationPayload(array $overrides = []): array
{
    return array_merge([
        'donation_type_id' => test()->type->id,
        'amount' => 1001,
        'donor_name' => 'Lakshmi Test',
        'donor_email' => 'lakshmi@example.test',
        'donor_mobile' => '98765 43210',
        'pan' => 'abcde1234f',
        'donor_message' => 'For my son\'s birthday',
        'consent' => '1',
    ], $overrides);
}

function startDonation(array $overrides = []): Donation
{
    $response = test()->postJson(route('donation.submit'), donationPayload($overrides))
        ->assertOk()
        ->assertJson(['success' => true, 'payment_session_id' => 'session_donation_test']);

    $GLOBALS['donationOrderId'] = $response->json('order_id');

    return Donation::query()->where('reference_id', $response->json('reference_id'))->firstOrFail();
}

it('shows active donation types from admin on the donations page', function () {
    DonationType::query()->create([
        'type_code' => 'HIDDEN' . Str::random(4), 'name' => 'Hidden Inactive Type', 'slug' => 'hidden-' . Str::lower(Str::random(6)),
        'status' => 'inactive', 'sort_order' => 2,
    ]);

    $this->get(route('donation.index'))
        ->assertOk()
        ->assertSee($this->type->name)
        ->assertSee('Choose Your Donation Amount')
        ->assertDontSee('Hidden Inactive Type');

    $this->get(route('donation.donate', ['donation_type_id' => $this->type->id, 'amount' => 2501]))
        ->assertOk()
        ->assertSee($this->type->name)
        ->assertSee('value="2501"', false);
});

it('saves the donation as pending and creates a Cashfree order', function () {
    $donation = startDonation();

    expect($donation->status)->toBe('pending')
        ->and((float) $donation->amount)->toBe(1001.0)
        ->and($donation->donor_mobile)->toBe('9876543210')
        ->and($donation->pan)->toBe('ABCDE1234F')
        ->and($donation->purpose)->toBe($this->type->name);

    $payment = DonationPayment::query()->where('donation_id', $donation->id)->sole();
    expect($payment->payment_status)->toBe('pending')->and($payment->payment_session_id)->toBe('session_donation_test');

    Http::assertSent(fn ($request) => $request->url() === 'https://sandbox.cashfree.com/pg/orders'
        && (float) $request['order_amount'] === 1001.0
        && $request['customer_details']['customer_phone'] === '9876543210');
});

it('rejects invalid donor details without creating records', function () {
    $before = Donation::query()->count();

    $this->postJson(route('donation.submit'), donationPayload([
        'donor_mobile' => '12345', 'pan' => 'BAD', 'amount' => 0, 'consent' => null,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['donor_mobile', 'pan', 'amount', 'consent']);

    expect(Donation::query()->count())->toBe($before);
});

it('marks the donation successful and issues one receipt after Cashfree confirms payment', function () {
    $donation = startDonation();
    $orderId = $GLOBALS['donationOrderId'];

    $GLOBALS['donationCashfree'] = ['orderStatus' => 'PAID', 'paymentStatus' => 'SUCCESS', 'amount' => 1001];

    $this->get(route('donation.payment.return', ['order_id' => $orderId]))
        ->assertRedirect(route('donation.success', ['reference' => $donation->reference_id]));
    // Returning twice (refresh) must not duplicate anything.
    $this->get(route('donation.payment.return', ['order_id' => $orderId]))->assertRedirect();

    $donation->refresh();
    expect($donation->status)->toBe('successful')
        ->and($donation->payment_reference)->toBe('CFPAY555')
        ->and($donation->paid_at)->not->toBeNull()
        ->and(DonationReceipt::query()->where('donation_id', $donation->id)->count())->toBe(1)
        ->and($donation->statusHistories()->where('to_status', 'successful')->count())->toBe(1);

    $this->get(route('donation.success', ['reference' => $donation->reference_id]))
        ->assertOk()
        ->assertSee('Thank you for your donation')
        ->assertSee($donation->receipt->receipt_number);
});

it('does not trust an amount mismatch from Cashfree', function () {
    $donation = startDonation();
    $GLOBALS['donationCashfree'] = ['orderStatus' => 'PAID', 'paymentStatus' => 'SUCCESS', 'amount' => 1];

    $this->get(route('donation.payment.return', ['order_id' => $GLOBALS['donationOrderId']]))->assertRedirect();

    expect($donation->refresh()->status)->toBe('pending');
});

it('marks a failed attempt and offers a retry', function () {
    $donation = startDonation();
    $GLOBALS['donationCashfree'] = ['orderStatus' => 'ACTIVE', 'paymentStatus' => 'FAILED', 'amount' => 1001];

    $this->get(route('donation.payment.return', ['order_id' => $GLOBALS['donationOrderId']]))->assertRedirect();

    expect($donation->refresh()->status)->toBe('failed');

    $this->get(route('donation.success', ['reference' => $donation->reference_id]))
        ->assertOk()
        ->assertSee('did not go through')
        ->assertSee('Try again');
});

it('accepts only signed Cashfree webhooks and syncs the donation', function () {
    $donation = startDonation();
    $GLOBALS['donationCashfree'] = ['orderStatus' => 'PAID', 'paymentStatus' => 'SUCCESS', 'amount' => 1001];

    $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => $GLOBALS['donationOrderId']]]]);
    $timestamp = (string) time();

    $this->call('POST', route('donation.cashfree.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp, 'HTTP_X_WEBHOOK_SIGNATURE' => 'forged',
    ], $body)->assertUnauthorized();
    expect($donation->refresh()->status)->toBe('pending');

    $signature = base64_encode(hash_hmac('sha256', $timestamp . $body, 'test_secret', true));
    $this->call('POST', route('donation.cashfree.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp, 'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
    ], $body)->assertOk();

    expect($donation->refresh()->status)->toBe('successful');
});
