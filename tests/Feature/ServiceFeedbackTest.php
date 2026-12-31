<?php

use App\Models\Booking;
use App\Models\Pooja;
use App\Models\PujariProfile;
use App\Models\Review;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/** Feedback (Support > Feedback) and reviews of a priest or pooja are separate, also for one booking. */
beforeEach(function () {
    $this->user = accountUser();
    $this->pooja = centralPooja('Feedback Homam ' . Str::random(5));

    $owner = accountUser(['name' => 'Feedback Priest']);
    $this->priest = PujariProfile::query()->forceCreate([
        'user_id' => $owner->id, 'pujari_number' => 'TF' . Str::upper(Str::random(8)), 'display_name' => 'Sri Feedback Sharma ' . Str::random(5),
        'experience_years' => 10, 'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ]);

    $currency = DB::table('currencies')->value('id') ?? DB::table('currencies')->insertGetId(['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'created_at' => now(), 'updated_at' => now()]);
    $this->booking = Booking::query()->forceCreate([
        'customer_profile_id' => $this->user->customerProfile->id, 'currency_id' => $currency, 'pooja_id' => $this->pooja->id,
        'booking_id' => 'PNB-F-' . Str::upper(Str::random(10)), 'reference_id' => 'REF-F-' . Str::upper(Str::random(10)),
        'status' => 'completed', 'booking_date' => now()->subDay()->toDateString(), 'start_time' => '07:00:00', 'end_time' => '08:00:00',
        'total_amount' => 3000, 'payment_confirmed_at' => now()->subDays(3), 'completed_at' => now()->subDay(),
    ]);
    $this->booking->assignments()->create(['pujari_profile_id' => $this->priest->id, 'status' => 'assigned', 'is_primary' => true, 'assigned_at' => now()]);
});

function sendFeedback($test, array $input = [])
{
    return $test->actingAs($test->user)->post(route('support.feedback.submit'), array_merge([
        'booking_id' => $test->booking->booking_id, 'rating' => 2, 'topics' => ['Communication'],
        'comment' => 'Feedback for the team only', 'recommend' => 'maybe', 'consent' => '1',
    ], $input));
}

/** Address of the public page, address that takes the review, and what is reviewed. */
function reviewTarget($test, string $type): array
{
    return $type === 'priest'
        ? [route('priest.show', ['slug' => $test->priest->slug]), route('priest.reviews.store', ['slug' => $test->priest->slug]), $test->priest]
        : [route('pooja.show', $test->pooja->slug), route('pooja.reviews.store', $test->pooja->slug), $test->pooja];
}

function sendReview($test, string $type)
{
    return $test->actingAs($test->user)->post(reviewTarget($test, $type)[1], ['rating' => 5, 'title' => 'Beautiful', 'review_text' => 'My own review words']);
}

function storedReview($test, string $type): Review
{
    $item = reviewTarget($test, $type)[2];

    return Review::query()->where('reviewable_type', $item::class)->where('reviewable_id', $item->id)->sole();
}

function storedFeedback($test): Review
{
    return Review::query()->where('reviewable_type', Booking::class)->where('reviewable_id', $test->booking->id)->sole();
}

function reviewRow(Review $review): array
{
    return (array) DB::table('reviews')->find($review->id);
}

it('keeps an approved review when feedback is sent for the same booking', function (string $type) {
    sendReview($this, $type)->assertSessionHas('review_success');
    $review = storedReview($this, $type);
    expect($review->booking_id)->toBe($this->booking->id)->and($review->is_verified)->toBeTrue();

    // Approved in the admin, a while ago.
    $review->forceFill(['status' => 'published', 'customer_visible' => true, 'is_featured' => true, 'published_at' => now()->subHour(), 'updated_at' => now()->subHour()])->save();
    $before = reviewRow($review);

    sendFeedback($this)->assertRedirect(route('support.feedback'))->assertSessionHas('success');

    expect(reviewRow($review))->toBe($before);
    $feedback = storedFeedback($this);
    expect($feedback->id)->not->toBe($review->id)
        ->and($feedback->review_text)->toBe('Feedback for the team only')
        ->and($feedback->status)->toBe('pending')->and($feedback->customer_visible)->toBeFalse()
        ->and($feedback->metadata)->toBe(['topics' => ['Communication'], 'recommend' => 'maybe']);

    // The review stays public; the feedback does not show or count, not even if the team approves it.
    $feedback->forceFill(['status' => 'published', 'customer_visible' => true, 'published_at' => now()])->save();
    $this->get(reviewTarget($this, $type)[0])->assertOk()
        ->assertSee('My own review words')->assertSee('Based on 1 review')
        ->assertDontSee('Feedback for the team only');
})->with(['priest', 'pooja']);

it('keeps a review that still waits for approval when feedback is sent', function (string $type) {
    sendReview($this, $type)->assertSessionHas('review_success');
    $before = reviewRow(storedReview($this, $type));

    sendFeedback($this)->assertSessionHas('success');

    expect(reviewRow(storedReview($this, $type)))->toBe($before);
})->with(['priest', 'pooja']);

it('takes a review after feedback without changing the feedback', function (string $type) {
    sendFeedback($this)->assertSessionHas('success');
    $before = reviewRow(storedFeedback($this));

    [$page, $store] = reviewTarget($this, $type);
    $this->get($page)->assertOk()->assertSee('action="' . $store . '"', false)->assertDontSee('you have already reviewed');
    sendReview($this, $type)->assertSessionHas('review_success')->assertSessionMissing('review_error');

    expect(storedReview($this, $type)->review_text)->toBe('My own review words')
        ->and(reviewRow(storedFeedback($this)))->toBe($before);
})->with(['priest', 'pooja']);

it('updates the same feedback when it is sent again and leaves both reviews alone', function () {
    sendReview($this, 'priest');
    sendReview($this, 'pooja');
    $priest = reviewRow(storedReview($this, 'priest'));
    $pooja = reviewRow(storedReview($this, 'pooja'));

    sendFeedback($this)->assertSessionHas('success');
    $first = storedFeedback($this);
    sendFeedback($this, ['rating' => 4, 'comment' => 'Changed my mind', 'recommend' => 'yes'])->assertSessionHas('success');
    $second = storedFeedback($this);

    expect($second->id)->toBe($first->id)->and($second->review_id)->toBe($first->review_id)
        ->and($second->rating)->toBe(4)->and($second->review_text)->toBe('Changed my mind')
        ->and(reviewRow(storedReview($this, 'priest')))->toBe($priest)
        ->and(reviewRow(storedReview($this, 'pooja')))->toBe($pooja)
        ->and(Review::query()->where('customer_profile_id', $this->user->customerProfile->id)->count())->toBe(3);
});

it('saves feedback when the optional topic and comment are left empty', function (array $input, string $title, ?string $comment, array $topics) {
    $this->actingAs($this->user)->post(route('support.feedback.submit'), $input + [
        'booking_id' => $this->booking->booking_id, 'rating' => 4, 'recommend' => 'yes', 'consent' => '1',
    ])->assertRedirect(route('support.feedback'))->assertSessionHasNoErrors()->assertSessionHas('success');

    $feedback = storedFeedback($this);
    expect($feedback->title)->toBe($title)->and($feedback->review_text)->toBe($comment)
        ->and($feedback->rating)->toBe(4)->and($feedback->status)->toBe('pending')
        ->and($feedback->metadata)->toBe(['topics' => $topics, 'recommend' => 'yes']);
})->with([
    'no topic ticked' => [['comment' => 'Only a comment'], 'Service Feedback', 'Only a comment', []],
    'comment box left empty' => [['topics' => ['communication', 'overall_service'], 'comment' => ''], 'communication, overall_service', null, ['communication', 'overall_service']],
    'no topic and an empty comment' => [['comment' => ''], 'Service Feedback', null, []],
    'neither field sent' => [[], 'Service Feedback', null, []],
    'empty topic list' => [['topics' => []], 'Service Feedback', null, []],
]);

it('marks the recommend question as required and shows what is missing, keeping the answers', function () {
    $form = route('support.feedback');
    $this->actingAs($this->user)->get($form)->assertOk()
        ->assertSeeInOrder(['Would You Recommend Pooja Go?', '*', 'id="recommendYes"', 'required', 'id="recommendMaybe"', 'required', 'id="recommendNo"', 'required'], false)
        ->assertSee('id="recommendError" class="text-danger small mt-2 d-none"', false);

    $this->followingRedirects()->from($form)->post(route('support.feedback.submit'), [
        'booking_id' => $this->booking->booking_id, 'rating' => 4, 'topics' => ['communication'], 'comment' => 'My <b>kept</b> words', 'consent' => 'on',
    ])->assertOk()
        ->assertSee('id="feedbackErrorMessage"', false)
        ->assertSee('>Please tell us if you would recommend Pooja Go.</span>', false)
        ->assertSee('id="recommendError" class="text-danger small mt-2 "', false)
        ->assertSee('My &lt;b&gt;kept&lt;/b&gt; words', false)
        ->assertSee('>Good</p>', false)
        ->assertSeeInOrder(['id="rating4"', 'value="4"', 'checked', 'id="topic3"', 'checked', 'name="consent"', 'checked'], false);
    expect(Review::query()->where('reviewable_type', Booking::class)->where('reviewable_id', $this->booking->id)->exists())->toBeFalse();
});

it('still asks for the required feedback answers', function () {
    $this->actingAs($this->user)->post(route('support.feedback.submit'), ['booking_id' => $this->booking->booking_id])
        ->assertSessionHasErrors(['rating', 'recommend', 'consent'])->assertSessionDoesntHaveErrors(['topics', 'comment']);
    expect(Review::query()->where('reviewable_type', Booking::class)->where('reviewable_id', $this->booking->id)->exists())->toBeFalse();
});

/** Every place on the feedback page that names the service. */
function feedbackPageFor($test, App\Models\User $user)
{
    return $test->actingAs($user)->get(route('support.feedback'))->assertOk();
}

it('names the pooja, date and references of a pooja booked directly', function () {
    // 8 pm UTC is already the next day in India.
    $this->booking->update(['completed_at' => '2026-11-20 20:00:00']);

    $html = feedbackPageFor($this, $this->user)
        ->assertSeeInOrder([$this->pooja->name, 'Online', $this->booking->booking_id, '21 November 2026', 'Completed Service', $this->pooja->name, 'Online', $this->booking->booking_id, $this->booking->reference_id, '21 November 2026', 'Completed'])
        ->assertSee('name="booking_id" value="' . $this->booking->booking_id . '"', false)
        ->assertDontSee('Offline')->assertDontSee('No completed service available')->getContent();
    expect(substr_count($html, $this->pooja->name))->toBe(2);
});

it('still names the pooja of an older booking made through a temple', function () {
    $temple = DB::table('temples')->insertGetId(['temple_code' => 'FT-' . Str::random(8), 'name' => 'Feedback Temple', 'slug' => 'feedback-temple-' . Str::lower(Str::random(8)), 'created_at' => now(), 'updated_at' => now()]);
    $templePooja = DB::table('temple_poojas')->insertGetId(['temple_id' => $temple, 'pooja_id' => $this->pooja->id, 'temple_pooja_code' => 'FTP-' . Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
    $this->booking->update(['pooja_id' => null, 'temple_pooja_id' => $templePooja]);

    feedbackPageFor($this, $this->user)->assertSee($this->pooja->name)->assertSee('At the temple')->assertDontSee('Offline')->assertDontSee('No completed service available');

    // Without any pooja left to name, the booking itself is still shown.
    DB::table('temple_poojas')->where('id', $templePooja)->update(['deleted_at' => now()]);
    feedbackPageFor($this, $this->user)->assertSee('Pooja booking')->assertSee($this->booking->booking_id)->assertDontSee('No completed service available');
});

it('shows the latest completed pooja, without more queries for more bookings', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = feedbackPageFor($this, $this->user->fresh());
        DB::disableQueryLog();

        return [count(DB::getQueryLog()), $response];
    };
    $count(); // settings are cached by the first page
    [$before] = $count();

    $older = centralPooja('Older Homam');
    $latest = centralPooja('Latest Homam');
    $planned = centralPooja('Planned Homam');
    poojaBookingOf($this->user, $older, ['status' => 'completed', 'completed_at' => now()->subDays(20)]);
    $booking = poojaBookingOf($this->user, $latest, ['status' => 'completed', 'completed_at' => now()->subHour()]);
    poojaBookingOf($this->user, $planned);
    poojaBookingOf($this->user, $planned, ['status' => 'cancelled']);

    [$after, $response] = $count();
    $response->assertSee('Latest Homam')->assertSee($booking->booking_id)
        ->assertDontSee('Older Homam')->assertDontSee('Planned Homam')->assertDontSee($this->pooja->name);
    expect($after)->toBe($before);
});

it('says so when the customer has no completed pooja', function () {
    $user = accountUser();
    poojaBookingOf($user, $this->pooja);

    feedbackPageFor($this, $user)->assertSee('No completed service available')->assertSee('No completed booking')
        ->assertDontSee($this->pooja->name)->assertDontSee($this->booking->booking_id);
});

it('shows the booking of a pooja that was renamed, switched off or deleted since', function (Closure $change, string $name) {
    $change($this->pooja);

    feedbackPageFor($this, $this->user)->assertSee($name)->assertSee($this->booking->booking_id)->assertDontSee('No completed service available');
    sendFeedback($this)->assertSessionHas('success');
    expect(storedFeedback($this)->reviewable_id)->toBe($this->booking->id);
})->with([
    'renamed' => [fn (Pooja $pooja) => $pooja->update(['name' => 'Renamed Homam']), 'Renamed Homam'],
    'switched off' => [fn (Pooja $pooja) => $pooja->update(['is_active' => false, 'status' => 'inactive']), 'Feedback Homam'],
    'deleted' => [fn (Pooja $pooja) => $pooja->delete(), 'Feedback Homam'],
]);

it('keeps the booking and feedback of another customer private', function () {
    $other = accountUser();

    feedbackPageFor($this, $other)->assertDontSee($this->booking->booking_id)->assertDontSee($this->pooja->name);
    $this->post(route('support.feedback.submit'), ['booking_id' => $this->booking->booking_id, 'rating' => 1, 'recommend' => 'no', 'consent' => '1'])->assertNotFound();
    expect(Review::query()->where('booking_id', $this->booking->id)->exists())->toBeFalse();
});
