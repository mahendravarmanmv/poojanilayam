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
        ->assertSee('data-pr-share="' . route('priest.show', ['slug' => $priest->slug]) . '"', false)
        ->assertSee('href="' . route('priest.book', ['slug' => $priest->slug]) . '"', false);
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
it('gives every priest a clean, unique slug that stays the same after a rename', function () {
    $tag = 'zs' . Str::lower(Str::random(6));
    $first = testPriest($tag, ['display_name' => "Sri {$tag} Shastry"]);
    $second = testPriest($tag, ['display_name' => "Sri {$tag} Shastry"]);
    $reserved = testPriest($tag, ['display_name' => 'Wishlist']);

    expect($first->slug)->toBe("sri-{$tag}-shastry")
        ->and($second->slug)->toBe("sri-{$tag}-shastry-2")
        ->and($reserved->slug)->not->toBe('wishlist');

    $first->update(['display_name' => "Sri {$tag} Renamed"]);
    expect($first->fresh()->slug)->toBe("sri-{$tag}-shastry");
});

it('serves priest pages on the slug address and links to it', function () {
    $priest = testPriest('Zu' . Str::lower(Str::random(6)), ['display_name' => 'Sri Zu Test Shastry ' . Str::random(4)]);

    expect(route('priest.show', ['slug' => $priest->slug]))->not->toContain('%20');

    $this->get(route('priest.show', ['slug' => $priest->slug]))->assertOk()->assertSee($priest->display_name);
    $this->get(route('priest.book', ['slug' => $priest->slug]))->assertOk();
    $this->get(route('priest.poojas', ['slug' => $priest->slug]))->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
    $this->get(route('priest.show', ['slug' => 'no-such-priest-' . Str::random(6)]))->assertNotFound();
});

it('permanently redirects old name, number and letter-case addresses to the slug address', function () {
    $priest = testPriest('Zr' . Str::lower(Str::random(6)));
    $canonical = route('priest.show', ['slug' => $priest->slug]);

    $this->get('/priests/' . rawurlencode($priest->display_name))->assertStatus(301)->assertRedirect($canonical);
    $this->get('/priests/' . $priest->pujari_number)->assertStatus(301)->assertRedirect($canonical);
    $this->get('/priests/' . strtoupper($priest->slug))->assertStatus(301)->assertRedirect($canonical);
    $this->get('/priests/' . rawurlencode($priest->display_name) . '/book?ref=share')
        ->assertStatus(301)->assertRedirect(route('priest.book', ['slug' => $priest->slug]) . '?ref=share');
});

it('gives each priest profile its own title, description, canonical, social tags and structured data', function () {
    $tag = 'Zm' . Str::lower(Str::random(6));
    $priest = testPriest($tag, ['display_name' => "Sri {$tag} Acharya", 'bio' => 'Performs Vedic rituals & homams with devotion.']);
    $other = testPriest($tag);
    $url = route('priest.show', ['slug' => $priest->slug]);

    $html = $this->get($url)->assertOk()->getContent();

    // Search engines get one address for both pages of a priest: the personal page.
    $profileUrl = $url;
    $url = route('priest.page', ['handle' => Str::lower($tag) . 'acharya']);

    expect($html)
        ->toContain('content="Book Sri ' . $tag . ' Acharya, a verified Vedic priest on Pooja Go.')
        ->toContain('"description":"Performs Vedic rituals & homams with devotion."')
        ->toContain('<link rel="canonical" href="' . $url . '">')
        ->toContain('<meta property="og:type" content="profile">')
        ->toContain('<meta property="og:url" content="' . $url . '">')
        ->toContain('"@type":"ProfilePage"')
        ->not->toContain('BreadcrumbList')
        ->not->toContain('breadcrumb')
        ->not->toContain('Priest Details | Pooja Go');

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $json);
    $data = json_decode($json[1], true);
    expect($data['@graph'][0]['mainEntity']['name'])->toBe("Sri {$tag} Acharya")
        ->and($data['@graph'][0]['mainEntity']['url'])->toBe($url);

    $otherHtml = $this->get(route('priest.show', ['slug' => $other->slug]))->getContent();
    preg_match('#<title>(.+?)</title>#s', $html, $a);
    expect(trim($a[1]))->toBe("Sri {$tag} Acharya – Vedic Chanting Priest in Hyderabad | Pooja Go");
    preg_match('#<title>(.+?)</title>#s', $otherHtml, $b);
    expect(trim($a[1]))->not->toBe(trim($b[1]));

    $this->get(route('priest.book', ['slug' => $priest->slug]))
        ->assertSee("Book Sri {$tag} Acharya Online", false)
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('<link rel="canonical" href="' . $profileUrl . '">', false);
});

it('finds the priest when a review is posted to the slug address', function () {
    $priest = testPriest('Zv' . Str::lower(Str::random(6)));
    $customer = User::query()->forceCreate([
        'name' => 'Review Customer', 'email' => 'rev-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active', 'email_verified_at' => now(),
    ]);

    // Before the slug column this route looked up a missing column and failed with a server error.
    $this->actingAs($customer)
        ->post(route('priest.reviews.store', ['slug' => $priest->slug]), ['booking_id' => 1, 'rating' => 5])
        ->assertRedirect();
});

it('never breaks priest links when a priest has no slug yet', function () {
    $tag = 'Zn' . Str::lower(Str::random(6));
    $priest = testPriest($tag);
    DB::table('pujari_profiles')->where('id', $priest->id)->update(['slug' => null]);

    $this->get(route('priest.index', ['search' => $tag]))->assertOk()
        ->assertSee('href="' . route('priest.book', ['slug' => $priest->pujari_number]) . '"', false);
    $this->get(route('home'))->assertOk();
    $this->get(route('priest.show', ['slug' => $priest->pujari_number]))->assertOk()->assertSee($priest->display_name);
    $this->get(route('priest.book', ['slug' => $priest->pujari_number]))->assertOk();
});

