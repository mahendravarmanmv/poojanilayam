<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

it('shows the cart with everything resources/js/store.js updates, and no inline styles', function () {
    $user = $this->customer();
    $product = $this->storeProduct(100, 5);
    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();

    $html = $this->get(route('store.cart'))->assertOk()
        ->assertSee($product->name)->assertSee('2 items')
        ->assertSee('href="' . route('store.checkout') . '"', false)
        ->getContent();

    foreach (['data-cart-page', 'data-cart-item=', 'data-cart-qty', 'data-cart-remove', 'data-line-subtotal', 'data-line-problem', 'data-problem-note',
        'data-cart-item-count', 'data-cart-bar', 'data-summary="subtotal"', 'data-summary="shipping"'] as $hook) {
        expect($html)->toContain($hook);
    }
    // The summary and the phone bar both show the total and lead to checkout.
    expect(substr_count($html, 'data-summary="total"'))->toBe(2)
        ->and(substr_count($html, 'data-checkout-button'))->toBe(2)
        ->and(Illuminate\Support\Str::between($html, 'data-cart-page', '</main>'))->not->toContain('style="');
});

it('shows the way back to the store when the cart is empty', function () {
    $this->actingAs($this->customer())->get(route('store.cart'))->assertOk()
        ->assertSee('Your cart is empty')->assertSee('href="' . route('store.index') . '"', false)
        ->assertDontSee('data-checkout-button', false);
});
