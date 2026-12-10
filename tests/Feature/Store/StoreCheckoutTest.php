<?php

use App\Models\Cart;
use App\Models\CartCheckoutSnapshot;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    $this->storeSettings([
        'shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true,
        'online_payment_enabled' => true, 'restrict_to_serviceable_pincodes' => false,
        'max_quantity_per_item' => 10, 'payment_window_minutes' => 30,
    ]);
});

/** Open checkout (which issues the one-time checkout token) and return the token. */
function checkoutToken($test, int $addressId): string
{
    $test->get(route('store.checkout', ['address' => $addressId]))->assertOk();

    return session('store_checkout.checkout_token');
}

function placeOrder($test, int $addressId, string $method, ?string $token = null)
{
    $token ??= checkoutToken($test, $addressId);

    return $test->post(route('store.checkout.store'), [
        'checkout_token' => $token,
        'delivery_address' => $addressId,
        'payment_method' => $method,
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ]);
}

it('requires sign in for the cart', function () {
    $product = $this->storeProduct();
    $this->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertUnauthorized();
    $this->get(route('store.cart'))->assertRedirect();
});

it('adds to cart but never more than is in stock or the per-item limit', function () {
    $user = $this->customer();
    $product = $this->storeProduct(100, 3);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertStatus(422);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 11])->assertStatus(422);

    $cart = Cart::query()->where('user_id', $user->id)->where('status', 'active')->first();
    expect((int) $cart->items()->sum('quantity'))->toBe(2);
});

it('places a COD order with tax and delivery charge, deducts stock once and ignores a double submit', function () {
    $this->storeSettings(['shipping_flat_fee' => 50, 'free_shipping_threshold' => 1000]);
    $this->productTax(18);
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(100, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    $token = checkoutToken($this, $address->id);

    $first = placeOrder($this, $address->id, 'cod', $token);
    $order = Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole();
    $first->assertRedirect(route('store.order.confirmation', $order->order_id));

    expect((float) $order->subtotal)->toBe(200.0)
        ->and((float) $order->tax_amount)->toBe(36.0)
        ->and((float) $order->shipping_amount)->toBe(50.0)
        ->and((float) $order->total_amount)->toBe(286.0)
        ->and($order->payment_method)->toBe('cod')
        ->and($order->payment_status)->toBe('pending')
        ->and($order->status)->toBe('pending');

    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(3)->and($inventory->quantity_available)->toBe(3);
    expect(InventoryTransaction::query()->where('reference_id', $order->id)->where('transaction_type', 'sale')->sum('quantity_change'))->toEqual(-2);
    expect(Payment::query()->where('payable_id', $order->id)->where('gateway_name', 'cod')->count())->toBe(1);
    expect(Cart::query()->where('user_id', $user->id)->where('status', 'active')->exists())->toBeFalse();

    // Same token again (double click, back button): no second order, no second deduction.
    placeOrder($this, $address->id, 'cod', $token)->assertRedirect(route('store.order.confirmation', $order->order_id));
    expect(Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->count())->toBe(1);
    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(3);

    $this->get(route('store.order.confirmation', $order->order_id))->assertOk()->assertSee($order->order_id);
});

it('gives free delivery above the threshold', function () {
    $this->storeSettings(['shipping_flat_fee' => 50, 'free_shipping_threshold' => 300]);
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(150, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    placeOrder($this, $address->id, 'cod');

    expect((float) Order::query()->latest('id')->first()->shipping_amount)->toBe(0.0);
});

it('stops the order when the price changes after review', function () {
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(100, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    $token = checkoutToken($this, $address->id);
    ProductPrice::query()->where('product_id', $product->id)->update(['amount' => 120]);

    placeOrder($this, $address->id, 'cod', $token)->assertSessionHasErrors('cart');
    expect(Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->exists())->toBeFalse();
    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(5);
});

it('refuses COD where the pincode does not allow it, and unlisted pincodes when restricted', function () {
    $this->pincode('500081', ['cod_available' => false]);
    $user = $this->customer();
    $address = $this->addressFor($user, '500081');
    $product = $this->storeProduct(100, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    placeOrder($this, $address->id, 'cod')->assertSessionHasErrors('payment_method');

    $this->storeSettings(['restrict_to_serviceable_pincodes' => true]);
    $other = $this->addressFor($user, '560001');
    placeOrder($this, $other->id, 'cod')->assertSessionHasErrors('delivery_address');

    expect($this->inventoryOf($product)->quantity_on_hand)->toBe(5);
});

it('does not oversell the last unit', function () {
    $product = $this->storeProduct(100, 1);
    $first = $this->customer();
    $second = $this->customer();
    $firstAddress = $this->addressFor($first);
    $secondAddress = $this->addressFor($second);

    $this->actingAs($first)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    $this->actingAs($second)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    $secondToken = checkoutToken($this, $secondAddress->id);

    $this->actingAs($first);
    placeOrder($this, $firstAddress->id, 'cod')->assertSessionHasNoErrors();

    $this->actingAs($second)->post(route('store.checkout.store'), [
        'checkout_token' => $secondToken, 'delivery_address' => $secondAddress->id, 'payment_method' => 'cod', 'expected_total' => 100,
    ])->assertSessionHasErrors();

    $inventory = $this->inventoryOf($product);
    expect($inventory->quantity_on_hand)->toBe(0)->and($inventory->quantity_available)->toBe(0);
    expect(Order::query()->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->count())->toBe(1);
});

it('does not let one customer see another customer\'s order', function () {
    $owner = $this->customer();
    $address = $this->addressFor($owner);
    $product = $this->storeProduct(100, 5);
    $this->actingAs($owner)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    placeOrder($this, $address->id, 'cod');
    $order = Order::query()->latest('id')->first();

    $this->actingAs($this->customer())->get(route('store.order.confirmation', $order->order_id))->assertNotFound();
});

it('shows the order in the customer area and on public tracking', function () {
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(100, 5);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    placeOrder($this, $address->id, 'cod');
    $order = Order::query()->latest('id')->first();

    $this->get(route('orders.show', ['order' => $order->order_id]))->assertOk()->assertSee('Cash on Delivery');

    auth()->logout();
    $this->get(route('store.track-order'))->assertOk()->assertSee('Find Order');
    $this->get(route('store.track-order', ['order_number' => $order->order_id, 'email' => $user->email]))->assertOk()->assertSee($order->order_id);
    $this->get(route('store.track-order', ['order_number' => $order->order_id, 'email' => 'someone@example.test']))->assertRedirect();
});

it('links wishlist items in the dashboard to the real product page', function () {
    $user = $this->customer();
    $product = $this->storeProduct(100, 5, ['name' => 'Sandalwood Mala']);
    $this->actingAs($user)->postJson(route('store.wishlist.add'), ['product_id' => $product->id])->assertSuccessful();

    $this->get(route('dashboard.wishlist'))->assertOk()->assertSee(route('store.product', $product->slug), false);
});
