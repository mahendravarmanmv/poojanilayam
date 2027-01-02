<?php

use App\Models\Pooja;
use App\Models\PoojaWishlistItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->currencyId = DB::table('currencies')->where('code', 'INR')->value('id') ?? DB::table('currencies')->insertGetId([
        'code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->categoryId = DB::table('pooja_categories')->insertGetId([
        'category_code' => 'PD' . Str::upper(Str::random(6)), 'name' => 'Detail Homams', 'slug' => 'detail-homams-' . Str::random(5), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
});

function detailPooja(string $name, int $categoryId, array $overrides = []): Pooja
{
    $pooja = Pooja::query()->forceCreate(array_merge([
        'pooja_category_id' => $categoryId,
        'pooja_code' => 'PD' . Str::upper(Str::random(8)),
        'name' => $name,
        'slug' => Str::slug($name) . '-' . Str::lower(Str::random(5)),
        'short_description' => "Short about {$name}",
        'description' => "Long about {$name}",
        'duration_minutes' => 90,
        'status' => 'active',
        'is_active' => true,
        'is_featured' => true,
    ], $overrides));

    DB::table('pooja_pricing')->insert([
        ['pooja_id' => $pooja->id, 'currency_id' => test()->currencyId, 'pricing_type' => 'base', 'amount' => 1000, 'discount_amount' => 200, 'includes_samagri' => false, 'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ['pooja_id' => $pooja->id, 'currency_id' => test()->currencyId, 'pricing_type' => 'with-samagri', 'amount' => 1500, 'discount_amount' => 0, 'includes_samagri' => true, 'is_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
    ]);

    return $pooja;
}

function detailCustomer(): User
{
    $user = User::query()->forceCreate([
        'name' => 'Ravi Kumar', 'email' => 'pd-' . Str::random(8) . '@example.test', 'password' => bcrypt(Str::random(12)),
        'status' => 'active', 'email_verified_at' => now(),
    ]);
    DB::table('customer_profiles')->insert(['user_id' => $user->id, 'customer_number' => 'PD' . Str::upper(Str::random(8)), 'created_at' => now(), 'updated_at' => now()]);

    return $user->fresh();
}

function detailReview(Pooja $pooja, User $user, int $rating, string $status = 'published', string $text = 'Lovely pooja'): void
{
    DB::table('reviews')->insert([
        'review_id' => 'PD-' . Str::random(12), 'customer_profile_id' => $user->customerProfile->id, 'reviewable_type' => Pooja::class,
        'reviewable_id' => $pooja->id, 'rating' => $rating, 'review_text' => $text, 'status' => $status, 'customer_visible' => $status === 'published',
        'submitted_at' => now(), 'published_at' => $status === 'published' ? now() : null, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('shows the redesigned page with packages, price, SEO and real facts only', function () {
    $pooja = detailPooja('Grand Homam', $this->categoryId);
    DB::table('pooja_details')->insert(['pooja_id' => $pooja->id, 'benefits' => "Peace at home\nSuccess at work", 'procedure' => "1. Sankalpam\n2. Homam", 'created_at' => now(), 'updated_at' => now()]);
    DB::table('pooja_requirements')->insert(['pooja_id' => $pooja->id, 'name' => 'Ghee', 'requirement_type' => 'material', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->get(route('pooja.show', $pooja->slug))
        ->assertOk()
        ->assertSee('<meta property="og:title" content="Grand Homam – Book Online with Verified Priests | Pooja Go">', false)
        ->assertSee('Short about Grand Homam. From ₹800.', false)
        ->assertSee('rel="canonical" href="' . route('pooja.show', $pooja->slug) . '"', false)
        ->assertSee('"@type":"Product"', false)
        ->assertDontSee('breadcrumb', false)
        ->assertDontSee('BreadcrumbList', false)
        ->assertSeeInOrder(['Popular Pooja', '20% OFF', 'Detail Homams', 'Grand Homam', 'Short about Grand Homam', 'Standard', '₹800', 'With Samagri', '₹1,500', 'You save ₹200'])
        ->assertSee('Included in With Samagri')
        ->assertSee('"@type":"HowTo"', false)
        ->assertSee('Peace at home')
        ->assertSee('Sankalpam')
        ->assertSee('Ghee')
        ->assertDontSee('1 hr 30 mins') // only priests know the time, and none offers it
        ->assertDontSee('Multiple locations')
        ->assertDontSee('As per selected service')
        ->assertDontSee('style="', false);
});

it('counts and lists only published reviews, with short reviewer names', function () {
    $pooja = detailPooja('Rated Homam', $this->categoryId);
    detailReview($pooja, detailCustomer(), 5, 'published', 'Wonderful experience');
    detailReview($pooja, detailCustomer(), 4, 'published', 'Good priest');
    detailReview($pooja, detailCustomer(), 1, 'pending', 'Hidden text');

    $this->get(route('pooja.show', $pooja->slug))
        ->assertOk()
        ->assertSee('4.5')
        ->assertSee('(2 reviews)')
        ->assertSee('Wonderful experience')
        ->assertSee('Ravi K.')
        ->assertDontSee('Ravi Kumar')
        ->assertDontSee('Hidden text')
        ->assertSee('"reviewCount":2', false);
});

it('lets a customer submit a review that waits for approval, once', function () {
    $pooja = detailPooja('Review Homam', $this->categoryId);
    $user = detailCustomer();
    $booking = poojaBookingOf($user, $pooja);

    $this->actingAs($user)
        ->post(route('pooja.reviews.store', $pooja->slug), ['rating' => 5, 'title' => 'Great', 'review_text' => 'Very nice'])
        ->assertRedirect(route('pooja.show', $pooja->slug) . '#reviews')
        ->assertSessionHas('review_success');

    $review = Review::query()->where('reviewable_id', $pooja->id)->where('reviewable_type', Pooja::class)->sole();
    expect($review->status)->toBe('pending')->and($review->customer_visible)->toBeFalse()
        ->and($review->is_verified)->toBeTrue()->and($review->booking_id)->toBe($booking->id);

    $this->actingAs($user)
        ->post(route('pooja.reviews.store', $pooja->slug), ['rating' => 4])
        ->assertSessionHas('review_error');

    $this->actingAs($user)->get(route('pooja.show', $pooja->slug))->assertSee('you have already reviewed this pooja');
});

it('rejects a review without a valid rating', function () {
    $pooja = detailPooja('Strict Homam', $this->categoryId);

    $this->actingAs(detailCustomer())
        ->from(route('pooja.show', $pooja->slug))
        ->post(route('pooja.reviews.store', $pooja->slug), ['rating' => 9])
        ->assertSessionHasErrors('rating');
});

it('shows the wishlist heart as saved and returns to the details page after login save', function () {
    $pooja = detailPooja('Saved Homam', $this->categoryId);
    $user = detailCustomer();

    $this->actingAs($user)
        ->get(route('pooja.wishlist.save', ['pooja' => $pooja->id, 'from' => 'details']))
        ->assertRedirect(route('pooja.show', $pooja->slug));

    expect(PoojaWishlistItem::query()->where('user_id', $user->id)->where('pooja_id', $pooja->id)->exists())->toBeTrue();

    $this->actingAs($user)->get(route('pooja.show', $pooja->slug))->assertSee('aria-pressed="true"', false);
});

it('answers the availability check with free slots and validates the date', function () {
    $pooja = detailPooja('Slot Homam', $this->categoryId);
    $date = \App\Services\Booking\BookingAvailabilityService::today()->addDays(3)->toDateString();
    $scheduleId = DB::table('temple_pooja_schedules')->insertGetId([
        'pooja_id' => $pooja->id, 'schedule_type' => 'specific', 'schedule_date' => $date, 'start_time' => '06:00', 'end_time' => '08:00',
        'capacity' => 2, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('booking_slots')->insert([
        ['temple_pooja_schedule_id' => $scheduleId, 'slot_date' => $date, 'start_time' => '06:00', 'end_time' => '07:00', 'capacity' => 2, 'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()],
        ['temple_pooja_schedule_id' => $scheduleId, 'slot_date' => $date, 'start_time' => '07:00', 'end_time' => '08:00', 'capacity' => 2, 'booked_count' => 2, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->getJson(route('pooja.availability', ['slug' => $pooja->slug, 'date' => $date]))
        ->assertOk()
        ->assertJsonCount(1, 'slots')
        ->assertJsonPath('slots.0.time', '06:00 AM');

    $this->getJson(route('pooja.availability', ['slug' => $pooja->slug, 'date' => \App\Services\Booking\BookingAvailabilityService::today()->toDateString()]))
        ->assertOk()
        ->assertJsonCount(0, 'slots')
        ->assertJsonPath('next_date', $date);

    $this->getJson(route('pooja.availability', ['slug' => $pooja->slug, 'date' => 'yesterday']))->assertStatus(422);

    $this->get(route('pooja.show', $pooja->slug))->assertSee('Bookings open');
});

it('returns 404 for inactive poojas', function () {
    $pooja = detailPooja('Hidden Homam', $this->categoryId, ['is_active' => false]);

    $this->get(route('pooja.show', $pooja->slug))->assertNotFound();
});

it('sends an old address to the renamed pooja with a 301', function () {
    $pooja = detailPooja('Moved Homam', $this->categoryId, ['slug' => 'moved-homam-pd-' . Str::lower(Str::random(4)) . '-1']);
    $old = Str::beforeLast($pooja->slug, '-1');

    $this->get('/poojas/' . $old)->assertRedirect(route('pooja.show', $pooja->slug))->assertStatus(301);
    $this->get('/poojas/' . $old . '-unknown')->assertNotFound()->assertSee('This page could not be found');
});

it('brings a visitor who logs in to review back to the review form', function () {
    $pooja = detailPooja('Login Review Homam', $this->categoryId);
    $user = detailCustomer();
    $user->forceFill(['password' => bcrypt('Secret#12345')])->save();
    $write = route('pooja.reviews.write', $pooja->slug);

    $this->get(route('pooja.show', $pooja->slug))->assertOk()->assertSee('href="' . $write . '"', false);
    $this->get($write)->assertRedirect(route('login'));
    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])->assertRedirect($write);
    $this->get($write)->assertRedirect(route('pooja.show', $pooja->slug) . '#reviews');
});

it('explains a missing rating next to the review form', function () {
    $pooja = detailPooja('No Stars Homam', $this->categoryId);

    $user = detailCustomer();
    poojaBookingOf($user, $pooja);
    $send = fn () => $this->actingAs($user)->from(route('pooja.show', $pooja->slug))
        ->post(route('pooja.reviews.store', $pooja->slug), ['review_text' => 'Typed text stays']);

    $send()->assertRedirect(route('pooja.show', $pooja->slug) . '#reviews')
        ->assertSessionHasErrors(['rating' => 'Please choose a rating from 1 to 5 stars.']);
    $this->followingRedirects();
    $send()->assertOk()->assertSee('Please choose a rating from 1 to 5 stars.')->assertSee('Typed text stays');
});
