<?php

use App\Models\ProductPrice;
use App\Services\Store\StorePricing;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

it('lists active products and hides inactive ones', function () {
    $category = $this->storeCategory(['name' => 'Lamps']);
    $visible = $this->storeProduct(250, 5, ['name' => 'Brass Akhand Diya'], $category);
    $hidden = $this->storeProduct(150, 5, ['name' => 'Hidden Kumkum', 'active' => false], $category);
    $inactiveCategory = $this->storeCategory(['active' => false]);
    $orphan = $this->storeProduct(150, 5, ['name' => 'Inactive Category Item'], $inactiveCategory);

    $this->get(route('store.index'))
        ->assertOk()
        ->assertSee($visible->name)
        ->assertDontSee($hidden->name)
        ->assertDontSee($orphan->name);
});

it('filters by search term and price and sorts by price', function () {
    $category = $this->storeCategory();
    $cheap = $this->storeProduct(120, 5, ['name' => 'Camphor Tablets'], $category);
    $mid = $this->storeProduct(480, 5, ['name' => 'Camphor Holder'], $category);
    $this->storeProduct(999, 5, ['name' => 'Silver Kalash'], $category);

    $this->get(route('store.index', ['q' => 'camphor']))
        ->assertOk()->assertSee('Camphor Tablets')->assertSee('Camphor Holder')->assertDontSee('Silver Kalash');

    $this->get(route('store.index', ['min' => 200, 'max' => 600]))
        ->assertOk()->assertSee('Camphor Holder')->assertDontSee('Camphor Tablets')->assertDontSee('Silver Kalash');

    $this->get(route('store.index', ['q' => 'camphor', 'sort' => 'price_desc']))
        ->assertOk()->assertSeeInOrder([$mid->name, $cheap->name]);
});

it('shows a product page and 404s for unknown or inactive products', function () {
    $product = $this->storeProduct(300, 3, ['name' => 'Panchaloha Ganesha']);
    $inactive = $this->storeProduct(300, 3, ['active' => false]);

    $this->get(route('store.product', $product->slug))->assertOk()->assertSee('Panchaloha Ganesha')->assertSee('300');
    $this->get(route('store.product', 'no-such-product'))->assertNotFound();
    $this->get(route('store.product', $inactive->slug))->assertNotFound();
});

it('uses an active sale price inside its dates and ignores expired sales', function () {
    $product = $this->storeProduct(500);
    ProductPrice::query()->forceCreate([
        'product_id' => $product->id, 'currency_id' => $this->inr()->id, 'pricing_type' => 'sale',
        'amount' => 400, 'is_default' => false, 'active' => true,
        'effective_from' => now()->subDay(), 'effective_until' => now()->addDay(),
    ]);
    $pricing = app(StorePricing::class);

    $details = $pricing->priceDetails($product->fresh(['prices.currency']));
    expect($details['amount'])->toBe(400.0)
        ->and($details['compare_at'])->toBe(500.0)
        ->and($details['discount_percent'])->toBe(20);

    ProductPrice::query()->where('product_id', $product->id)->where('pricing_type', 'sale')
        ->update(['effective_until' => now()->subHour()]);
    expect($pricing->priceDetails($product->fresh(['prices.currency']))['amount'])->toBe(500.0);
});

it('checks delivery pincodes', function () {
    $this->storeSettings(['restrict_to_serviceable_pincodes' => false, 'shipping_flat_fee' => 40]);
    $this->pincode('500081', ['cod_available' => false, 'shipping_fee' => 0]);

    $this->postJson(route('store.serviceability'), ['pincode' => '012345'])->assertStatus(422);
    $this->postJson(route('store.serviceability'), ['pincode' => '560001'])
        ->assertOk()->assertJsonPath('serviceable', true)->assertJsonPath('cod_available', true);
    $this->postJson(route('store.serviceability'), ['pincode' => '500081'])
        ->assertOk()->assertJsonPath('serviceable', true)->assertJsonPath('cod_available', false);

    $this->storeSettings(['restrict_to_serviceable_pincodes' => true]);
    $this->postJson(route('store.serviceability'), ['pincode' => '560001'])
        ->assertStatus(422)->assertJsonPath('serviceable', false);
});
