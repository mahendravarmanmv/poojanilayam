<?php

use App\Models\Cart;
use App\Models\CartCheckoutSnapshot;
use App\Models\Order;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    $this->storeSettings([
        'shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true,
        'online_payment_enabled' => true, 'restrict_to_serviceable_pincodes' => false,
        'max_quantity_per_item' => 5, 'payment_window_minutes' => 30,
    ]);
});

function buyNowCartOf($user): ?Cart
{
    return Cart::query()->where('user_id', $user->id)->where('status', Cart::STATUS_BUY_NOW)->latest('id')->first();
}

/** Submit the checkout page that was opened last. */
function submitBuyNow($test, int $addressId, ?string $token = null, ?float $expected = null)
{
    $token ??= session('store_checkout.checkout_token');

    return $test->post(route('store.checkout.store'), [
        'checkout_token' => $token,
        'delivery_address' => $addressId,
        'payment_method' => 'cod',
        'expected_total' => $expected ?? (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount'),
    ]);
}

it('shows Add to cart and Buy Now on product cards, and neither when sold out', function () {
    $category = $this->storeCategory();
    $product = $this->storeProduct(100, 5, [], $category);
    $soldOut = $this->storeProduct(100, 0, [], $category);

    $this->get(route('store.category', $category->slug))->assertOk()
        ->assertSee('data-buy-now="' . route('store.buy-now', $product->slug) . '"', false)
        ->assertSee('data-product-id="' . $product->id . '"', false)
        ->assertDontSee(route('store.buy-now', $soldOut->slug));
});

it('orders only the Buy Now product and leaves the cart as it was', function () {
    $user = $this->customer();
    $address = $this->addressFor($user);
    $inCart = $this->storeProduct(70, 10);
    $wanted = $this->storeProduct(100, 10);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $inCart->id, 'quantity' => 3])->assertOk();
    $this->postJson(route('store.cart.add'), ['product_id' => $wanted->id, 'quantity' => 1])->assertOk();

    $this->get(route('store.buy-now', $wanted->slug) . '?quantity=2')
        ->assertRedirect(route('store.checkout', ['buy' => buyNowCartOf($user)->id]));
    $this->get(route('store.checkout', ['buy' => buyNowCartOf($user)->id]))->assertOk()
        ->assertSee($wanted->name)->assertDontSee($inCart->name)->assertSee('₹200.00')
        // Changing or adding an address must stay in Buy Now.
        ->assertSee('address=' . $address->id . '&amp;buy=' . buyNowCartOf($user)->id, false)
        ->assertSee(route('store.checkout.address.store', ['buy' => buyNowCartOf($user)->id]), false);

    $token = session('store_checkout.checkout_token');
    submitBuyNow($this, $address->id)->assertRedirect();
    submitBuyNow($this, $address->id, $token, 200)->assertRedirect(); // double click

    $orders = Order::query()->where('customer_profile_id', $user->customerProfile->id)->with('items')->get();
    expect($orders)->toHaveCount(1)
        ->and($orders[0]->items->map(fn ($i) => [$i->product_id, (int) $i->quantity])->all())->toBe([[$wanted->id, 2]])
        ->and((float) $orders[0]->total_amount)->toBe(200.0);

    $cart = Cart::query()->where('user_id', $user->id)->where('status', 'active')->sole();
    expect($cart->items()->orderBy('product_id')->pluck('quantity', 'product_id')->all())->toBe([$inCart->id => 3, $wanted->id => 1]);
    $this->get(route('store.cart'))->assertOk()->assertSee($inCart->name);
});

it('sends a guest to sign in and then on to the Buy Now checkout', function () {
    $product = $this->storeProduct();
    $url = route('store.buy-now', $product->slug) . '?quantity=2';

    $this->get($url)->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe($url)
        ->and(Cart::query()->where('status', Cart::STATUS_BUY_NOW)->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->exists())->toBeFalse();
});

