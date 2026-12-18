<?php

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReceipt;
use App\Models\DonationType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    fakePayuKeys();

    $code = 'T' . Str::upper(Str::random(6));
    $this->type = DonationType::query()->create([
        'type_code' => $code, 'name' => 'Birthday ' . $code, 'slug' => 'birthday-' . Str::lower($code),
        'description' => 'Celebrate with a meal for a child.', 'status' => 'active', 'sort_order' => 1,
    ]);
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

/** Through the donate form (needs the public donation routes, TEMP-HIDDEN for now). */
function startDonation(array $overrides = []): Donation
{
    $response = test()->postJson(route('donation.submit'), donationPayload($overrides))
        ->assertOk()
        ->assertJson(['success' => true, 'payu' => ['action' => 'https://test.payu.in/_payment']]);

    $GLOBALS['donationOrderId'] = $response->json('order_id');

    return Donation::query()->where('reference_id', $response->json('reference_id'))->firstOrFail();
}

/** A pending donation with its PayU payment, as the donate form leaves it. */
function pendingDonation(): Donation
{
    $donation = Donation::query()->create([
        'donation_type_id' => test()->type->id,
        'donation_id' => 'DON-T' . Str::upper(Str::random(8)),
        'reference_id' => 'PND-T' . Str::upper(Str::random(8)),
        'amount' => 1001, 'currency_code' => 'INR', 'status' => 'pending',
        'donor_name' => 'Lakshmi Test', 'donor_email' => 'lakshmi@example.test', 'donor_mobile' => '9876543210',
        'purpose' => test()->type->name,
    ]);

    $GLOBALS['donationOrderId'] = 'DONATION_' . $donation->id . '_' . Str::upper(Str::random(8));
    DonationPayment::query()->create([
        'donation_id' => $donation->id, 'gateway' => 'payu', 'gateway_order_id' => $GLOBALS['donationOrderId'],
        'amount' => 1001, 'currency' => 'INR', 'payment_status' => 'pending',
    ]);

    return $donation;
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

it('saves the donation as pending and returns a signed PayU form', function () {
    $donation = startDonation();

    expect($donation->status)->toBe('pending')
        ->and((float) $donation->amount)->toBe(1001.0)
        ->and($donation->donor_mobile)->toBe('9876543210')
        ->and($donation->pan)->toBe('ABCDE1234F')
        ->and($donation->purpose)->toBe($this->type->name);

    $payment = DonationPayment::query()->where('donation_id', $donation->id)->sole();
    expect($payment->payment_status)->toBe('pending')->and($payment->gateway)->toBe('payu');
});

it('rejects invalid donor details without creating records', function () {
    $before = Donation::query()->count();

    $this->postJson(route('donation.submit'), donationPayload([
        'donor_mobile' => '12345', 'pan' => 'BAD', 'amount' => 0, 'consent' => null,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['donor_mobile', 'pan', 'amount', 'consent']);

    expect(Donation::query()->count())->toBe($before);
});

it('marks the donation successful and issues one receipt after PayU confirms payment', function () {
    $donation = pendingDonation();
    $orderId = $GLOBALS['donationOrderId'];
    fakePayu('success', 1001, '403993715500000555');

    $this->post(route('payu.return'), payuPost($orderId, 'success', 1001, 'donation'))
        ->assertRedirect(route('donation.payment.return', ['order_id' => $orderId]));
    $this->get(route('donation.payment.return', ['order_id' => $orderId]))
        ->assertRedirect(route('donation.success', ['reference' => $donation->reference_id]));
    // Returning twice (refresh) must not duplicate anything.
    $this->get(route('donation.payment.return', ['order_id' => $orderId]))->assertRedirect();

    $donation->refresh();
    expect($donation->status)->toBe('successful')
        ->and($donation->payment_reference)->toBe('403993715500000555')
        ->and($donation->paid_at)->not->toBeNull()
        ->and(DonationReceipt::query()->where('donation_id', $donation->id)->count())->toBe(1)
        ->and($donation->statusHistories()->where('to_status', 'successful')->count())->toBe(1);

    $this->get(route('donation.success', ['reference' => $donation->reference_id]))
        ->assertOk()
        ->assertSee('Thank you for your donation')
        ->assertSee($donation->receipt->receipt_number);
});

it('does not trust an amount mismatch from PayU', function () {
    $donation = pendingDonation();
    fakePayu('success', 1);

    $this->get(route('donation.payment.return', ['order_id' => $GLOBALS['donationOrderId']]))->assertRedirect();

    expect($donation->refresh()->status)->toBe('pending');
});

it('marks a failed attempt and offers a retry', function () {
    $donation = pendingDonation();
    fakePayu('failure', 1001);

    $this->get(route('donation.payment.return', ['order_id' => $GLOBALS['donationOrderId']]))->assertRedirect();

    expect($donation->refresh()->status)->toBe('failed');

    $this->get(route('donation.success', ['reference' => $donation->reference_id]))
        ->assertOk()
        ->assertSee('did not go through')
        ->assertSee('Try again');
});

it('accepts only correctly hashed PayU webhooks and syncs the donation', function () {
    $donation = pendingDonation();
    fakePayu('success', 1001);

    $this->post(route('payu.webhook'), payuPost($GLOBALS['donationOrderId'], 'success', 1001, 'donation', forged: true))
        ->assertUnauthorized();
    expect($donation->refresh()->status)->toBe('pending');

    $this->post(route('payu.webhook'), payuPost($GLOBALS['donationOrderId'], 'success', 1001, 'donation'))->assertOk();

    expect($donation->refresh()->status)->toBe('successful');
});
