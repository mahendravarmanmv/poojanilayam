<?php

use App\Models\Pooja;
use App\Models\PoojaWishlistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/** Hide existing poojas so each test sees only the ones it makes. */
beforeEach(function () {
    DB::table('poojas')->update(['is_active' => false]);
    $this->currencyId = DB::table('currencies')->value('id') ?? DB::table('currencies')->insertGetId([
        'code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->categoryA = DB::table('pooja_categories')->insertGetId([
        'category_code' => 'TC' . Str::upper(Str::random(6)), 'name' => 'Test Homams', 'slug' => 'test-homams-' . Str::random(5), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->categoryB = DB::table('pooja_categories')->insertGetId([
        'category_code' => 'TC' . Str::upper(Str::random(6)), 'name' => 'Test Daily', 'slug' => 'test-daily-' . Str::random(5), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
});

function testPooja(string $name, int $categoryId, float $amount, float $discount = 0, array $overrides = []): Pooja
{
    $pooja = Pooja::query()->forceCreate(array_merge([
        'pooja_category_id' => $categoryId,
        'pooja_code' => 'TP' . Str::upper(Str::random(8)),
        'name' => $name,
        'slug' => Str::slug($name) . '-' . Str::lower(Str::random(5)),
        'short_description' => "About {$name}",
        'duration_minutes' => 60,
        'status' => 'active',
        'is_active' => true,
        'is_featured' => false,
    ], $overrides));

    DB::table('pooja_pricing')->insert([
        'pooja_id' => $pooja->id, 'currency_id' => test()->currencyId, 'amount' => $amount, 'discount_amount' => $discount,
        'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $pooja;
}

function testReview(Pooja $pooja, int $rating, string $status = 'published'): void
{
    $profileId = DB::table('customer_profiles')->value('id');
    if (! $profileId) {
        $user = User::query()->forceCreate(['name' => 'Reviewer', 'email' => 'rev-' . Str::random(8) . '@example.test', 'password' => bcrypt(Str::random(12)), 'status' => 'active']);
        $profileId = DB::table('customer_profiles')->insertGetId(['user_id' => $user->id, 'customer_number' => 'TC' . Str::upper(Str::random(8)), 'created_at' => now(), 'updated_at' => now()]);
    }
    DB::table('reviews')->insert([
        'review_id' => 'T-' . Str::random(12), 'customer_profile_id' => $profileId, 'reviewable_type' => Pooja::class,
        'reviewable_id' => $pooja->id, 'rating' => $rating, 'status' => $status, 'customer_visible' => $status === 'published',
        'submitted_at' => now(), 'published_at' => $status === 'published' ? now() : null, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

function testCustomer(): User
{
    return User::query()->forceCreate([
        'name' => 'Pooja Fan', 'email' => 'fan-' . Str::random(8) . '@example.test', 'password' => bcrypt(Str::random(12)),
        'status' => 'active', 'email_verified_at' => now(),
    ]);
}

it('keeps the card content in its usual order and shows the discount', function () {
    testPooja('Alpha Homam', $this->categoryA, 1000, 200);

    $this->get(route('pooja.index'))
        ->assertOk()
        ->assertSeeInOrder(['Test Homams', 'Multiple locations', 'Alpha Homam', 'About Alpha Homam', 'No reviews yet', 'Verified', 'Starting from', '₹800', '₹1,000', '20% OFF', 'View'])
        ->assertDontSee('60 Mins')->assertDontSee('As per ritual') // no priest offers it, so no time
        ->assertDontSee('data-pn-listing', false);
});

it('shows stars from published reviews only', function () {
    $pooja = testPooja('Rated Pooja', $this->categoryA, 500);
    testReview($pooja, 5);
    testReview($pooja, 4);
    testReview($pooja, 1, 'pending'); // not moderated yet: ignored

    $this->get(route('pooja.index'))
        ->assertOk()
        ->assertSee('Rated 4.5 out of 5 from 2 reviews')
        ->assertSee('(2 reviews)');
});

it('filters by category, occasion and price on the server', function () {
    testPooja('Alpha Homam', $this->categoryA, 1000);
    testPooja('Beta Health Pooja', $this->categoryB, 300);
    testPooja('Gamma Pooja', $this->categoryB, 5000);
    $slugB = DB::table('pooja_categories')->where('id', $this->categoryB)->value('slug');

    $this->get(route('pooja.index', ['category' => [$slugB]]))
        ->assertSee('Beta Health Pooja')->assertSee('Gamma Pooja')->assertDontSee('Alpha Homam');

    $this->get(route('pooja.index', ['occasion' => ['Health']]))
        ->assertSee('Beta Health Pooja')->assertDontSee('Gamma Pooja')->assertDontSee('Alpha Homam');

    $this->get(route('pooja.index', ['min' => 500, 'max' => 2000]))
        ->assertSee('Alpha Homam')->assertDontSee('Beta Health Pooja')->assertDontSee('Gamma Pooja');
});

it('sorts by price and rating', function () {
    $a = testPooja('Alpha Homam', $this->categoryA, 1000);
    $b = testPooja('Beta Pooja', $this->categoryB, 300);
    $c = testPooja('Gamma Pooja', $this->categoryB, 5000);
    testReview($c, 5);
    testReview($a, 3);

    $this->get(route('pooja.index', ['sort' => 'price_asc']))->assertSeeInOrder(['Beta Pooja', 'Alpha Homam', 'Gamma Pooja']);
    $this->get(route('pooja.index', ['sort' => 'price_desc']))->assertSeeInOrder(['Gamma Pooja', 'Alpha Homam', 'Beta Pooja']);
    $this->get(route('pooja.index', ['sort' => 'rating']))->assertSeeInOrder(['Gamma Pooja', 'Alpha Homam', 'Beta Pooja']);
});

it('pages through results with filters kept', function () {
    foreach (range(1, 14) as $i) {
        testPooja('Paged Pooja ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), $this->categoryA, 100 + $i);
    }

    $this->get(route('pooja.index', ['sort' => 'price_asc']))
        ->assertSee('Showing <strong>14</strong> poojas', false)
        ->assertSee('Paged Pooja 12')->assertDontSee('Paged Pooja 13')
        ->assertSee('sort=price_asc&amp;page=2', false);

    $this->get(route('pooja.index', ['sort' => 'price_asc', 'page' => 2]))
        ->assertSee('Paged Pooja 14')->assertDontSee('Paged Pooja 01');
});

it('saves and removes a pooja with the heart', function () {
    $pooja = testPooja('Alpha Homam', $this->categoryA, 1000);
    $user = testCustomer();

    $this->actingAs($user)->postJson(route('pooja.wishlist.toggle', $pooja->id))
        ->assertOk()->assertJson(['saved' => true, 'count' => 1]);
    expect(PoojaWishlistItem::query()->where('user_id', $user->id)->where('pooja_id', $pooja->id)->exists())->toBeTrue();

    $this->actingAs($user)->get(route('pooja.index'))
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('bi-heart-fill', false);

    $this->actingAs($user)->get(route('pooja.index', ['saved' => 1]))
        ->assertSee('Saved Poojas')->assertSee('Alpha Homam');

    $this->actingAs($user)->postJson(route('pooja.wishlist.toggle', $pooja->id))
        ->assertOk()->assertJson(['saved' => false, 'count' => 0]);
});

it('sends logged-out visitors to log in and saves the pooja when they return', function () {
    $pooja = testPooja('Alpha Homam', $this->categoryA, 1000);

    $this->get(route('pooja.index'))->assertSee(route('pooja.wishlist.save', $pooja->id), false);
    $this->get(route('pooja.wishlist.save', $pooja->id))->assertRedirect(route('login'));
    $this->postJson(route('pooja.wishlist.toggle', $pooja->id))->assertUnauthorized();

    $user = testCustomer();
    $this->actingAs($user)->get(route('pooja.wishlist.save', $pooja->id))
        ->assertRedirect(route('pooja.index') . '#pooja-' . $pooja->id);
    expect(PoojaWishlistItem::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('does not save inactive poojas', function () {
    $pooja = testPooja('Hidden Pooja', $this->categoryA, 1000, 0, ['is_active' => false]);

    $this->actingAs(testCustomer())->postJson(route('pooja.wishlist.toggle', $pooja->id))->assertNotFound();
});

it('gives every category its own page with its own title, prices and search data', function () {
    $alpha = testPooja('Alpha Homam', $this->categoryA, 1000, 200);
    testPooja('Beta Pooja', $this->categoryB, 300);
    DB::table('pooja_categories')->where('id', $this->categoryA)->update(['description' => 'Fire rituals for the home.']);
    $slug = DB::table('pooja_categories')->where('id', $this->categoryA)->value('slug');
    $url = route('pooja.category', $slug);

    $this->get($url)->assertOk()
        ->assertSee('Test Homams – Book Online', false)
        ->assertSee('<link rel="canonical" href="' . $url . '">', false)
        ->assertSee('Fire rituals for the home.')
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('Alpha Homam')->assertSee('₹800')
        ->assertDontSee('Beta Pooja')->assertDontSee('Ganapathi Poojas')
        ->assertDontSee('noindex')->assertDontSee('style="', false);

    $this->get(route('pooja.index', ['search' => 'alpha']))->assertOk()->assertSee('content="noindex, follow"', false);
    $this->get(route('pooja.categories'))->assertOk()->assertSee($url, false)->assertSee('1 pooja')->assertDontSee('style="', false);
    $this->get(route('pooja.category', 'no-such-category'))->assertNotFound();
    expect($alpha->exists)->toBeTrue();
});

it('shows the price of a package that can be booked today, not an expired one', function () {
    $pooja = testPooja('Season Pooja', $this->categoryA, 900);
    DB::table('pooja_pricing')->where('pooja_id', $pooja->id)->update(['effective_until' => now()->subDay()]);
    DB::table('pooja_pricing')->insert(['pooja_id' => $pooja->id, 'currency_id' => $this->currencyId, 'pricing_type' => 'premium', 'amount' => 1250, 'discount_amount' => 0, 'is_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->get(route('pooja.index'))->assertOk()->assertSee('₹1,250')->assertDontSee('₹900');
});
