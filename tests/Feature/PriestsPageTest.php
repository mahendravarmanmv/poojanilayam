<?php

use App\Models\PriestWishlistItem;
use App\Models\PujariProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/** A public (active, approved) priest whose name carries $tag so tests can search for it. */
function testPriest(string $tag, array $overrides = [], bool $available = true): PujariProfile
{
    $user = User::query()->forceCreate([
        'name' => "Priest {$tag}",
        'email' => 'priest-' . Str::lower(Str::random(10)) . '@example.test',
        'password' => bcrypt(Str::random(20)),
        'status' => 'active',
    ]);

    $priest = PujariProfile::query()->forceCreate(array_merge([
        'user_id' => $user->id,
        'pujari_number' => 'TP' . Str::upper(Str::random(8)),
        'display_name' => "Sri {$tag} Sharma " . Str::random(4),
        'location' => 'Hyderabad',
        'experience_years' => 12,
        'profile_status' => 'active',
        'verification_status' => 'approved',
        'is_active' => true,
    ], $overrides));

    DB::table('pujari_experiences')->insert([
        'pujari_profile_id' => $priest->id, 'title' => 'Vedic Chanting', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('pujari_availabilities')->insert([
        'pujari_profile_id' => $priest->id, 'availability_type' => 'recurring', 'day_of_week' => 1,
        'start_time' => '06:00:00', 'end_time' => '20:00:00', 'status' => $available ? 'available' : 'unavailable',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return $priest;
}

beforeEach(function () {
    SystemSetting::query()->where('group', 'priests_page')->delete();
});

it('renders the page heading and filters without a banner', function () {
    $this->get(route('priest.index'))
        ->assertOk()
        ->assertDontSee('pr-hero', false)
        ->assertSee('class="pr-top', false)
        ->assertSee('<h1 class="pr-page-title font-serif mb-0">Book a trusted priest</h1>', false)
        ->assertSee('class="pr-filter', false)
        ->assertSee('Book a priest with confidence')
        ->assertSee('href="' . route('support.contact') . '"', false);
});

it('uses the texts and banner image saved in the admin panel', function () {
    $save = function (string $key, string $value) {
        SystemSetting::query()->updateOrCreate(['key' => "priests_page.{$key}"], [
            'group' => 'priests_page', 'value' => $value, 'value_type' => 'string', 'is_public' => true, 'is_active' => true,
        ]);
    };
    $save('list_title', 'Admin Priest Title');
    $save('step_2_title', 'Admin Step Two');
    $save('cta_button_text', 'Admin Call Us');
    $save('list_eyebrow', '   '); // blank text falls back to the default

    $this->get(route('priest.index'))
        ->assertOk()
        ->assertSee('Admin Priest Title')
        ->assertDontSee('Book a trusted priest')
        ->assertSee('Admin Step Two')
        ->assertSee('Admin Call Us')
        ->assertSee('Our Pandits');
});

it('lists public priests from the database with real ratings only', function () {
    $tag = 'Zq' . Str::lower(Str::random(6));
    $priest = testPriest($tag);
    testPriest($tag, ['verification_status' => 'pending', 'display_name' => "Hidden {$tag}"]);

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee($priest->display_name)
        ->assertDontSee("Hidden {$tag}")
        ->assertSee('Showing <strong>1</strong> priest', false)
        ->assertSee('Vedic Chanting')
        ->assertSee('Hyderabad')
        ->assertSee('12+ Years')
        ->assertSee('Available')
        ->assertSee('pr-new', false)
        ->assertSee('No reviews yet')
        ->assertDontSee('4.9')
        ->assertSee('data-pr-share="' . route('priest.show', ['slug' => $priest->display_name]) . '"', false)
        ->assertSee('href="' . route('priest.book', ['slug' => $priest->display_name]) . '"', false);
});

it('pages through more than eight priests with working page links', function () {
    $tag = 'Zp' . Str::lower(Str::random(6));
    foreach (range(1, 10) as $i) {
        testPriest($tag);
    }

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee('Showing <strong>10</strong> priests', false)
        ->assertSee('class="pagination', false)
        ->assertSee('page=2', false)
        ->assertDontSee('data-pn-listing', false);

    $this->get(route('priest.index', ['search' => $tag, 'page' => 2]))
        ->assertOk()
        ->assertSee('Showing <strong>10</strong> priests', false);
});

it('filters by language and shows the empty state', function () {
    $tag = 'Zx' . Str::lower(Str::random(6));
    testPriest($tag, [], false);

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee('Currently Unavailable')
        ->assertSee('Reset');

    $this->get(route('priest.index', ['search' => $tag, 'language' => 'No Such Language']))
        ->assertOk()
        ->assertSee('No priests found')
        ->assertSee('Show all priests');
});

it('shows real review ratings as stars', function () {
    $tag = 'Zr' . Str::lower(Str::random(6));
    $priest = testPriest($tag);
    $customer = User::query()->forceCreate([
        'name' => 'Reviewer', 'email' => 'rev-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active',
    ]);
    $customerProfileId = DB::table('customer_profiles')->insertGetId([
        'user_id' => $customer->id, 'customer_number' => 'TC' . Str::upper(Str::random(8)),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ([5, 4] as $stars) {
        DB::table('reviews')->insert([
            'review_id' => 'TR' . Str::upper(Str::random(10)), 'customer_profile_id' => $customerProfileId,
            'reviewable_type' => (new PujariProfile)->getMorphClass(), 'reviewable_id' => $priest->id, 'rating' => $stars,
            'customer_visible' => 1, 'submitted_at' => now(), 'published_at' => now(), 'status' => 'published',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee('Rated 4.5 out of 5 from 2 reviews')
        ->assertSee('<strong class="pr-rating-value">4.5</strong>', false)
        ->assertSee('bi-star-half', false)
        ->assertDontSee('No reviews yet');
});

it('saves and removes a priest from the wishlist', function () {
    $tag = 'Zw' . Str::lower(Str::random(6));
    $priest = testPriest($tag);
    $customer = User::query()->forceCreate([
        'name' => 'Wishlist Customer', 'email' => 'wish-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active', 'email_verified_at' => now(),
    ]);

    // Guests get a heart that leads through login, and cannot toggle.
    $this->get(route('priest.index', ['search' => $tag]))
        ->assertSee('href="' . route('priest.wishlist.save', $priest->id) . '"', false);
    $this->postJson(route('priest.wishlist.toggle', $priest->id))->assertUnauthorized();
    $this->get(route('priest.wishlist.save', $priest->id))->assertRedirect();

    $this->actingAs($customer)->postJson(route('priest.wishlist.toggle', $priest->id))
        ->assertOk()->assertJson(['saved' => true, 'count' => 1]);
    expect(PriestWishlistItem::query()->where('user_id', $customer->id)->where('pujari_profile_id', $priest->id)->exists())->toBeTrue();

    $this->actingAs($customer)->get(route('priest.index', ['search' => $tag]))
        ->assertSee('data-pr-wish="' . route('priest.wishlist.toggle', $priest->id) . '"', false)
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('bi-heart-fill', false);

    $this->actingAs($customer)->get(route('priest.index', ['saved' => 1]))
        ->assertSee($priest->display_name)
        ->assertSee('Showing <strong>1</strong> priest', false);

    $this->actingAs($customer)->postJson(route('priest.wishlist.toggle', $priest->id))
        ->assertOk()->assertJson(['saved' => false, 'count' => 0]);

    $this->actingAs($customer)->get(route('priest.index', ['saved' => 1]))
        ->assertSee('No saved priests yet');
});

it('saves the chosen priest after logging in and returns to its card', function () {
    $priest = testPriest('Zl' . Str::lower(Str::random(6)));
    $customer = User::query()->forceCreate([
        'name' => 'Login Customer', 'email' => 'login-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active', 'email_verified_at' => now(),
    ]);

    $this->actingAs($customer)->get(route('priest.wishlist.save', $priest->id))
        ->assertRedirect(route('priest.index') . '#priest-' . $priest->id)
        ->assertSessionHas('success');
    expect(PriestWishlistItem::query()->where('user_id', $customer->id)->count())->toBe(1);
});

it('refuses to save a priest who is not public', function () {
    $priest = testPriest('Zh' . Str::lower(Str::random(6)), ['verification_status' => 'pending']);
    $customer = User::query()->forceCreate([
        'name' => 'Hidden Check', 'email' => 'hid-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active',
    ]);

    $this->actingAs($customer)->postJson(route('priest.wishlist.toggle', $priest->id))->assertNotFound();
});