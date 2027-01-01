<?php

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReceipt;
use App\Models\DonationType;
use App\Services\Donation\DonationReceiptAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/* The donation receipt page: the donor's details only for the donor. */

beforeEach(function () {
    Mail::fake();
    fakePayuKeys();
    fakePayu('success', 4321, (string) random_int(100000000000, 999999999999));
    $code = 'T' . Str::upper(Str::random(8));
    $this->type = DonationType::query()->create(['type_code' => $code, 'name' => 'Zqtype ' . $code, 'slug' => Str::lower($code), 'status' => 'active', 'sort_order' => 1]);
});

/** Through the donate form, in the current browser. */
function receiptDonation($test): Donation
{
    $response = $test->postJson(route('donation.submit'), ['donation_type_id' => $test->type->id, 'amount' => 4321, 'donor_name' => 'Zqdonor Devi', 'donor_email' => 'zqdonor@example.test',
        'donor_mobile' => '9123498765', 'pan' => 'ZQXWE1234F', 'address' => '77 Zqstreet', 'donor_message' => 'Zqmessage', 'consent' => '1'])->assertOk();

    return Donation::query()->where('reference_id', $response->json('reference_id'))->sole();
}

/** PayU posts the result; gives the address the browser is sent to. */
function receiptReturn($test, Donation $donation, string $status = 'success', bool $forged = false): string
{
    $order = $donation->payments()->value('gateway_order_id');

    return $test->post(route('payu.return'), payuPost($order, $status, 4321, 'donation', $forged))->assertStatus(303)->headers->get('Location');
}

function receiptUrl(Donation $donation): string
{
    return route('donation.success', ['reference' => $donation->reference_id]);
}

/** Another browser: no session, nobody signed in. */
function newBrowser($test): void
{
    $test->flushSession();
    auth()->logout();
    app()->forgetScopedInstances();
}

function seesReceipt($response): void
{
    $response->assertOk()->assertSee('Zqdonor Devi')->assertSee('4,321.00')->assertSee('Zqmessage')->assertSee('ZQ*****34F')->assertDontSee('ZQXWE1234F')->assertSee('noindex');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
}

