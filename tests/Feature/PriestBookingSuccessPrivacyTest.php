<?php

use App\Models\PriestBooking;
use App\Models\PriestBookingPayment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/* The page after paying for a priest: the customer's details only for the person who booked. */

beforeEach(function () {
    Mail::fake();
    fakePayuKeys();
    fakePayu('success', 2345, (string) random_int(100000000000, 999999999999));
    $this->priest = linkPriest();
    $this->user = accountUser();
});

function successBooking($test, ?App\Models\User $owner, array $attributes = []): PriestBooking
{
    $booking = accountPriestBooking($attributes + ['pujari_profile_id' => $test->priest->id, 'pujari_service_id' => $test->priest->services()->value('id'),
        'first_name' => 'Zqfirst', 'last_name' => 'Zqlast', 'email' => 'zqdevotee@example.test', 'mobile' => '9123498765', 'address' => '77 Zqstreet', 'city' => 'Zqcity', 'pincode' => '509876',
        'sankalpam' => 'Zqgotram', 'service_amount' => 2345, 'total_amount' => 2345,
        'booking_status' => 'pending_payment', 'payment_status' => 'pending', 'payment_expires_at' => now()->addMinutes(15)] + ($owner ? ['user_id' => $owner->id] : []));
    PriestBookingPayment::create(['priest_booking_id' => $booking->id, 'gateway' => 'payu', 'gateway_order_id' => 'PRIEST_' . $booking->id . '_' . strtoupper(Str::random(8)),
        'amount' => 2345, 'currency' => 'INR', 'payment_status' => 'pending']);

    return $booking;
}

/** PayU posts the result without our cookies, then the browser opens the return page. */
function successReturn($test, PriestBooking $booking)
{
    $order = $booking->payments()->value('gateway_order_id');
    $test->post(route('payu.return'), payuPost($order, 'success', 2345, 'priest'))->assertRedirect($return = route('priest.booking.payment.return', ['order_id' => $order]));

    return $test->get($return);
}

function successPage($test, PriestBooking $booking)
{
    successReturn($test, $booking)->assertRedirect($page = route('priest.booking.success', ['slug' => $test->priest->public_slug]));
    $response = $test->get($page)->assertOk()->assertSee('noindex')->assertDontSee('style="', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');

    return $response;
}

const SUCCESS_PRIVATE = ['Zqfirst', 'Zqlast', 'zqdevotee', '9123498765', 'Zqstreet', 'Zqcity', '509876', 'Zqgotram', '2,345', 'Ref '];

function seesDetails($response, PriestBooking $booking): void
{
    $response->assertSee('Your booking is confirmed')->assertSee($booking->booking_number)->assertSee('Thank you, Zqfirst.')
        ->assertSee('Zqfirst Zqlast · 9123498765')->assertSee('77 Zqstreet, Zqcity')->assertSee('2,345.00')->assertDontSee('sent to you by email');
}

function seesOnlyConfirmation($response, PriestBooking $booking): void
{
    $response->assertSee($booking->booking_number)->assertSee('Zqkarthik Sharma')->assertSee($booking->service_name)->assertSee('7:30 AM')->assertSee('sent to you by email')
        ->assertSee(route('dashboard.bookings'), false);
    foreach (SUCCESS_PRIVATE as $value) {
        $response->assertDontSee($value, false);
    }
}

it('shows everything to the signed-in customer who booked', function () {
    $booking = successBooking($this, $this->user);
    seesDetails(successPage($this->actingAs($this->user), $booking), $booking);
});

it('shows everything to a guest who returns from PayU in the same browser session', function () {
    $booking = successBooking($this, null);
    seesDetails(successPage($this->withSession(['priest_booking_hold' => $booking->id]), $booking), $booking);
});

it('still confirms the booking when the session was lost at PayU, without the details', function (bool $guest) {
    $booking = successBooking($this, $guest ? null : $this->user);
    $page = successPage($this, $booking)->assertSee('Your booking is confirmed')->assertSee('Confirmed &amp; paid', false)->assertSee('Sign in to My Bookings');
    seesOnlyConfirmation($page, $booking);
    expect($booking->fresh()->booking_status)->toBe('confirmed')->and($booking->fresh()->payment_status)->toBe('paid');

    // Signing in from there opens My Bookings.
    $this->get(route('dashboard.bookings'))->assertRedirect(route('login'));
})->with(['signed in when booking' => false, 'guest booking' => true]);

it('hides the details from everyone else who has the address', function (string $who) {
    $booking = successBooking($this, $this->user);
    successReturn($this->actingAs($this->user), $booking);
    $this->flushSession();
    auth()->logout();

    match ($who) {
        'guest' => null,
        'customer' => $this->actingAs(accountUser()),
        'priest' => $this->actingAs($this->priest->user),
        'guest with another booking' => $this->withSession(['priest_booking_hold' => $booking->id + 1]),
        'guest naming this booking' => $this->withSession(['priest_booking_hold' => $booking->id]), // it belongs to an account
    };
    // Without the payment address there is nothing to see at all.
    $this->get(route('priest.booking.success', ['slug' => $this->priest->public_slug]))->assertRedirect(route('priest.book', ['slug' => $this->priest->public_slug]));
    seesOnlyConfirmation(successPage($this, $booking), $booking);
})->with(['guest', 'customer', 'priest', 'guest with another booking', 'guest naming this booking']);

it('keeps the details of a guest booking from a signed-in stranger', function () {
    $booking = successBooking($this, null);
    seesOnlyConfirmation(successPage($this->actingAs($this->user), $booking)->assertSee('Open My Bookings'), $booking);
});

it('keeps failed and pending payments on the booking page', function (string $payu, string $text) {
    $booking = successBooking($this, null);
    fakePayu($payu, 2345, (string) random_int(100000000000, 999999999999));
    $response = successReturn($this, $booking);
    expect($response->headers->get('Location'))->toStartWith(route('priest.book', ['slug' => $this->priest->public_slug]));
    $page = $this->get($response->headers->get('Location'))->assertOk()->assertSee($text);
    foreach (['Zqfirst', 'zqdevotee', '9123498765', 'Zqstreet'] as $value) {
        $page->assertDontSee($value, false);
    }
    $this->get(route('priest.booking.success', ['slug' => $this->priest->public_slug]))->assertRedirect();
})->with([['failure', 'Payment failed.'], ['pending', 'Payment not completed.']]);

it('explains a booking under review to the customer and, without details, to others', function (bool $owner) {
    successBooking($this, null, ['booking_status' => 'confirmed', 'payment_status' => 'paid']); // the time is taken
    $booking = successBooking($this, $this->user);
    $owner && $this->actingAs($this->user);
    $page = successPage($this, $booking)->assertSee('Payment received')->assertSee('Awaiting slot')->assertSee('our team will call you')->assertDontSee('Your booking is confirmed');
    expect($booking->fresh()->booking_status)->toBe('payment_review');
    $owner ? $page->assertSee('77 Zqstreet') : seesOnlyConfirmation($page, $booking);
})->with(['customer' => true, 'somebody else' => false]);

it('sends no name, contact detail or booking number to Google Analytics', function () {
    config(['services.google_analytics.measurement_id' => 'G-TEST12345']);
    $booking = successBooking($this, null);
    $html = successPage($this, $booking)->assertSee('pg-analytics', false)->getContent();
    preg_match('~<head>.*?</head>~s', $html, $head);
    expect($head[0])->not->toContain($booking->booking_number)->not->toContain('Zqfirst');
});
