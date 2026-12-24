<?php

use App\Models\CartCheckoutSnapshot;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    config(['services.razorpay' => ['key_id' => 'rzp_test_KEY', 'key_secret' => 'RZPSECRET', 'webhook_secret' => 'HOOKSECRET']]);
    $this->fakePayuKeys();
    $this->storeSettings([
        'shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true,
        'online_payment_enabled' => true, 'razorpay_enabled' => true, 'restrict_to_serviceable_pincodes' => false,
        'max_quantity_per_item' => 10, 'payment_window_minutes' => 30,
    ]);

    // One fake for both gateways. $this->rzp: razorpay order id => its payments; 'down' makes the API fail.
    $this->rzp = [];
    $this->rzpNotes = [];
    $this->rzpDown = false;
    $this->payu = ['status' => 'Not Found'];
    Http::preventStrayRequests();
    Http::fake(function ($request) {
        if (str_contains($request->url(), 'payu.in')) {
            $txnid = (string) $request['var1'];

            return Http::response(['status' => 1, 'transaction_details' => [$txnid => $this->payu + ['txnid' => $txnid, 'mihpayid' => 'PAYU1', 'amt' => '500.00']]]);
        }
        if ($this->rzpDown) {
            return Http::response(['error' => ['description' => 'down']], 503);
        }
        expect($request->header('Authorization')[0])->toBe('Basic ' . base64_encode('rzp_test_KEY:RZPSECRET'));
        if ($request->method() === 'POST') {
            $id = 'order_T' . (count($this->rzp) + 1);
            $this->rzp[$id] = [];
            $this->rzpNotes[$id] = $request['notes'];
            $this->rzpCreated = $request->data();

            return Http::response(['id' => $id, 'amount' => $request['amount'], 'status' => 'created']);
        }
        preg_match('#/orders/(order_\w+)(/payments)?$#', $request->url(), $m);
        if (! isset($this->rzp[$m[1]])) {
            return Http::response(['error' => ['description' => 'The id provided does not exist']], 400);
        }

        return isset($m[2])
            ? Http::response(['items' => $this->rzp[$m[1]]])
            : Http::response(['id' => $m[1], 'notes' => $this->rzpNotes[$m[1]]]);
    });
});

function rzpPayment(string $orderId, string $status, array $extra = []): array
{
    return $extra + ['id' => 'pay_A1', 'order_id' => $orderId, 'status' => $status, 'captured' => in_array($status, ['captured', 'refunded'], true),
        'amount' => 50000, 'currency' => 'INR', 'amount_refunded' => 0, 'method' => 'upi', 'created_at' => 1, 'error_description' => $status === 'failed' ? 'Bank declined' : null];
}

function rzpOrder($test, string $method = 'razorpay'): array
{
    $user = $test->customer();
    $address = $test->addressFor($user);
    $product = $test->storeProduct(250, 5);
    $test->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    $test->get(route('store.checkout', ['address' => $address->id]))->assertOk();
    $token = session('store_checkout.checkout_token');
    $test->post(route('store.checkout.store'), [
        'checkout_token' => $token, 'delivery_address' => $address->id, 'payment_method' => $method,
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ])->assertRedirect();

    return [Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole(), $product, $user];
}

function rzpVerify($test, Order $order, string $rzpOrder, string $payId = 'pay_A1', ?string $signature = null)
{
    return $test->post(route('store.payment.verify', $order->order_id), [
        'razorpay_order_id' => $rzpOrder, 'razorpay_payment_id' => $payId,
        'razorpay_signature' => $signature ?? hash_hmac('sha256', $rzpOrder . '|' . $payId, 'RZPSECRET'),
    ]);
}

function rzpHook($test, string $event, string $rzpOrder, string $secret = 'HOOKSECRET')
{
    $body = json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => ['id' => 'pay_A1', 'order_id' => $rzpOrder]]]]);

    return $test->call('POST', route('razorpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret),
    ], $body);
}

function rzpRow(Order $order): Payment
{
    return Payment::query()->where('payable_type', Order::class)->where('payable_id', $order->id)->sole();
}

it('offers Razorpay only when it is switched on and has usable keys', function () {
    $user = $this->customer();
    $this->addressFor($user);
    $product = $this->storeProduct(250, 5);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    $this->get(route('store.checkout'))->assertOk()->assertSee('Pay with Razorpay')->assertSee('Pay with PayU')->assertSee('Cash on delivery');

    config(['services.razorpay.key_secret' => null]);
    $this->get(route('store.checkout'))->assertOk()->assertDontSee('Razorpay')->assertSee('via PayU');

    // Test keys must never sell real goods on the live site.
    config(['services.razorpay.key_secret' => 'RZPSECRET']);
    app()->detectEnvironment(fn () => 'production');
    expect(App\Services\Payments\RazorpayPaymentService::configured())->toBeFalse();
    app()->detectEnvironment(fn () => 'testing');

    $this->storeSettings(['razorpay_enabled' => false]);
    $this->get(route('store.checkout'))->assertDontSee('Razorpay');
});

