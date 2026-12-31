<?php

use App\Models\CustomerProfile;
use App\Models\Pooja;
use App\Models\PriestBooking;
use App\Models\Product;
use App\Models\PujariProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

/** Only customers who booked a pooja, or received a product, can review it. */
const POOJA_REVIEW_HINT = 'Only customers who have booked this pooja can write a review. After you book, you can share your experience here.';
const PRODUCT_REVIEW_HINT = 'Only customers who have bought this product can write a review. You can share your experience here after it is delivered.';

/** Page, address that takes the review, address of "Log in to review". */
function reviewPages(Model $item): array
{
    return $item instanceof Pooja
        ? [route('pooja.show', $item->slug), route('pooja.reviews.store', $item->slug), route('pooja.reviews.write', $item->slug)]
        : [route('store.product', $item->slug), route('store.product.reviews.store', $item->slug), route('store.product.reviews.write', $item->slug)];
}

function reviewsOf(Model $item)
{
    return Review::query()->where('reviewable_type', $item::class)->where('reviewable_id', $item->id);
}

/** The page explains why there is no form, and the server refuses whatever is posted. */
function refusesReview($test, User $user, Model $item): void
{
    [$page, $store] = reviewPages($item);
    [$hint, $error] = $item instanceof Pooja
        ? [POOJA_REVIEW_HINT, 'Only customers who have booked this pooja can write a review.']
        : [PRODUCT_REVIEW_HINT, 'Only customers who have bought and received this product can write a review.'];

    $test->actingAs($user)->get($page)->assertOk()->assertSee($hint)->assertDontSee('action="' . $store . '"', false);
    $test->post($store, ['rating' => 5, 'review_text' => 'Not allowed'])
        ->assertRedirect($page . '#reviews')->assertSessionHas('review_error', $error)->assertSessionMissing('review_success');
    expect(reviewsOf($item)->count())->toBe(0);
}

/** The page offers the form; the review is stored as verified and waits for approval. */
function takesReview($test, User $user, Model $item): Review
{
    [$page, $store] = reviewPages($item);

    $test->actingAs($user)->get($page)->assertOk()->assertSee('action="' . $store . '"', false)
        ->assertDontSee(POOJA_REVIEW_HINT)->assertDontSee(PRODUCT_REVIEW_HINT);
    $test->post($store, ['rating' => 5, 'review_text' => 'Truly wonderful'])->assertRedirect($page . '#reviews')->assertSessionHas('review_success');

    $review = reviewsOf($item)->sole();
    expect($review->is_verified)->toBeTrue()->and($review->status)->toBe('pending')->and($review->customer_visible)->toBeFalse();
    $test->get($page)->assertDontSee('Truly wonderful')->assertSee('you have already reviewed');
    $test->post($store, ['rating' => 1])->assertSessionHas('review_error');
    expect(reviewsOf($item)->count())->toBe(1);

    return $review;
}

