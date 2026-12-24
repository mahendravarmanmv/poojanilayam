<?php

use App\Models\CartCheckoutSnapshot;
use App\Models\Order;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

/** Admin > Store Settings > Allow Cash on Delivery decides whether customers see it anywhere. */
function codSwitch($test, bool $on): void
{
    $test->storeSettings([
        'shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => $on,
        'online_payment_enabled' => true, 'razorpay_enabled' => true, 'restrict_to_serviceable_pincodes' => false,
        'max_quantity_per_item' => 10, 'payment_window_minutes' => 30,
    ]);
}

dataset('pages that can mention COD', ['terms', 'refund', 'shipping', 'about', 'store.index']);

it('does not mention COD on public pages while it is off', function (string $route) {
    codSwitch($this, false);
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)->not->toMatch('/cash on delivery|paid on delivery|\bCOD\b|id="cod"/i');
})->with('pages that can mention COD');

it('mentions COD on public pages again when it is switched on', function (string $route) {
    codSwitch($this, true);
    expect($this->get(route($route))->assertOk()->getContent())->toMatch('/cash on delivery/i');
})->with('pages that can mention COD');

it('hides COD in the cart, product page and checkout, keeps PayU and Razorpay, and refuses a forged COD order', function () {
    $this->fakePayuKeys();
    config(['services.razorpay' => ['key_id' => 'rzp_test_KEY', 'key_secret' => 'RZPSECRET', 'webhook_secret' => 'HOOKSECRET']]);
    codSwitch($this, false);
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(100, 5);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

    $this->get(route('store.cart'))->assertOk()->assertDontSee('COD available');
    $this->get(route('store.checkout', ['address' => $address->id]))->assertOk()
        ->assertSee('value="payu"', false)->assertSee('value="razorpay"', false)
        ->assertDontSee('value="cod"', false)->assertDontSee('Cash on delivery');

    $token = session('store_checkout.checkout_token');
    $this->from(route('store.checkout'))->post(route('store.checkout.store'), [
        'checkout_token' => $token, 'delivery_address' => $address->id, 'payment_method' => 'cod',
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ])->assertSessionHasErrors('payment_method');
    expect(Order::query()->where('customer_profile_id', $user->customerProfile->id)->count())->toBe(0);

    // Back on checkout after the refusal, an online method is selected instead of nothing.
    $this->get(route('store.checkout', ['address' => $address->id]))->assertOk()
        ->assertSee('value="payu" checked', false);
});

it('greys COD out, with the reason, only where a pincode does not allow it', function () {
    codSwitch($this, true);
    $this->pincode('500081', ['cod_available' => false]);
    $user = $this->customer();
    $address = $this->addressFor($user, '500081');
    $product = $this->storeProduct(100, 5);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

    $this->get(route('store.checkout', ['address' => $address->id]))->assertOk()
        ->assertSee('Cash on delivery')->assertSee('Not available for this address');
});
