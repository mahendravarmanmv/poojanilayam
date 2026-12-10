<?php

use App\Models\CartCheckoutSnapshot;
use App\Models\InventoryReservation;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CashfreePaymentService;
use App\Services\Store\StoreOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    $GLOBALS["cashfreeFakeRegistered"] = false;
    $this->fakeCashfreeKeys();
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
        'payment_method' => 'cashfree',
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ]);
    $order = Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole();
    $response->assertRedirect(route('store.payment.pay', $order->order_id));

    return [$order, $product, $user];
}

/** Cashfree sandbox answers for this test. The HTTP fake is registered once and reads this state. */
function fakeCashfree(string $orderStatus, ?string $paymentStatus = null, float $amount = 500): void
{
    $GLOBALS["cashfreeFake"] = compact("orderStatus", "paymentStatus", "amount");

    if ($GLOBALS["cashfreeFakeRegistered"] ?? false) {
        return;
    }
    $GLOBALS["cashfreeFakeRegistered"] = true;

    Http::fake(function ($request) {
        $state = $GLOBALS["cashfreeFake"];
        $path = parse_url($request->url(), PHP_URL_PATH);

        if ($request->method() === "POST" && str_ends_with($path, "/pg/orders")) {
            return Http::response(["order_id" => $request["order_id"], "cf_order_id" => "999", "payment_session_id" => "session_test_123"]);
        }
        if (str_ends_with($path, "/payments")) {
            return Http::response($state["paymentStatus"] ? [[
                "cf_payment_id" => "CFPAY123", "payment_status" => $state["paymentStatus"], "payment_amount" => $state["amount"],
                "payment_currency" => "INR", "payment_time" => now()->toIso8601String(), "payment_message" => "Test",
            ]] : []);
        }

        return Http::response(["order_id" => rawurldecode(basename($path)), "order_amount" => $state["amount"], "order_currency" => "INR", "order_status" => $state["orderStatus"]]);
    });
}

it('holds stock for an unpaid online order and opens the Cashfree checkout', function () {
    fakeCashfree('ACTIVE');
    [$order, $product] = placeOnlineOrder($this);

    expect($order->status)->toBe('awaiting_payment')->and($order->payment_method)->toBe('cashfree')
        ->and($order->payment_due_at)->not->toBeNull();
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(5)->and($inventory->quantity_reserved)->toBe(2)->and($inventory->quantity_available)->toBe(3);

    $this->get(route('store.payment.pay', $order->order_id))->assertOk()->assertSee('session_test_123');
    expect(Payment::query()->where('payable_id', $order->id)->value('gateway_reference'))->toBe($order->order_id . '-1');
    Http::assertSent(fn ($request) => $request->url() === 'https://sandbox.cashfree.com/pg/orders' && (float) $request['order_amount'] === 500.0);
});

it('marks the order paid after Cashfree confirms it and turns the hold into a sale once', function () {
    fakeCashfree('ACTIVE');
    [$order, $product] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    fakeCashfree('PAID', 'SUCCESS');
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.order.confirmation', $order->order_id));

    $order->refresh();
    expect($order->payment_status)->toBe('paid')->and($order->status)->toBe('pending');
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(3)->and($inventory->quantity_reserved)->toBe(0)->and($inventory->quantity_available)->toBe(3);

    // A second confirmation (webhook after the browser return) changes nothing.
    $payment = Payment::query()->where('payable_id', $order->id)->where('gateway_name', 'cashfree')->first();
    app(StoreOrderService::class)->markPaid($payment, 'CFPAY123');
    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(3);
    expect(InventoryTransaction::query()->where('reference_id', $order->id)->where('transaction_type', 'sale')->count())->toBe(1);
});

it('refuses a Cashfree confirmation for the wrong amount', function () {
    fakeCashfree('ACTIVE');
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    fakeCashfree('PAID', 'SUCCESS', 1.00);
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.payment.failed', $order->order_id));
    expect($order->fresh()->payment_status)->not->toBe('paid');
});

it('keeps the order payable after a failed attempt', function () {
    fakeCashfree('ACTIVE');
    [$order, $product] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();

    fakeCashfree('ACTIVE', 'FAILED');
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.payment.failed', $order->order_id));

    expect($order->fresh()->status)->toBe('awaiting_payment');
    expect($this->inventoryOf($product)->quantity_reserved)->toBe(2);
    $this->get(route('store.payment.failed', $order->order_id))->assertOk();
});

it('cancels overdue unpaid orders and releases the held stock', function () {
    fakeCashfree('ACTIVE');
    [$order, $product] = placeOnlineOrder($this);
    $order->update(['payment_due_at' => now()->subMinute()]);

    Artisan::call('store:expire-unpaid-orders');

    $order->refresh();
    expect($order->status)->toBe('cancelled')->and($order->payment_status)->toBe('failed');
    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(5)->and($inventory->quantity_reserved)->toBe(0)->and($inventory->quantity_available)->toBe(5);
    expect(InventoryReservation::query()->where('reference_id', $order->id)->value('status'))->toBe('expired');
});

it('verifies the webhook signature before trusting it', function () {
    fakeCashfree('ACTIVE');
    [$order] = placeOnlineOrder($this);
    $this->get(route('store.payment.pay', $order->order_id))->assertOk();
    $body = json_encode(['data' => ['order' => ['order_id' => $order->order_id . '-1']], 'type' => 'PAYMENT_SUCCESS_WEBHOOK']);

    $this->call('POST', route('store.cashfree.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_TIMESTAMP' => '1700000000', 'HTTP_X_WEBHOOK_SIGNATURE' => 'forged',
    ], $body)->assertStatus(401);
    expect($order->fresh()->payment_status)->not->toBe('paid');

    fakeCashfree('PAID', 'SUCCESS');
    $timestamp = (string) time();
    $signature = base64_encode(hash_hmac('sha256', $timestamp . $body, 'TEST_CLIENT_SECRET', true));
    $this->call('POST', route('store.cashfree.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp, 'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
    ], $body)->assertOk();
    expect($order->fresh()->payment_status)->toBe('paid');
});

it('lets the customer start over: reorder cancels the unpaid order and refills the cart', function () {
    fakeCashfree('ACTIVE');
    [$order, $product, $user] = placeOnlineOrder($this);

    $this->actingAs($user)->post(route('store.order.reorder', $order->order_id))->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled');
    expect($this->inventoryOf($product)->quantity_reserved)->toBe(0);
    $this->get(route('store.cart'))->assertOk()->assertSee($product->name);
});