it('explains on the product page why something cannot be bought', function (string $quantity, string $message) {
    $user = $this->customer();
    $product = $this->storeProduct(100, 3);

    $this->actingAs($user)->get(route('store.buy-now', $product->slug) . '?quantity=' . $quantity)
        ->assertRedirect(route('store.product', $product->slug))->assertSessionHas('error', fn ($error) => str_contains($error, $message));
    expect(buyNowCartOf($user))->toBeNull();
})->with([
    'more than in stock' => ['4', 'Only 3 unit(s)'],
    'over the limit' => ['6', 'up to 5 units'],
    'zero' => ['0', 'valid quantity'],
    'text' => ['abc', 'valid quantity'],
]);

it('refuses an inactive product, and one that sells out during checkout', function () {
    $user = $this->customer();
    $this->addressFor($user);
    $hidden = $this->storeProduct(100, 3, ['active' => false]);
    $this->actingAs($user)->get(route('store.buy-now', $hidden->slug))->assertRedirect(route('store.index'));

    $product = $this->storeProduct(100, 3);
    $this->get(route('store.buy-now', $product->slug));
    $this->inventoryOf($product)->update(['quantity_on_hand' => 0, 'quantity_available' => 0]);
    $this->get(route('store.checkout', ['buy' => buyNowCartOf($user)->id]))
        ->assertRedirect(route('store.product', $product->slug))
        ->assertSessionHas('error', "'{$product->name}' is out of stock.");
});

it('keeps two Buy Now checkouts in two tabs apart', function () {
    $user = $this->customer();
    $address = $this->addressFor($user);
    [$first, $second] = [$this->storeProduct(100, 5), $this->storeProduct(100, 5)];

    $this->actingAs($user)->get(route('store.buy-now', $first->slug));
    $this->get(route('store.checkout', ['buy' => buyNowCartOf($user)->id]))->assertOk();
    $firstToken = session('store_checkout.checkout_token');
    $this->get(route('store.buy-now', $second->slug));
    $this->get(route('store.checkout', ['buy' => buyNowCartOf($user)->id]))->assertOk();

    submitBuyNow($this, $address->id, $firstToken)->assertRedirect();
    $order = Order::query()->where('customer_profile_id', $user->customerProfile->id)->with('items')->sole();
    expect($order->items->pluck('product_id')->all())->toBe([$first->id]);
});

it('stays in Buy Now when the total changed or a new address is saved', function () {
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(100, 5);
    $this->actingAs($user)->get(route('store.buy-now', $product->slug));
    $id = buyNowCartOf($user)->id;
    $this->get(route('store.checkout', ['buy' => $id]))->assertOk();

    submitBuyNow($this, $address->id, null, 1)->assertRedirect(route('store.checkout', ['address' => $address->id, 'buy' => $id]));

    $saved = $this->postJson(route('store.checkout.address.store', ['buy' => $id]), [
        'address_type' => 'home', 'name' => 'Test', 'phone' => '9876543210', 'address_line_1' => '2 Temple Street',
        'city' => 'Hyderabad', 'state' => 'Telangana', 'postal_code' => '500002',
    ])->assertOk();
    expect($saved->json('redirect'))->toContain('buy=' . $id);
});

it('never opens another customer\'s or a finished Buy Now checkout', function () {
    [$owner, $other] = [$this->customer(), $this->customer()];
    $address = $this->addressFor($owner);
    $product = $this->storeProduct(100, 5);
    $this->actingAs($owner)->get(route('store.buy-now', $product->slug));
    $id = buyNowCartOf($owner)->id;

    $this->actingAs($other)->get(route('store.checkout', ['buy' => $id]))->assertRedirect(route('store.index'));

    $this->actingAs($owner)->get(route('store.checkout', ['buy' => $id]))->assertOk();
    submitBuyNow($this, $address->id)->assertRedirect();
    $this->get(route('store.checkout', ['buy' => $id]))->assertRedirect(route('store.index'));
});