/** A paid booking of the pooja made with a priest who offers it, unless told otherwise. */
function poojaThroughPriest(?Pooja $pooja, array $attributes = []): PriestBooking
{
    $priest = PujariProfile::query()->forceCreate([
        'user_id' => accountUser(['name' => 'Offer Priest'])->id, 'pujari_number' => 'RE' . Str::upper(Str::random(8)), 'display_name' => 'Sri Offer Sharma',
        'experience_years' => 9, 'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ]);
    $service = DB::table('pujari_services')->insertGetId(['pujari_profile_id' => $priest->id, 'pooja_id' => $pooja?->id, 'service_name' => 'Homam', 'price' => 1100, 'duration_minutes' => 60, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    return accountPriestBooking($attributes + ['pujari_profile_id' => $priest->id, 'pujari_service_id' => $service]);
}

// ---------------------------------------------------------------- Poojas

it('refuses a pooja review without a booking of that customer for that pooja', function () {
    $pooja = centralPooja('Rule Homam');
    $user = accountUser();
    poojaBookingOf($user, centralPooja('Other Homam'));
    poojaBookingOf(accountUser(), $pooja);

    refusesReview($this, $user, $pooja);
    $this->get(route('pooja.show', $pooja->slug))->assertSee('>Book this pooja</a>', false);
});

it('refuses a pooja review for an unpaid, failed, cancelled or unresolved booking', function (array $attributes) {
    $pooja = centralPooja('Unpaid Homam');
    $user = accountUser();
    poojaBookingOf($user, $pooja, $attributes);

    refusesReview($this, $user, $pooja);
})->with([
    'not paid yet' => [['status' => 'pending_payment', 'payment_confirmed_at' => null]],
    'payment failed' => [['status' => 'payment_failed', 'payment_confirmed_at' => null]],
    'paid, slot gone, not settled' => [['status' => 'payment_received_pending_resolution']],
    'paid, then cancelled' => [['status' => 'cancelled', 'cancelled_at' => '2026-12-01 10:00:00']],
    'confirmed without a payment' => [['status' => 'confirmed', 'payment_confirmed_at' => null]],
]);

it('takes a pooja review for a paid or completed booking', function (array $attributes, bool $paidRow) {
    $pooja = centralPooja('Paid Homam');
    $user = accountUser();
    $booking = poojaBookingOf($user, $pooja, $attributes);
    if ($paidRow) {
        $booking->payments()->create(['gateway' => 'payu', 'gateway_order_id' => 'RE-' . Str::random(12), 'amount' => 3000, 'currency' => 'INR', 'payment_status' => 'paid', 'paid_at' => now()]);
    }

    expect(takesReview($this, $user, $pooja)->booking_id)->toBe($booking->id);
})->with([
    'confirmed' => [['status' => 'confirmed'], false],
    'assigned' => [['status' => 'assigned'], false],
    'in progress' => [['status' => 'in_progress'], false],
    'completed' => [['status' => 'completed', 'payment_confirmed_at' => null], false],
    'confirmed by the team after a late payment' => [['status' => 'confirmed', 'payment_confirmed_at' => null], true],
]);

it('takes a pooja review for a paid booking made through a priest', function (string $status) {
    $pooja = centralPooja('Priest Homam');
    $user = accountUser();
    poojaThroughPriest($pooja, ['user_id' => $user->id, 'email' => 'other@example.test', 'booking_status' => $status]);

    expect(takesReview($this, $user, $pooja)->booking_id)->toBeNull();
})->with(['confirmed', 'payment_review', 'completed']);

it('refuses a pooja review for a priest booking that is unpaid, cancelled, refunded or of another pooja', function (string $status, string $payment, bool $samePooja) {
    $pooja = centralPooja('Priest Rule Homam');
    $user = accountUser();
    poojaThroughPriest($samePooja ? $pooja : centralPooja('Another Homam'), ['user_id' => $user->id, 'email' => $user->email, 'booking_status' => $status, 'payment_status' => $payment]);
    poojaThroughPriest(null, ['user_id' => $user->id, 'email' => $user->email]);

    refusesReview($this, $user, $pooja);
})->with([
    'not paid' => ['pending_payment', 'pending', true],
    'failed' => ['payment_failed', 'failed', true],
    'cancelled' => ['cancelled', 'paid', true],
    'refunded' => ['confirmed', 'refunded', true],
    'another pooja' => ['confirmed', 'paid', false],
]);

it('matches a guest booking through a priest only by a verified email', function () {
    $pooja = centralPooja('Guest Homam');
    $user = accountUser([], false);
    poojaThroughPriest($pooja, ['email' => $user->email]);

    refusesReview($this, $user, $pooja);
    $user->forceFill(['email_verified_at' => now()])->save();
    takesReview($this, $user->fresh(), $pooja);
});

// ---------------------------------------------------------------- Products

it('refuses a product review without a delivered order of that customer for that product', function () {
    $product = $this->storeProduct(300);
    $user = accountUser();
    deliveredOrderOf($user, [$this->storeProduct(200)]);
    deliveredOrderOf(accountUser(), [$product]);

    refusesReview($this, $user, $product);
});

it('refuses a product review for an order that is not delivered, cancelled or fully refunded', function (array $attributes) {
    $product = $this->storeProduct(300);
    $user = accountUser();
    deliveredOrderOf($user, [$product], $attributes);

    refusesReview($this, $user, $product);
})->with([
    'waiting for payment' => [['status' => 'awaiting_payment', 'fulfillment_status' => 'awaiting_payment', 'payment_status' => 'pending', 'delivered_at' => null]],
    'paid, not sent' => [['status' => 'pending', 'fulfillment_status' => 'pending', 'delivered_at' => null]],
    'being prepared' => [['status' => 'processing', 'fulfillment_status' => 'processing', 'delivered_at' => null]],
    'on the way' => [['status' => 'dispatched', 'fulfillment_status' => 'dispatched', 'delivered_at' => null]],
    'paid, then cancelled' => [['status' => 'cancelled', 'fulfillment_status' => 'cancelled', 'delivered_at' => null]],
    'delivered, then fully refunded' => [['payment_status' => 'refunded', 'payment_method' => 'razorpay']],
]);

it('takes a product review for a delivered order, also after a part refund', function (bool $partRefund) {
    $product = $this->storeProduct(300);
    $user = accountUser();
    $order = deliveredOrderOf($user, [$product], ['payment_method' => $partRefund ? 'razorpay' : 'cod']);
    if ($partRefund) {
        // What StoreOrderService writes for a part refund: the order and payment stay "paid".
        $order->payments()->create(['payment_id' => 'PAY-' . Str::random(10), 'reference_id' => 'RP-' . Str::random(10), 'customer_profile_id' => $user->customerProfile->id, 'currency_code' => 'INR', 'gateway_name' => 'razorpay', 'amount' => 300, 'net_amount' => 300, 'status' => 'paid', 'metadata' => ['refunded_amount' => 100]]);
    }

    expect(takesReview($this, $user, $product)->order_id)->toBe($order->id);
})->with(['delivered' => false, 'part refund' => true]);

it('brings a visitor who logs in to review back to the product reviews', function () {
    $product = $this->storeProduct(300);
    $user = accountUser();
    [$page, , $write] = reviewPages($product);

    $this->get($page)->assertOk()->assertSee('href="' . $write . '" class="btn btn-pn-outline', false)
        ->assertSee('Bought this product? Log in to write a review after it is delivered.');
    $this->get($write)->assertRedirect(route('login'));
    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])->assertRedirect($write);
    $this->get($write)->assertRedirect($page . '#reviews');
    $this->get(route('store.product.reviews.write', 'no-such-product'))->assertNotFound();
});

it('opens the product review form again with the message and the typed text', function () {
    $product = $this->storeProduct(300);
    $user = accountUser();
    deliveredOrderOf($user, [$product]);
    [$page, $store] = reviewPages($product);
    $send = fn () => $this->actingAs($user)->from($page)->post($store, ['title' => 'My title', 'review_text' => 'Typed text stays']);

    $send()->assertRedirect($page . '#reviews')->assertSessionHasErrors(['rating' => 'Please choose a rating from 1 to 5 stars.']);
    $this->followingRedirects();
    $send()->assertOk()->assertSee('id="infoReviews" class="accordion-collapse collapse show"', false)
        ->assertSee('Please choose a rating from 1 to 5 stars.')->assertSee('My title')->assertSee('Typed text stays');
});

it('links a profile that is missing before anything else', function () {
    $user = accountUser();
    CustomerProfile::query()->where('user_id', $user->id)->delete();
    foreach ([centralPooja('Profile Homam'), $this->storeProduct(300)] as $item) {
        [$page, $store] = reviewPages($item);
        $this->actingAs($user->fresh())->get($page)->assertOk()
            ->assertSee('<a href="' . route('dashboard.profile.edit') . '"', false)->assertSee('complete your profile')
            ->assertDontSee('action="' . $store . '"', false)->assertDontSee(POOJA_REVIEW_HINT)->assertDontSee(PRODUCT_REVIEW_HINT);
        $this->post($store, ['rating' => 5])->assertSessionHas('review_error');
    }
});

// ---------------------------------------------------------------- Order page

it('links each received product to its review form until it is reviewed', function () {
    $user = accountUser();
    [$first, $second, $hidden] = [$this->storeProduct(300), $this->storeProduct(200), $this->storeProduct(100, 5, ['active' => false])];
    $order = deliveredOrderOf($user, [$first, $second, $hidden]);
    $link = fn (Product $product) => 'href="' . reviewPages($product)[2] . '"';
    $page = route('orders.show', $order->order_id);

    $this->actingAs($user)->get($page)->assertOk()
        ->assertSee('Write a review<span class="visually-hidden"> of ' . $first->name . '</span>', false)
        ->assertSee($link($first), false)->assertSee($link($second), false)->assertDontSee($link($hidden), false);

    $this->post(reviewPages($first)[1], ['rating' => 5])->assertSessionHas('review_success');
    $this->get($page)->assertDontSee($link($first), false)->assertSee($link($second), false);

    // One query for the reviews, however many products the order has.
    DB::enableQueryLog();
    $this->get($page)->assertOk();
    expect(collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '`reviews`'))->count())->toBe(1);

    foreach ([['payment_status' => 'refunded'], ['payment_status' => 'paid', 'status' => 'dispatched', 'fulfillment_status' => 'dispatched'], ['status' => 'cancelled', 'fulfillment_status' => 'cancelled']] as $state) {
        $order->update($state);
        $this->get($page)->assertOk()->assertDontSee('Write a review');
    }
});

