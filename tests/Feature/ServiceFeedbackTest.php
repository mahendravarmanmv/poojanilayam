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

it('still asks for the required feedback answers', function () {
    $this->actingAs($this->user)->post(route('support.feedback.submit'), ['booking_id' => $this->booking->booking_id])
        ->assertSessionHasErrors(['rating', 'recommend', 'consent'])->assertSessionDoesntHaveErrors(['topics', 'comment']);
    expect(Review::query()->where('reviewable_type', Booking::class)->where('reviewable_id', $this->booking->id)->exists())->toBeFalse();
});
