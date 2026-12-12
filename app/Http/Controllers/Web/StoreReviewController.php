<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Customer review of a Store product, written on the product page.
 * Reviews wait for approval in admin > Reviews before they are shown.
 */
class StoreReviewController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'review_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::query()->where('slug', $slug)->where('active', true)->firstOrFail();
        $back = redirect()->to(route('store.product', $product->slug) . '#reviews');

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

        // A paid or delivered order containing this product marks the review "Verified purchase".
        $order = Order::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where(fn ($q) => $q->where('payment_status', 'paid')->orWhereNotNull('delivered_at'))
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest('id')
            ->first(['id']);

        Review::create([
            'review_id' => 'REV-' . Str::upper(Str::random(12)),
            'customer_profile_id' => $customerProfile->id,
            'reviewable_type' => Product::class,
            'reviewable_id' => $product->id,
            'order_id' => $order?->id,
            'rating' => $validated['rating'],
            'title' => isset($validated['title']) ? trim(strip_tags($validated['title'])) : null,
            'review_text' => isset($validated['review_text']) ? trim(strip_tags($validated['review_text'])) : null,
            'status' => 'pending',
            'is_verified' => (bool) $order,
            'is_featured' => false,
            'customer_visible' => false,
            'submitted_at' => now(),
        ]);

        return $back->with('review_success', 'Thank you! Your review has been submitted and will appear once it is approved.');
    }
}
