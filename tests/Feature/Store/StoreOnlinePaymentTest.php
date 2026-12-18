<?php

use App\Models\CartCheckoutSnapshot;
use App\Models\InventoryReservation;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Store\StoreOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    $this->fakePayuKeys();
    $this->storeSettings([
        'shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true,
        'online_payment_enabled' => true, 'restrict_to_serviceable_pincodes' => false,
        'max_quantity_per_item' => 10, 'payment_window_minutes' => 30,
    ]);
});

/** Puts 2 units in the cart and places an online order. Returns [order, product, user]. */
function placeOnlineOrder($test, int $stock = 5): array
{
    $user = $test->customer();
    $address = $test->addressFor($user);
    $product = $test->storeProduct(250, $stock);

    $test->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    $test->get(route('store.checkout', ['address' => $address->id]))->assertOk();
    $token = session('store_checkout.checkout_token');

    $response = $test->post(route('store.checkout.store'), [
        'checkout_token' => $token,
        'delivery_address' => $address->id,
        'payment_method' => 'payu',
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ]);
    $order = Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole();
    $response->assertRedirect(route('store.payment.pay', $order->order_id));

    return [$order, $product, $user];
}

it('holds stock for an unpaid online order and opens a signed PayU form', function () {
    [$order, $product] = placeOnlineOrder($this);

    expect($order->status)->toBe('awaiting_payment')->and($order->payment_method)->toBe('payu')
        ->and($order->payment_due_at)->not->toBeNull();
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(5)->and($inventory->quantity_reserved)->toBe(2)->and($inventory->quantity_available)->toBe(3);

    $txnid = $order->order_id . '-1';
    $response = $this->get(route('store.payment.pay', $order->order_id))->assertOk()
        ->assertSee('https://test.payu.in/_payment', false)
        ->assertSee('value="' . $txnid . '"', false)
        ->assertSee('value="500.00"', false);

    $expectedHash = hash('sha512', implode('|', ['TESTKEY', $txnid, '500.00', 'Pooja Go store order ' . $order->order_id,
        'Test Devotee', $order->customerProfile->user->email, 'store', '', '', '', '', '', '', '', '', '', 'TESTSALT']));
    expect(Payment::query()->where('payable_id', $order->id)->value('gateway_reference'))->toBe($txnid);
    expect($response->getContent())->toContain($expectedHash);
});

it('marks the order paid after PayU confirms it and turns the hold into a sale once', function () {
    [$order, $product] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();
    $txnid = $order->order_id . '-1';

    // PayU posts the result to the shared return URL, which records it and sends the browser on.
    fakePayu('success', 500);
    $this->post(route('payu.return'), payuPost($txnid, 'success', 500, 'store'))
        ->assertRedirect(route('store.payment.return', $order->order_id));
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.order.confirmation', $order->order_id));

    $order->refresh();
    expect($order->payment_status)->toBe('paid')->and($order->status)->toBe('pending');
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(3)->and($inventory->quantity_reserved)->toBe(0)->and($inventory->quantity_available)->toBe(3);

    // A second confirmation (webhook after the browser return) changes nothing.
    $this->post(route('payu.webhook'), payuPost($txnid, 'success', 500, 'store'))->assertOk();
    $payment = Payment::query()->where('payable_id', $order->id)->where('gateway_name', 'payu')->first();
    expect(data_get($payment->metadata, 'gateway_payment_id'))->toBe('403993715500000001');
    app(StoreOrderService::class)->markPaid($payment, '403993715500000001');
    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(3);
    expect(InventoryTransaction::query()->where('reference_id', $order->id)->where('transaction_type', 'sale')->count())->toBe(1);
});

it('refuses a PayU confirmation for the wrong amount', function () {
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    fakePayu('success', 1.00);
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.payment.failed', $order->order_id));
    expect($order->fresh()->payment_status)->not->toBe('paid');
});

it('never trusts the posted status: only PayU verify_payment can mark an order paid', function () {
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    // A genuinely signed "success" post, but PayU's API says the payment is still pending.
    fakePayu('pending', 500);
    $this->post(route('payu.return'), payuPost($order->order_id . '-1', 'success', 500, 'store'))->assertRedirect();
    expect($order->fresh()->payment_status)->not->toBe('paid');
});

it('keeps the order payable after a failed attempt and starts a new PayU transaction on retry', function () {
    [$order, $product] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    fakePayu('failure', 500);
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.payment.failed', $order->order_id));

    expect($order->fresh()->status)->toBe('awaiting_payment');
    expect($this->inventoryOf($product)->quantity_reserved)->toBe(2);
    $this->get(route('store.payment.failed', $order->order_id))->assertOk();

    $this->get(route('store.payment.pay', $order->order_id))->assertOk()->assertSee('value="' . $order->order_id . '-2"', false);
});

it('cancels overdue unpaid orders and releases the held stock', function () {
    [$order, $product] = placeOnlineOrder($this);
    $order->update(['payment_due_at' => now()->subMinute()]);

    Artisan::call('store:expire-unpaid-orders');

    $order->refresh();
    expect($order->status)->toBe('cancelled')->and($order->payment_status)->toBe('failed');
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(5)->and($inventory->quantity_reserved)->toBe(0)->and($inventory->quantity_available)->toBe(5);
    expect(InventoryReservation::query()->where('reference_id', $order->id)->value('status'))->toBe('expired');
});

it('checks the PayU hash on the webhook before acting on it', function () {
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();
    $txnid = $order->order_id . '-1';
    fakePayu('success', 500);

    $this->post(route('payu.webhook'), payuPost($txnid, 'success', 500, 'store', forged: true))->assertStatus(401);
    expect($order->fresh()->payment_status)->not->toBe('paid');

    $this->post(route('payu.webhook'), payuPost($txnid, 'success', 500, 'store'))->assertOk();
    expect($order->fresh()->payment_status)->toBe('paid');
});

it('runs the PayU return without the session, so the customer stays signed in', function () {
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();
    fakePayu('success', 500);

    $response = $this->post(route('payu.return'), payuPost($order->order_id . '-1', 'success', 500, 'store'));

    $response->assertStatus(303);
    expect(collect($response->headers->getCookies())->map->getName()->all())->not->toContain(config('session.cookie'));
});

it('lets the customer start over: reorder cancels the unpaid order and refills the cart', function () {
    [$order, $product, $user] = placeOnlineOrder($this);

    $this->actingAs($user)->post(route('store.order.reorder', $order->order_id))->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled');
    expect($this->inventoryOf($product)->quantity_reserved)->toBe(0);
    $this->get(route('store.cart'))->assertOk()->assertSee($product->name);
});