// ---------------------------------------------------------------- Cards

/** A published review, as the team approves it. */
function publishedReview(Model $item, int $rating): void
{
    Review::query()->forceCreate([
        'review_id' => 'RE-' . Str::random(12), 'customer_profile_id' => accountUser()->customerProfile->id, 'reviewable_type' => $item::class, 'reviewable_id' => $item->id,
        'rating' => $rating, 'status' => 'published', 'customer_visible' => true, 'submitted_at' => now(), 'published_at' => now(),
    ]);
}

it('shows the rating or "No reviews yet" and a review link on pooja cards', function () {
    $tag = 'Zq' . Str::lower(Str::random(8));
    $rated = centralPooja("{$tag} Rated");
    $plain = centralPooja("{$tag} Plain");
    publishedReview($rated, 4);
    publishedReview($rated, 5);

    $html = $this->get(route('pooja.index', ['q' => $tag]))->assertOk()
        ->assertSee('aria-label="Rated 4.5 out of 5 from 2 reviews"', false)
        ->assertSee('Rate &amp; review<span class="visually-hidden"> ' . $plain->name . '</span>', false)
        ->assertDontSee('is-empty', false)->getContent();
    foreach ([$rated, $plain] as $pooja) {
        expect($html)->toContain('href="' . reviewPages($pooja)[2] . '" class="pg-card-title fw-semibold text-decoration-underline py-2" rel="nofollow"');
    }
    expect(substr_count($html, 'No reviews yet'))->toBe(1)->and(substr_count($html, 'pj-star-row'))->toBe(1);
});

