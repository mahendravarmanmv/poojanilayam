<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Customer review of a Store product, written on the product page by customers
 * who received it (see ReviewEligibility), so it always shows "Verified purchase".
 * Reviews wait for approval in admin > Reviews before they are shown.
 */
class StoreReviewController extends Controller
{
    /** Where "Log in to review" returns to: the review form of this product. */
    public function write(string $slug): RedirectResponse
    {
        return redirect()->to($this->reviewsUrl($this->product($slug)));
    }

    public function store(Request $request, string $slug, ReviewEligibility $eligibility): RedirectResponse
    {
        $product = $this->product($slug);
        $back = redirect()->to($this->reviewsUrl($product));

        $validator = Validator::make($request->all(), [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'review_text' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.*' => 'Please choose a rating from 1 to 5 stars.',
        ]);

        // Back to the form itself, not the top of the page, so the message is seen.
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($this->reviewsUrl($product));
        }
        $validated = $validator->validated();

        $customerProfile = $request->user()->customerProfile;
        if (! $customerProfile) {
            return $back->with('review_error', 'Please complete your profile before writing a review.');
        }

        $exists = Review::query()
            ->where('reviewable_type', Product::class)
            ->where('reviewable_id', $product->id)
            ->where('customer_profile_id', $customerProfile->id)
            ->exists();
        if ($exists) {
            return $back->with('review_error', 'You have already reviewed this product.');
        }

        $order = $eligibility->deliveredOrder($customerProfile, $product);
        if (! $order) {
            return $back->with('review_error', 'Only customers who have bought and received this product can write a review.');
        }

        Review::create([
            'review_id' => 'REV-' . Str::upper(Str::random(12)),
            'customer_profile_id' => $customerProfile->id,
            'reviewable_type' => Product::class,
            'reviewable_id' => $product->id,
            'order_id' => $order->id,
            'rating' => $validated['rating'],
            'title' => isset($validated['title']) ? trim(strip_tags($validated['title'])) : null,
            'review_text' => isset($validated['review_text']) ? trim(strip_tags($validated['review_text'])) : null,
            'status' => 'pending',
            'is_verified' => true,
            'is_featured' => false,
            'customer_visible' => false,
            'submitted_at' => now(),
        ]);

        return $back->with('review_success', 'Thank you! Your review has been submitted and will appear once it is approved.');
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->where('active', true)->firstOrFail();
    }

    private function reviewsUrl(Product $product): string
    {
        return route('store.product', $product->slug) . '#reviews';
    }
}