it('opens Razorpay for the exact amount and reuses the Razorpay order on a refresh', function () {
    [$order, $product] = rzpOrder($this);
    expect($order->payment_method)->toBe('razorpay')->and($order->status)->toBe('awaiting_payment');
    expect($this->inventoryOf($product)->quantity_reserved)->toBe(2);

    $page = $this->get(route('store.payment.pay', $order->order_id))->assertOk()
        ->assertSee('checkout.razorpay.com/v1/checkout.js', false)->assertSee('order_T1')->assertSee('rzp_test_KEY')->assertDontSee('RZPSECRET');
    expect($page->getContent())->not->toContain('payu.in');
    expect($this->rzpCreated['amount'])->toBe(50000)->and($this->rzpCreated['currency'])->toBe('INR')
        ->and(strlen($this->rzpCreated['receipt']))->toBeLessThanOrEqual(40);

    $this->get(route('store.payment.pay', $order->order_id))->assertOk()->assertSee('order_T1');
    expect($this->rzp)->toHaveCount(1);
});

it('marks the order paid once after Razorpay confirms the money', function () {
    [$order, $product] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];

    rzpVerify($this, $order, 'order_T1')->assertRedirect(route('store.order.confirmation', $order->order_id));
    $order->refresh();
    expect($order->payment_status)->toBe('paid')->and($order->status)->toBe('pending')->and($order->payment_method)->toBe('razorpay');
    expect(data_get(rzpRow($order)->metadata, 'gateway_payment_id'))->toBe('pay_A1');

    // Repeated and late events change nothing.
    rzpHook($this, 'payment.captured', 'order_T1')->assertOk();
    rzpHook($this, 'order.paid', 'order_T1')->assertOk();
    rzpHook($this, 'payment.failed', 'order_T1')->assertOk();
    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(3);
    expect($order->fresh()->admin_notes)->toBeNull()->and($order->fresh()->payment_status)->toBe('paid');
    $this->get(route('store.payment.pay', $order->order_id))->assertRedirect(route('store.order.confirmation', $order->order_id));
});

it('refuses forged signatures, other orders and other customers', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'created')];

    rzpVerify($this, $order, 'order_T1', 'pay_A1', str_repeat('a', 64))->assertRedirect(route('store.payment.failed', $order->order_id))->assertSessionHas('error');
    // A correctly signed payment for a Razorpay order that is not this order's.
    rzpVerify($this, $order, 'order_OTHER')->assertRedirect(route('store.payment.failed', $order->order_id))->assertSessionHas('error');
    expect($order->fresh()->payment_status)->not->toBe('paid');

    $this->actingAs($this->customer());
    rzpVerify($this, $order, 'order_T1')->assertNotFound();
});

it('refuses a payment of the wrong amount or currency', function (array $extra) {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured', $extra)];

    rzpHook($this, 'payment.captured', 'order_T1')->assertStatus(500);
    expect($order->fresh()->payment_status)->not->toBe('paid');
})->with([[['amount' => 100]], [['currency' => 'USD']]]);

it('checks the webhook signature and ignores events that are not ours', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];

    rzpHook($this, 'payment.captured', 'order_T1', 'WRONG')->assertStatus(401);
    expect($order->fresh()->payment_status)->not->toBe('paid');
    rzpHook($this, 'payment.captured', 'order_UNKNOWN')->assertOk()->assertJson(['message' => 'Ignored.']);
    rzpHook($this, 'settlement.processed', 'order_T1')->assertOk()->assertJson(['message' => 'Ignored.']);
    expect($order->fresh()->payment_status)->not->toBe('paid');

    config(['services.razorpay.webhook_secret' => '']);
    rzpHook($this, 'payment.captured', 'order_T1', '')->assertStatus(401);
});

it('asks the customer to wait, not pay again, while Razorpay is confirming', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzpDown = true;

    rzpVerify($this, $order, 'order_T1')->assertRedirect(route('store.payment.failed', $order->order_id));
    $this->get(route('store.payment.failed', $order->order_id))->assertOk()->assertSee('confirming your payment')->assertSee('Check again')->assertDontSee('No money has been taken');
    $this->get(route('store.payment.pay', ['order' => $order->order_id, 'method' => 'payu']))->assertRedirect(route('store.payment.failed', $order->order_id));
    $this->post(route('store.order.reorder', $order->order_id))->assertRedirect(route('store.payment.failed', $order->order_id));
    $order->update(['payment_due_at' => now()->subMinute()]);
    Artisan::call('store:expire-unpaid-orders');
    expect($order->fresh()->status)->toBe('awaiting_payment');

    $this->rzpDown = false;
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];
    $this->get(route('store.payment.return', $order->order_id))->assertRedirect(route('store.order.confirmation', $order->order_id));
});