it('shows the rating or "No reviews yet" and a review link on product cards', function () {
    $category = $this->storeCategory();
    $rated = $this->storeProduct(300, 10, [], $category);
    $plain = $this->storeProduct(200, 10, [], $category);
    publishedReview($rated, 4);

    $html = $this->get(route('store.category', $category->slug))->assertOk()
        ->assertSee('aria-label="Rated 4.0 out of 5 from 1 review"', false)->assertSee('>New</span>', false)->getContent();
    foreach ([$rated, $plain] as $product) {
        expect($html)->toContain('href="' . reviewPages($product)[2] . '" class="pg-card-title position-relative z-2');
    }
    expect(substr_count($html, 'No reviews yet'))->toBe(1);
});

it('has no rating markup or invitation to everybody without reviews', function () {
    $pooja = centralPooja('Quiet Homam');
    $product = $this->storeProduct(300);

    foreach ([$pooja, $product] as $item) {
        $this->get(reviewPages($item)[0])->assertOk()->assertSee('No reviews yet')
            ->assertDontSee('aggregateRating')->assertDontSee('Be the first');
        publishedReview($item, 5);
        $this->get(reviewPages($item)[0])->assertSee('"reviewCount":1', false);
    }
    $this->get(route('pooja.show', $pooja->slug))->assertSee('Customers who booked this pooja can log in to write a review and help other devotees.');
});

it('shows "No reviews yet" or the rating on the home page and on "You May Also Like" cards', function () {
    $category = $this->storeCategory();
    $product = $this->storeProduct(300, 10, ['featured' => true, 'name' => '0 Home Diya'], $category);
    $sibling = $this->storeProduct(300, 10, [], $category);
    $this->get(route('store.product', $sibling->slug))->assertOk()->assertSeeInOrder(['You May Also Like', '0 Home Diya', 'No reviews yet']);
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['0 Home Diya', 'No reviews yet', '₹300.00']);

    publishedReview($product, 4);
    $this->get(route('home'))->assertSeeInOrder(['0 Home Diya', '4.0 (1)', '₹300.00']);
});

/** The part of the page inside its #reviews section. */
function reviewsSection($test, string $url, string $end): string
{
    $html = $test->get($url)->assertOk()->getContent();
    $start = strpos($html, ' id="reviews"');

    return substr($html, $start, strpos($html, $end, $start) - $start);
}

it('shows only "No reviews yet" in the review box without reviews, never a dash, empty stars or bars', function () {
    $product = $this->storeProduct(300);
    $priest = linkPriest(['verification_status' => 'approved', 'is_active' => true]);
    $pages = [
        [$product, route('store.product', $product->slug), '</section>', 'pdp-review-summary', 'pdp-score', 'pdp-stars', 'pdp-progress'],
        [$priest, route('priest.show', $priest->slug), '</section>', 'pd-score-box', 'pd-score ', 'pd-stars', 'pd-progress'],
    ];

    foreach ($pages as [$item, $url, $end, $box, $score, $stars, $bars]) {
        $empty = reviewsSection($this, $url, $end);
        expect(substr_count($empty, 'No reviews yet'))->toBe(1)
            ->and($empty)->not->toContain('–')->not->toContain($score)->not->toContain($stars)->not->toContain($bars)->not->toContain('Based on');

        publishedReview($item, 4);
        publishedReview($item, 5);
        $rated = reviewsSection($this, $url, $end);
        expect($rated)->toContain($box)->toContain($score)->toContain($stars)->toContain('>4.5</span>')->toContain('bi-star-half')->toContain('Based on 2 reviews')
            ->not->toContain('No reviews yet')->and(substr_count($rated, 'role="progressbar"'))->toBe(5);
    }
});
