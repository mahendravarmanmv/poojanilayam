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
        ->assertSee('No reviews yet')
        ->assertDontSee('>New<', false)
        ->assertSee('href="' . route('priest.reviews.write', ['slug' => $priest->slug]) . '"', false)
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

const PRIEST_REVIEW_REFUSED = 'Only customers who have booked this priest can write a review.';

/** A direct booking of this priest; paid and confirmed unless told otherwise. */
function reviewPriestBooking(PujariProfile $priest, array $attributes = []): \App\Models\PriestBooking
{
    $serviceId = DB::table('pujari_services')->insertGetId(['pujari_profile_id' => $priest->id, 'service_name' => 'Homam', 'price' => 1100, 'duration_minutes' => 60, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    return accountPriestBooking(array_merge(['pujari_profile_id' => $priest->id, 'pujari_service_id' => $serviceId], $attributes));
}

/** A pooja booking of this customer with the priest on it; paid and assigned unless told otherwise. */
function reviewPoojaBooking(User $user, PujariProfile $priest, array $attributes = [], string $assignment = 'assigned'): \App\Models\Booking
{
    $currency = DB::table('currencies')->value('id') ?? DB::table('currencies')->insertGetId(['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'created_at' => now(), 'updated_at' => now()]);
    $booking = \App\Models\Booking::query()->forceCreate(array_merge([
        'customer_profile_id' => $user->customerProfile->id, 'currency_id' => $currency,
        'booking_id' => 'PNB-R-' . Str::upper(Str::random(10)), 'reference_id' => 'REF-R-' . Str::upper(Str::random(10)),
        'status' => 'assigned', 'booking_date' => now()->addDays(3)->toDateString(), 'start_time' => '07:00:00', 'end_time' => '08:00:00',
        'total_amount' => 3000, 'payment_confirmed_at' => now(),
    ], $attributes));
    $booking->assignments()->create(['pujari_profile_id' => $priest->id, 'status' => $assignment, 'is_primary' => true, 'assigned_at' => now()]);

    return $booking;
}

function priestReviewCount(PujariProfile $priest): int
{
    return \App\Models\Review::query()->where('reviewable_type', PujariProfile::class)->where('reviewable_id', $priest->id)->count();
}

/** The profile hides the form and the server refuses the review, whatever is posted. */
function expectReviewRefused($test, User $user, PujariProfile $priest): void
{
    $profile = route('priest.show', ['slug' => $priest->slug]);
    $store = route('priest.reviews.store', ['slug' => $priest->slug]);

    $test->actingAs($user)->get($profile)->assertOk()
        ->assertSee('After you book, you can share your experience here.')
        ->assertDontSee('action="' . $store . '"', false);
    $test->post($store, ['rating' => 5, 'review_text' => 'Not allowed'])
        ->assertRedirect($profile . '#reviews')
        ->assertSessionHas('review_error', PRIEST_REVIEW_REFUSED)
        ->assertSessionMissing('review_success');
    expect(priestReviewCount($priest))->toBe(0);
}

/** The profile offers the form and the review is stored, verified and waiting for approval. */
function expectReviewAccepted($test, User $user, PujariProfile $priest): \App\Models\Review
{
    $profile = route('priest.show', ['slug' => $priest->slug]);
    $store = route('priest.reviews.store', ['slug' => $priest->slug]);

    $test->actingAs($user)->get($profile)->assertOk()
        ->assertSee('action="' . $store . '"', false)
        ->assertDontSee('After you book, you can share your experience here.');
    $test->post($store, ['rating' => 5, 'review_text' => 'Wonderful chanting'])
        ->assertRedirect($profile . '#reviews')->assertSessionHas('review_success');

    $review = \App\Models\Review::query()->where('reviewable_type', PujariProfile::class)->where('reviewable_id', $priest->id)->sole();
    expect($review->status)->toBe('pending')->and($review->is_verified)->toBeTrue()
        ->and($review->customer_visible)->toBeFalse()->and($review->published_at)->toBeNull();

    // Nobody sees it before the team approves it, and it cannot be sent twice.
    $test->get($profile)->assertDontSee('Wonderful chanting')->assertSee('you have already reviewed');
    $test->post($store, ['rating' => 1])->assertSessionHas('review_error', 'You have already submitted a review for this priest.');
    expect(priestReviewCount($priest))->toBe(1);

    return $review;
}

it('refuses a priest review without a booking and explains it on the profile', function () {
    $priest = testPriest('Za' . Str::lower(Str::random(6)));
    $firstName = Str::after($priest->display_name, 'Sri ');
    $user = priestReviewer();
    $profile = route('priest.show', ['slug' => $priest->slug]);
    $bookButton = '>Book ' . $firstName . '</a></div>';

    // Signed out: told who can review, with the way to log in.
    $this->get($profile)->assertOk()
        ->assertSee("Customers who booked {$firstName} can log in to write a review and help other devotees.")
        ->assertSee("Booked {$firstName}? Be the first to share your experience.")
        ->assertSee('Performed online, as per your tradition');

    expectReviewRefused($this, $user, $priest);

    // Nothing to book yet, so no button; with a service it leads to the booking page.
    $this->get($profile)->assertSee("Only customers who have booked {$firstName} can write a review.")->assertDontSee($bookButton, false);
    reviewPriestBooking($priest, ['email' => 'someone-else@example.test']);
    $this->get($profile)->assertSee($bookButton, false)
        ->assertSee('href="' . route('priest.book', ['slug' => $priest->slug]) . '" class="btn pd-btn-soft', false);
});

it('refuses a priest review for a priest booking that is unpaid, cancelled or refunded', function (string $booking, string $payment) {
    $priest = testPriest('Zb' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    reviewPriestBooking($priest, ['user_id' => $user->id, 'email' => $user->email, 'booking_status' => $booking, 'payment_status' => $payment]);

    expectReviewRefused($this, $user, $priest);
})->with([
    'not paid yet' => ['pending_payment', 'pending'],
    'payment failed' => ['payment_failed', 'failed'],
    'paid, then cancelled' => ['cancelled', 'paid'],
    'refunded' => ['confirmed', 'refunded'],
]);

it('refuses a priest review for a pooja booking that is unpaid, cancelled or not given to the priest', function (array $attributes, string $assignment) {
    $priest = testPriest('Zc' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    reviewPoojaBooking($user, $priest, $attributes, $assignment);

    expectReviewRefused($this, $user, $priest);
})->with([
    'not paid yet' => [['status' => 'pending_payment', 'payment_confirmed_at' => null], 'requested'],
    'confirmed without a payment' => [['status' => 'assigned', 'payment_confirmed_at' => null], 'assigned'],
    'paid, then cancelled' => [['status' => 'cancelled', 'cancelled_at' => '2026-12-01 10:00:00'], 'assigned'],
    'only asked for this priest' => [['status' => 'confirmed'], 'requested'],
]);

it('refuses a priest review for a booking with another priest or of another customer', function () {
    $priest = testPriest('Zd' . Str::lower(Str::random(6)));
    $other = testPriest('Ze' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    $someone = priestReviewer();

    reviewPriestBooking($other, ['user_id' => $user->id, 'email' => $user->email]);
    reviewPoojaBooking($user, $other);
    reviewPriestBooking($priest, ['user_id' => $someone->id, 'email' => $someone->email]);
    reviewPoojaBooking($someone, $priest);

    expectReviewRefused($this, $user, $priest);
});

it('stops counting a pooja booking once the team gives it to another priest', function () {
    $priest = testPriest('Zf' . Str::lower(Str::random(6)));
    $other = testPriest('Zg' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    reviewPoojaBooking($user, $priest)->assignments()->update(['pujari_profile_id' => $other->id]);

    expectReviewRefused($this, $user, $priest);
    expectReviewAccepted($this, $user, $other);
});

it('takes a priest review for a paid priest booking and keeps it for approval', function (string $status) {
    $priest = testPriest('Zh' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    reviewPriestBooking($priest, ['user_id' => $user->id, 'email' => 'other@example.test', 'booking_status' => $status]);

    expect(expectReviewAccepted($this, $user, $priest)->booking_id)->toBeNull();
})->with(['confirmed', 'payment_review', 'completed']);

it('takes a priest review for a paid or completed pooja booking assigned to the priest', function (array $attributes, bool $paidRow) {
    $priest = testPriest('Zi' . Str::lower(Str::random(6)));
    $user = priestReviewer();
    $booking = reviewPoojaBooking($user, $priest, $attributes);
    if ($paidRow) {
        $booking->payments()->create(['gateway' => 'payu', 'gateway_order_id' => 'RV-' . Str::random(12), 'amount' => 3000, 'currency' => 'INR', 'payment_status' => 'paid', 'paid_at' => now()]);
    }

    expect(expectReviewAccepted($this, $user, $priest)->booking_id)->toBe($booking->id);
})->with([
    'paid and assigned' => [['status' => 'assigned'], false],
    'completed' => [['status' => 'completed', 'payment_confirmed_at' => null], false],
    'paid late and confirmed by the team' => [['status' => 'assigned', 'payment_confirmed_at' => null], true],
]);

it('matches a priest booking by email only when the email is verified', function () {
    $priest = testPriest('Zj' . Str::lower(Str::random(6)));
    $user = accountUser([], false);
    reviewPriestBooking($priest, ['email' => $user->email]);

    expect($user->hasVerifiedEmail())->toBeFalse();
    expectReviewRefused($this, $user, $priest);

    $user->forceFill(['email_verified_at' => now()])->save();
    expectReviewAccepted($this, $user->fresh(), $priest);
});

it('counts a priest booking made while signed in even when the email is not verified', function () {
    $priest = testPriest('Zk' . Str::lower(Str::random(6)));
    $user = accountUser([], false);
    reviewPriestBooking($priest, ['user_id' => $user->id, 'email' => 'other@example.test']);

    expect(app(\App\Services\Priests\PriestReviewEligibility::class)->hasBooked($user, $user->customerProfile, $priest))->toBeTrue();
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