it('lets the customer retry after a failure, with either gateway', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'failed')];
    rzpHook($this, 'payment.failed', 'order_T1')->assertOk();

    $this->get(route('store.payment.failed', $order->order_id))->assertOk()->assertSee('Bank declined')->assertSee('Try payment again')->assertSee('Pay with PayU instead');
    $this->get(route('store.payment.pay', ['order' => $order->order_id, 'method' => 'payu']))->assertOk()->assertSee('https://test.payu.in/_payment', false);
    expect($order->fresh()->payment_method)->toBe('payu')->and(rzpRow($order)->gateway_name)->toBe('payu');

    $this->get(route('store.payment.pay', ['order' => $order->order_id, 'method' => 'razorpay']))->assertOk()->assertSee('order_T2');
    expect($order->fresh()->payment_method)->toBe('razorpay');
});

it('finds a payment made at the first gateway before offering the second', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];
    $this->get(route('store.payment.pay', ['order' => $order->order_id, 'method' => 'payu']))->assertRedirect(route('store.order.confirmation', $order->order_id));

    [$second] = rzpOrder($this, 'payu');
    $this->get(route('store.payment.pay', $second->order_id))->assertOk();
    $this->payu = ['status' => 'success', 'unmappedstatus' => 'captured'];
    $this->get(route('store.payment.pay', ['order' => $second->order_id, 'method' => 'razorpay']))->assertRedirect(route('store.order.confirmation', $second->order_id));
    expect($second->fresh()->payment_method)->toBe('payu');
});

it('accepts late money on an earlier attempt and flags a second payment for refund', function () {
    [$order, $product] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->get(route('store.payment.pay', ['order' => $order->order_id, 'method' => 'payu']))->assertOk();
    $txnid = rzpRow($order)->gateway_reference;

    // The first window was still open in another tab and is paid now.
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];
    rzpHook($this, 'payment.captured', 'order_T1')->assertOk();
    expect($order->fresh()->payment_status)->toBe('paid')->and($order->fresh()->payment_method)->toBe('razorpay')
        ->and(rzpRow($order)->gateway_reference)->toBe('order_T1');

    // PayU is paid as well: still one sale, and the team is told once.
    $this->payu = ['status' => 'success', 'unmappedstatus' => 'captured'];
    $this->post(route('payu.webhook'), payuPost($txnid, 'success', 500, 'store'))->assertOk();
    $this->post(route('payu.webhook'), payuPost($txnid, 'success', 500, 'store'))->assertOk();
    expect(substr_count((string) $order->fresh()->admin_notes, 'paid twice'))->toBe(1)
        ->and($order->fresh()->admin_notes)->toContain('PayU dashboard, payment PAYU1');
    expect(rzpRow($order)->gateway_name)->toBe('razorpay')->and($this->inventoryOf($product)->quantity_on_hand)->toBe(3);
});

it('records part and full refunds made in Razorpay', function () {
    [$order] = rzpOrder($this);
    $this->get(route('store.payment.pay', $order->order_id));
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];
    rzpHook($this, 'payment.captured', 'order_T1')->assertOk();

    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured', ['amount_refunded' => 20000])];
    rzpHook($this, 'refund.processed', 'order_T1')->assertOk();
    expect($order->fresh()->payment_status)->toBe('paid')->and((float) data_get(rzpRow($order)->metadata, 'refunded_amount'))->toBe(200.0);

    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'refunded', ['amount_refunded' => 50000])];
    rzpHook($this, 'refund.processed', 'order_T1')->assertOk();
    rzpHook($this, 'payment.captured', 'order_T1')->assertOk();
    expect($order->fresh()->payment_status)->toBe('refunded')->and(rzpRow($order)->status)->toBe('refunded')->and(rzpRow($order)->refunded_at)->not->toBeNull();
    expect($order->fresh()->admin_notes)->toBeNull();
});

it('checks Razorpay before closing an overdue order', function () {
    [$order] = rzpOrder($this);
    [$unpaid] = rzpOrder($this);
    foreach ([$order, $unpaid] as $o) {
        $this->actingAs($o->customerProfile->user)->get(route('store.payment.pay', $o->order_id))->assertOk();
        $o->update(['payment_due_at' => now()->subMinute()]);
    }
    $this->rzp['order_T1'] = [rzpPayment('order_T1', 'captured')];

    Artisan::call('store:expire-unpaid-orders');
    expect($order->fresh()->payment_status)->toBe('paid')->and($order->fresh()->status)->toBe('pending');
    expect($unpaid->fresh()->status)->toBe('cancelled');

    // Money that arrives after the order was closed is recorded for a refund, and the order stays closed.
    $this->rzp['order_T2'] = [rzpPayment('order_T2', 'captured', ['id' => 'pay_B1'])];
    rzpHook($this, 'payment.captured', 'order_T2')->assertOk();
    expect($unpaid->fresh()->status)->toBe('cancelled')->and($unpaid->fresh()->payment_status)->toBe('paid')->and($unpaid->fresh()->admin_notes)->toContain('refund');
});
