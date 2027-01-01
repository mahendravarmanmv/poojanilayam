<?php

use App\Mail\AdminAlertMail;
use App\Mail\DonationReceiptMail;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationType;
use App\Services\Donation\DonationPaymentService;
use App\Support\EmailText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    fakePayuKeys();
    Mail::fake();
    config(['mail.delivery' => 'sync', 'mail.admin_address' => 'team@poojago.test', 'mail.customer_reply_to.address' => 'info@poojago.com']);
});

/** A pending donation and its PayU payment. */
function donationAwaitingPayment(array $attributes = []): array
{
    $code = 'T' . Str::upper(Str::random(8));
    $type = DonationType::query()->create(['type_code' => $code, 'name' => 'Birthday ' . $code, 'slug' => Str::lower($code), 'status' => 'active', 'sort_order' => 1]);
    $donation = Donation::query()->create($attributes + [
        'donation_type_id' => $type->id, 'donation_id' => 'DON-T' . Str::upper(Str::random(8)), 'reference_id' => 'PND-T' . Str::upper(Str::random(8)),
        'amount' => 11, 'currency_code' => 'INR', 'status' => 'pending', 'donor_name' => 'Lakshmi Devi', 'donor_email' => 'lakshmi@example.test',
        'donor_mobile' => '9876543210', 'purpose' => $type->name, 'pan' => 'ABCDE1234F', 'donor_message' => 'For my mother',
    ]);
    $payment = DonationPayment::query()->create([
        'donation_id' => $donation->id, 'gateway' => 'payu', 'gateway_order_id' => 'DONATION_' . $donation->id . '_' . Str::upper(Str::random(8)),
        'amount' => 11, 'currency' => 'INR', 'payment_status' => 'pending',
    ]);

    return [$donation, $payment];
}

function assertOneReceiptEmail(Donation $donation): void
{
    Mail::assertSent(DonationReceiptMail::class, 1);
    Mail::assertSent(DonationReceiptMail::class, fn ($mail) => $mail->hasTo('lakshmi@example.test') && $mail->hasReplyTo('info@poojago.com')
        && str_contains($mail->subjectLine(), $donation->fresh()->receipt->receipt_number));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => $mail->hasTo('team@poojago.test') && $mail->hasReplyTo('lakshmi@example.test')
        && str_contains($mail->subjectLine(), $donation->donation_id));
    Mail::assertSentCount(2);
}

it('emails the receipt and the team alert once when the donor returns from PayU', function () {
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('success', 11);

    $this->post(route('payu.return'), payuPost($payment->gateway_order_id, 'success', 11, 'donation'))->assertRedirect();
    $this->get(route('donation.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();
    $this->get(route('donation.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();

    assertOneReceiptEmail($donation);
});

it('emails once when only the webhook arrives', function () {
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('success', 11);

    $this->post(route('payu.webhook'), payuPost($payment->gateway_order_id, 'success', 11, 'donation'))->assertOk();

    assertOneReceiptEmail($donation);
});

it('emails once when the webhook and the return both arrive', function () {
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('success', 11);

    $this->post(route('payu.webhook'), payuPost($payment->gateway_order_id, 'success', 11, 'donation'))->assertOk();
    $this->post(route('payu.return'), payuPost($payment->gateway_order_id, 'success', 11, 'donation'))->assertRedirect();
    $this->get(route('donation.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();

    assertOneReceiptEmail($donation);
});

it('emails once when both requests loaded the payment while it was still pending', function () {
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('success', 11);
    $stale = DonationPayment::query()->findOrFail($payment->id);

    app(DonationPaymentService::class)->sync($payment);
    expect($stale->payment_status)->toBe('pending'); // passes the first check; the locked row stops it
    app(DonationPaymentService::class)->sync($stale);

    assertOneReceiptEmail($donation);
});

it('sends nothing for a failed, pending or mismatched payment', function (string $status, float $amount) {
    [, $payment] = donationAwaitingPayment();
    fakePayu($status, $amount);

    $this->get(route('donation.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();

    Mail::assertNothingSent();
})->with(['failed' => ['failure', 11], 'pending' => ['pending', 11], 'wrong amount' => ['success', 1]]);

it('emails when a failed attempt is later confirmed as paid', function () {
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('failure', 11);
    app(DonationPaymentService::class)->sync($payment);
    Mail::assertNothingSent();

    fakePayu('success', 11);
    app(DonationPaymentService::class)->sync($payment->fresh());

    assertOneReceiptEmail($donation);
});

it('uses the account email when the donation has none, and only alerts the team when there is no email at all', function () {
    $user = accountUser();
    fakePayu('success', 11);

    [, $payment] = donationAwaitingPayment(['donor_email' => null, 'customer_profile_id' => $user->customerProfile->id]);
    app(DonationPaymentService::class)->sync($payment);
    Mail::assertSent(DonationReceiptMail::class, fn ($mail) => $mail->hasTo($user->email));

    [$donation, $payment] = donationAwaitingPayment(['donor_email' => null]);
    fakePayu('success', 11, '403993715500000002'); // PayU payment ids are unique
    app(DonationPaymentService::class)->sync($payment);

    expect($donation->fresh()->status)->toBe('successful');
    Mail::assertSent(DonationReceiptMail::class, 1);
    Mail::assertSent(AdminAlertMail::class, 2);
});

it('shows the receipt page details in the email, with the PAN masked', function () {
    $this->travelTo(Carbon::parse('2026-12-23 08:53:15', 'UTC'));
    [$donation, $payment] = donationAwaitingPayment();
    fakePayu('success', 11, '403993715500000555');
    app(DonationPaymentService::class)->sync($payment);
    $donation->refresh();

    $url = App\Services\Donation\DonationReceiptAccess::emailUrl($donation);
    $html = (new DonationReceiptMail($donation))->render();
    $shared = [$donation->receipt->receipt_number, $donation->donation_id, $donation->reference_id, '403993715500000555', '₹11.00',
        $donation->donationType->name, 'Lakshmi Devi', 'For my mother', '23 Dec 2026, 02:23 PM IST', 'AB*****34F'];

    foreach ([...$shared, 'View / print receipt', 'Section 80G'] as $text) {
        expect($html)->toContain($text)->and(EmailText::fromHtml($html))->toContain($text);
    }
    expect($html)->toContain(e($url))->and(EmailText::fromHtml($html))->toContain($url);
    $page = $this->followingRedirects()->get($url)->assertOk();
    foreach ($shared as $text) {
        $page->assertSee($text);
    }

    $alert = Mail::sent(AdminAlertMail::class)->sole()->render();
    expect($html)->not->toContain('ABCDE1234F')->and($alert)->not->toContain('ABCDE1234F')->toContain('AB*****34F')->toContain('9876543210');
});
