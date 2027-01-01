<?php

use App\Models\Donation;
use App\Models\DonationType;
use App\Models\Order;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

/*
 * Timestamps are stored in UTC and must be shown in India time (UTC + 5:30).
 * 20:30 UTC on 22 December is 2:00 AM on 23 December in India, so both the time and the date differ.
 */
beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-22 20:30:00', 'UTC')));

function istOrder($test, array $attributes = []): Order
{
    $user = $test->customer();

    return Order::query()->forceCreate($attributes + [
        'order_id' => 'PN-TEST-' . Str::upper(Str::random(8)), 'reference_id' => 'CHK-TEST-' . Str::upper(Str::random(8)),
        'customer_profile_id' => $user->customerProfile()->value('id'), 'currency_code' => 'INR',
        'subtotal' => 500, 'discount_amount' => 0, 'tax_amount' => 0, 'shipping_amount' => 0, 'total_amount' => 500,
        'status' => 'pending', 'fulfillment_status' => 'pending', 'payment_status' => 'pending', 'payment_method' => 'cod',
        'placed_at' => now(),
    ]);
}

it('keeps storing timestamps in UTC', function () {
    expect(config('app.timezone'))->toBe('UTC')
        ->and(istOrder($this)->fresh()->getRawOriginal('placed_at'))->toBe('2026-12-22 20:30:00');
});

it('shows the donation receipt time in India time', function (string $paidAt, string $shown) {
    $code = 'T' . Str::upper(Str::random(6));
    $type = DonationType::query()->create(['type_code' => $code, 'name' => $code, 'slug' => Str::lower($code), 'status' => 'active', 'sort_order' => 1]);
    $donation = Donation::query()->create([
        'donation_type_id' => $type->id, 'donation_id' => 'DON-T' . Str::upper(Str::random(8)), 'reference_id' => 'PND-T' . Str::upper(Str::random(8)),
        'amount' => 11, 'currency_code' => 'INR', 'status' => 'successful', 'donor_name' => 'Lakshmi Test',
        'donor_email' => 'lakshmi@example.test', 'donor_mobile' => '9876543210', 'purpose' => $code, 'paid_at' => $paidAt,
    ]);

    $this->followingRedirects()->get(\App\Services\Donation\DonationReceiptAccess::emailUrl($donation))->assertOk()->assertSee($shown);
})->with([
    'same day' => ['2026-12-23 08:53:15', '23 Dec 2026, 02:23 PM IST'],
    'next day in India' => ['2026-12-22 20:30:00', '23 Dec 2026, 02:00 AM IST'],
]);

it('shows order pages in India time', function () {
    $order = istOrder($this);
    $order->statusHistories()->create(['to_status' => 'pending', 'changed_at' => now()]);
    $user = $order->customerProfile->user;

    $this->actingAs($user)->get(route('store.track-order', ['order_number' => $order->order_id, 'email' => $user->email]))
        ->assertOk()->assertSee('Placed 23 Dec 2026')->assertSee('23 Dec 2026, 02:00 AM IST');
    $this->view('frontend.orders.invoice', ['order' => $order])->assertSee('Order placed 23 December 2026')->assertSee('23 Dec 2026');
    $this->get(action([\App\Http\Controllers\Web\Customer\CustomerDashboardController::class, 'index']))->assertOk()->assertSee('23 Dec 2026')->assertDontSee('22 Dec 2026');
});

it('shows how long unpaid items are held in India time', function () {
    $order = istOrder($this, ['status' => 'awaiting_payment', 'payment_method' => 'payu', 'payment_due_at' => now()->addMinutes(30)]);

    $this->actingAs($order->customerProfile->user)->get(route('store.payment.failed', $order->order_id))
        ->assertOk()->assertSee('until 02:30 AM IST')->assertDontSee('@endif');
});

it('shows support tickets in India time', function () {
    $user = $this->customer();
    $ticket = SupportTicket::query()->forceCreate([
        'ticket_id' => 'PN-TKT-T' . Str::upper(Str::random(6)), 'customer_profile_id' => $user->customerProfile()->value('id'),
        'subject' => 'Time check', 'description' => 'Time check', 'status' => 'open',
    ]);
    $ticket->messages()->create(['user_id' => $user->id, 'sender_type' => 'customer', 'message' => 'Hello', 'is_internal' => false, 'sent_at' => now()]);

    $this->actingAs($user)->get(route('support.ticket', $ticket->ticket_id))->assertOk()->assertSee('23 December 2026, 02:00 AM IST');
});
