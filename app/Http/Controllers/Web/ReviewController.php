<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Models\Pooja;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $pooja = $this->publicPooja($slug);

        // Back to the review section of the pooja page, whatever happens.
        $reviewsUrl = $this->poojaReviewsUrl($pooja);
        $backToReviews = redirect()->to($reviewsUrl);
        $validated = $this->validatedReview($request, $reviewsUrl);

        $customerProfile = $request->user()->customerProfile;

        if (!$customerProfile) {
            return $backToReviews->with(
                'review_error',
                'Please complete your customer profile before submitting a review.'
            );
        }

        $alreadyReviewed = Review::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where('reviewable_type', Pooja::class)
            ->where('reviewable_id', $pooja->id)
            ->exists();

        if ($alreadyReviewed) {
            return $backToReviews->with(
                'review_error',
                'You have already submitted a review for this pooja.'
            );
        }

        // A paid or completed booking of this pooja marks the review "Verified booking".
        $booking = Booking::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where('pooja_id', $pooja->id)
            ->where(fn ($query) => $query->whereNotNull('payment_confirmed_at')->orWhere('status', 'completed'))
            ->latest('id')
            ->first(['id']);

        Review::create([
            'review_id' => 'REV-' . Str::upper(Str::random(12)),
            'customer_profile_id' => $customerProfile->id,
            'reviewable_type' => Pooja::class,
            'reviewable_id' => $pooja->id,
            'booking_id' => $booking?->id,
            'rating' => $validated['rating'],
            'title' => isset($validated['title']) ? trim(strip_tags($validated['title'])) : null,
            'review_text' => isset($validated['review_text']) ? trim(strip_tags($validated['review_text'])) : null,
            'status' => 'pending',
            'is_verified' => (bool) $booking,
            'is_featured' => false,
            'customer_visible' => false,
            'submitted_at' => now(),
            'published_at' => null,
            'hidden_at' => null,
        ]);

        return $backToReviews->with(
            'review_success',
            'Thank you! Your review has been submitted and will appear once it is approved.'
        );
    }

    /**
     * Review of a priest, from any signed-in customer, once per priest. It waits for
     * approval in admin > Reviews. "Verified booking" when the customer had a completed
     * pooja with this priest, or a paid priest booking made
     * while signed in or with their email address.
     */
    public function storePriest(Request $request, string $slug): RedirectResponse
    {
        $priest = $this->publicPriest($slug);
        $reviewsUrl = $this->priestReviewsUrl($priest);
        $backToReviews = redirect()->to($reviewsUrl);

        $validated = $this->validatedReview($request, $reviewsUrl);


        $user = $request->user();
        $customerProfile = $user->customerProfile;

        if (!$customerProfile) {
            return $backToReviews->with('review_error', 'Please complete your customer profile before submitting a review.');
        }

        $alreadyReviewed = Review::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where('reviewable_type', PujariProfile::class)
            ->where('reviewable_id', $priest->id)
            ->exists();

        if ($alreadyReviewed) {
            return $backToReviews->with('review_error', 'You have already submitted a review for this priest.');
        }

        $poojaBooking = Booking::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where('status', 'completed')
            ->whereHas('assignments', fn ($query) => $query->where('pujari_profile_id', $priest->id))
            ->latest('id')
            ->first(['id']);

        $priestBooked = PriestBooking::query()
            ->where('pujari_profile_id', $priest->id)
            ->where('payment_status', 'paid')
            ->where(function ($query) use ($user) {
                $query->where('email', (string) $user->email);

                if (PriestBooking::supportsUserLink()) {
                    $query->orWhere('user_id', $user->id);
                }
            })
            ->exists();

        Review::create([
            'review_id' => 'REV-' . Str::upper(Str::random(12)),
            'customer_profile_id' => $customerProfile->id,
            'reviewable_type' => PujariProfile::class,
            'reviewable_id' => $priest->id,
            'booking_id' => $poojaBooking?->id,
            'rating' => $validated['rating'],
            'title' => isset($validated['title']) ? trim(strip_tags($validated['title'])) : null,
            'review_text' => isset($validated['review_text']) ? trim(strip_tags($validated['review_text'])) : null,
            'status' => 'pending',
            'is_verified' => $poojaBooking !== null || $priestBooked,
            'is_featured' => false,
            'customer_visible' => false,
            'submitted_at' => now(),
            'published_at' => null,
            'hidden_at' => null,
        ]);

        return $backToReviews->with('review_success', 'Thank you! Your review has been submitted and will appear once it is approved.');
    }

    /** Where "Log in to review" returns to: the review form of this priest. */
    public function writePriest(string $slug): RedirectResponse
    {
        return redirect()->to($this->priestReviewsUrl($this->publicPriest($slug)));
    }

    /** Where "Log in to review" returns to: the review form of this pooja. */
    public function writePooja(string $slug): RedirectResponse
    {
        return redirect()->to($this->poojaReviewsUrl($this->publicPooja(Pooja::renamedSlug($slug) ?? $slug)));
    }

    private function validatedReview(Request $request, string $reviewsUrl): array
    {
        $validator = Validator::make($request->all(), [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'review_text' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.*' => 'Please choose a rating from 1 to 5 stars.',
        ]);

        // Back to the form itself, not the top of the page, so the message is seen.
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($reviewsUrl);
        }

        return $validator->validated();
    }

    private function publicPooja(string $slug): Pooja
    {
        return Pooja::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail();
    }

    private function poojaReviewsUrl(Pooja $pooja): string
    {
        return route('pooja.show', ['slug' => $pooja->slug]) . '#reviews';
    }

    private function publicPriest(string $slug): PujariProfile
    {
        return PujariProfile::findBySlugOrLegacy(
            PujariProfile::query()
                ->where('is_active', true)
                ->where('profile_status', '!=', 'incomplete')
                ->where('verification_status', 'approved'),
            $slug
        ) ?? abort(404);
    }

    private function priestReviewsUrl(PujariProfile $priest): string
    {
        return route('priest.show', ['slug' => $priest->public_slug]) . '#reviews';
    }
}
