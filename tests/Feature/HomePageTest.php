<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

it('renders the home page with its sections and working links', function () {
    $product = $this->storeProduct(250, 5, ['name' => 'Home Page Test Diya']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Popular Poojas')
        ->assertSee('Our Trusted Priests')
        ->assertSee('Explore Astrology')
        ->assertSee('Pooja Samagri')
        ->assertSee('Frequently Asked Questions')
        ->assertSee($product->name)
        ->assertSee('id="homeFaq"', false)
        ->assertSee('href="' . route('pooja.index') . '"', false)
        ->assertSee('href="' . route('priest.index') . '"', false)
        ->assertDontSee('href="' . route('temple.index') . '"', false) // Temples is not offered (owner, 2026-12-16)
        ->assertSee('href="' . route('astrology.index') . '"', false)
        ->assertSee('href="' . route('store.index') . '"', false)
        ->assertSee('href="' . route('donation.index') . '"', false)
        // TEMP-HIDDEN: astrology-unfinished : was ->assertSee('href="' . route('astrology.kundli') . '"', false);
        ->assertDontSee('/astrology/kundli', false);
});