function seesNoReceipt($response, Donation $donation): void
{
    $response->assertOk()->assertSee('the details are not shown here')->assertSee('noindex')->assertDontSee('style="', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
    $receipt = DonationReceipt::query()->where('donation_id', $donation->id)->value('receipt_number');
    foreach (array_filter(['Zqdonor', 'zqdonor', '4,321', '4321', 'Zqmessage', 'ZQ*', 'ZQXWE', '9123498765', 'Zqstreet', 'Zqtype', $donation->donation_id, $donation->fresh()->payment_reference, $receipt]) as $value) {
        $response->assertDontSee($value, false);
    }
}

it('shows the full receipt to a guest donor after payment', function () {
    $donation = receiptDonation($this);
    $this->get(receiptReturn($this, $donation))->assertRedirect(receiptUrl($donation));
    seesReceipt($this->get(receiptUrl($donation))->assertSee('Thank you for your donation')->assertSee('Print receipt'));
});

it('shows the full receipt when the session was lost at PayU, and only once per return', function () {
    $donation = receiptDonation($this);
    newBrowser($this);
    $return = receiptReturn($this, $donation);

    // The key never stays in the address, and refreshing keeps working.
    $this->get($return)->assertRedirect(receiptUrl($donation));
    seesReceipt($this->get(receiptUrl($donation)));
    seesReceipt($this->get(receiptUrl($donation)));

    // The same return address, and the same PayU post sent again, open nothing in another browser.
    newBrowser($this);
    $this->get($return)->assertRedirect(receiptUrl($donation));
    seesNoReceipt($this->get(receiptUrl($donation)), $donation);
    $again = receiptReturn($this, $donation);
    expect($again)->toBe(route('donation.payment.return', ['order_id' => $donation->payments()->value('gateway_order_id')]));
    $this->get($again)->assertRedirect(receiptUrl($donation));
    seesNoReceipt($this->get(receiptUrl($donation)), $donation);
});

it('gives the key also when the webhook was first', function () {
    $donation = receiptDonation($this);
    newBrowser($this);
    $this->post(route('payu.webhook'), payuPost($donation->payments()->value('gateway_order_id'), 'success', 4321, 'donation'))->assertOk();
    $this->get(receiptReturn($this, $donation))->assertRedirect();
    seesReceipt($this->get(receiptUrl($donation)));
});

it('gives no key for a forged, old or unused late return', function (string $case) {
    $donation = receiptDonation($this);
    newBrowser($this);
    if ($case === 'old') {
        $this->travel(7)->hours();
    }
    $return = receiptReturn($this, $donation, forged: $case === 'forged');
    if ($case === 'late') {
        expect($return)->toContain('receipt=');
        $this->travel(6)->minutes();
    } else {
        expect($return)->not->toContain('receipt=');
    }
    $this->get($return)->assertRedirect();
    seesNoReceipt($this->get(receiptUrl($donation)), $donation);
})->with(['forged', 'old', 'late']);

it('does not accept the key of another donation', function () {
    $mine = receiptDonation($this);
    $other = receiptDonation($this);
    newBrowser($this);
    parse_str(parse_url(receiptReturn($this, $mine), PHP_URL_QUERY), $query);
    $this->get(route('donation.payment.return', ['order_id' => $other->payments()->value('gateway_order_id'), 'receipt' => $query['receipt']]))->assertRedirect();
    seesNoReceipt($this->get(receiptUrl($other)), $other);
    $this->get(route('donation.payment.return', ['order_id' => $other->payments()->value('gateway_order_id'), 'receipt' => ['x']]))->assertRedirect();
});

it('shows a signed-in donor the receipt in any browser, and not another customer', function () {
    $user = accountUser();
    $donation = receiptDonation($this->actingAs($user));
    expect($donation->customer_profile_id)->toBe($user->customerProfile->id);
    $this->get(receiptReturn($this, $donation));
    newBrowser($this);
    seesReceipt($this->actingAs($user)->get(receiptUrl($donation)));

    newBrowser($this);
    seesNoReceipt($this->actingAs(accountUser())->get(receiptUrl($donation))->assertSee('Open My Donations'), $donation);
});

it('shows a stranger with the address only that the donation was received', function () {
    $donation = receiptDonation($this);
    $this->get(receiptReturn($this, $donation));
    newBrowser($this);

    seesNoReceipt($this->get(receiptUrl($donation))->assertSee('Donation received')->assertSee('The receipt is emailed to the donor')->assertSee('Sign in to My Donations'), $donation);
    // Nor through the return address without PayU's post.
    $this->get(route('donation.payment.return', ['order_id' => $donation->payments()->value('gateway_order_id')]))->assertRedirect(receiptUrl($donation));
    seesNoReceipt($this->get(receiptUrl($donation)), $donation);
    $this->get(route('donation.success', ['reference' => ['x']]))->assertNotFound();
});

it('opens the full receipt from the link in the email, also when an email program adds to it', function () {
    $donation = receiptDonation($this);
    $this->get(receiptReturn($this, $donation));
    newBrowser($this);
    $link = DonationReceiptAccess::emailUrl($donation);

    $this->get(str_replace('signature=', 'signature=0', $link))->assertRedirect(receiptUrl($donation));
    seesNoReceipt($this->get(receiptUrl($donation)), $donation);

    foreach ([$link, $link . '&utm_source=email'] as $address) {
        newBrowser($this);
        $this->get($address)->assertRedirect(receiptUrl($donation));
        seesReceipt($this->get(receiptUrl($donation)));
    }
    // A signature belongs to one donation.
    $other = receiptDonation($this);
    newBrowser($this);
    $this->get(str_replace($donation->reference_id, $other->reference_id, $link))->assertRedirect();
    seesNoReceipt($this->get(receiptUrl($other)), $other);
});

it('keeps failed and pending payments', function (string $status, string $donorTitle, string $otherTitle) {
    fakePayu($status, 4321);
    $donation = receiptDonation($this);
    $this->get(receiptReturn($this, $donation, $status))->assertRedirect(receiptUrl($donation));
    seesReceipt($this->get(receiptUrl($donation))->assertSee($donorTitle));
    newBrowser($this);
    seesNoReceipt($this->get(receiptUrl($donation))->assertSee($otherTitle)->assertDontSee('emailed to the donor'), $donation);
})->with([['failure', 'Your payment did not go through', 'The payment did not go through'], ['pending', 'We are confirming your payment', 'We are confirming your payment']]);