it('hides the location filter and ignores a location in the address', function () {
    $tag = 'Locx' . Str::random(5);
    $priest = testPriest($tag, ['location' => 'Hyderabad']);

    $this->get(route('priest.index', ['search' => $tag, 'location' => 'Somewhere Else']))
        ->assertOk()
        ->assertDontSee('id="location"', false)
        ->assertDontSee('All locations')
        ->assertSee($priest->display_name)
        ->assertSee('id="specialization"', false)
        ->assertSee('id="language"', false);
});

function priestReviewer(): User
{
    $user = User::query()->forceCreate([
        'name' => 'Review Devotee', 'email' => 'rev-' . Str::lower(Str::random(8)) . '@example.test',
        'password' => bcrypt('Secret#12345'), 'status' => 'active',
    ]);
    $user->forceFill(['email_verified_at' => now()])->save();
    \App\Models\CustomerProfile::create(['user_id' => $user->id, 'customer_number' => 'CUST-RV-' . $user->id, 'profile_status' => 'complete', 'is_booking_eligible' => true]);

    return $user;
}

it('brings a visitor who logs in to review back to the reviews of that priest', function () {
    $priest = testPriest('Zr' . Str::lower(Str::random(6)));
    $write = route('priest.reviews.write', ['slug' => $priest->slug]);

    $this->get(route('priest.show', ['slug' => $priest->slug]))->assertOk()->assertSee('href="' . $write . '"', false);
    $this->get($write)->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe($write);

    $this->actingAs(priestReviewer())->get($write)
        ->assertRedirect(route('priest.show', ['slug' => $priest->slug]) . '#reviews');
});

it('takes a priest review, marks a real booking as verified and shows a missing rating at the form', function () {
    $priest = testPriest('Zs' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    $url = route('priest.reviews.store', ['slug' => $priest->slug]);
    $serviceId = DB::table('pujari_services')->insertGetId(['pujari_profile_id' => $priest->id, 'service_name' => 'Homam', 'price' => 1100, 'duration_minutes' => 60, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    // Booked while signed in, with another email typed on the form.
    \App\Models\PriestBooking::query()->forceCreate([
        'booking_number' => 'PRB-T-' . Str::upper(Str::random(8)), 'pujari_profile_id' => $priest->id, 'pujari_service_id' => $serviceId,
        'pujari_availability_id' => DB::table('pujari_availabilities')->where('pujari_profile_id', $priest->id)->value('id'),
        'booking_date' => now()->addDays(3)->toDateString(), 'start_time' => '07:00:00', 'end_time' => '08:00:00', 'duration_minutes' => 60,
        'first_name' => 'Review', 'last_name' => 'Devotee', 'email' => 'other@example.test', 'mobile' => '9876543210',
        'address' => '1 Test Street', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500001',
        'service_name' => 'Homam', 'service_amount' => 1100, 'tax_details' => [], 'tax_amount' => 0, 'total_amount' => 1100,
        'booking_status' => 'confirmed', 'payment_status' => 'paid', 'user_id' => $user->id,
    ]);

    $this->actingAs($user)->post($url, ['review_text' => 'No stars'])
        ->assertRedirect(route('priest.show', ['slug' => $priest->slug]) . '#reviews')
        ->assertSessionHasErrors(['rating' => 'Please choose a rating from 1 to 5 stars.']);

    $this->post($url, ['rating' => 4, 'title' => 'Good', 'review_text' => '<b>Very</b> helpful'])->assertSessionHas('review_success');
    $review = \App\Models\Review::query()->where('reviewable_type', PujariProfile::class)->where('reviewable_id', $priest->id)->sole();
    expect($review->status)->toBe('pending')->and($review->is_verified)->toBeTrue()->and($review->review_text)->toBe('Very helpful');
    $this->get(route('priest.show', ['slug' => $priest->slug]))->assertDontSee('Very helpful');
});

it('shows the lotus design with initials for a priest without a photo', function () {
    $tag = 'Zq' . Str::lower(Str::random(6));
    $priest = testPriest($tag, ['display_name' => "Sri {$tag} Kumar"]);

    $html = $this->get(route('priest.index', ['search' => $tag]))->assertOk()->getContent();
    expect($html)->toContain('pp-empty-lotus')
        ->toContain('<span class="pp-empty-name font-serif">ZK</span>')
        ->and(substr_count($html, 'id="ppLotus"'))->toBe(1);

    $this->get(route('priest.book', $priest->slug))->assertOk()->assertSee('bk-thumb-empty font-serif">ZK</span>', false);

    // With a photo, the photo is shown instead.
    DB::table('user_profiles')->updateOrInsert(['user_id' => $priest->user_id], ['first_name' => $tag, 'profile_photo' => 'images/home/priests/priest-1.webp']);
    $this->get(route('priest.index', ['search' => $tag]))->assertOk()
        ->assertSee('images/home/priests/priest-1.webp', false)
        ->assertDontSee('pp-empty-lotus', false);
});

it('shows the design in the saved priests list too', function () {
    $user = accountUser();
    $priest = testPriest('Zq' . Str::lower(Str::random(6)));
    PriestWishlistItem::query()->create(['user_id' => $user->id, 'pujari_profile_id' => $priest->id]);

    $this->actingAs($user)->get(route('dashboard.wishlist'))->assertOk()
        ->assertSee('pp-empty-lotus', false)->assertSee('id="ppLotus"', false);
});
