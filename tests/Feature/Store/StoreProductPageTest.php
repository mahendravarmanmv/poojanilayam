<?php

use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

function productReview(Product $product, int $profileId, int $rating, string $status = 'published', string $text = 'Nice'): void
{
    DB::table('reviews')->insert([
        'review_id' => 'SP-' . Str::random(12), 'customer_profile_id' => $profileId, 'reviewable_type' => Product::class,
        'reviewable_id' => $product->id, 'rating' => $rating, 'review_text' => $text, 'status' => $status,
        'customer_visible' => $status === 'published', 'submitted_at' => now(),
        'published_at' => $status === 'published' ? now() : null, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('shows the new product page layout with SEO and no share button', function () {
    $product = $this->storeProduct(300, 50, ['name' => 'Brass Test Diya', 'sku' => 'SKU-' . Str::upper(Str::random(6)), 'short_description' => 'Lovely diya']);

    $this->get(route('store.product', $product->slug))
        ->assertOk()
        ->assertSeeInOrder(['Brass Test Diya', 'SKU: ' . $product->sku, '₹300.00', 'Lovely diya', 'In stock', 'Quantity', 'Add to Cart', 'Buy Now'])
        ->assertSeeInOrder(['Secure', 'Quality', 'Fast &amp; Reliable', 'Trusted'], false)
        ->assertSee('Check delivery availability')
        ->assertSeeInOrder(['Product Description', 'Product Information', 'Delivery Information', 'Customer Reviews'])
        ->assertSee('rel="canonical" href="' . route('store.product', $product->slug) . '"', false)
        ->assertDontSee('breadcrumb', false)
        ->assertDontSee('BreadcrumbList', false)
        ->assertDontSee('bi-share', false)
        ->assertDontSee('style="', false);
});

it('shows only published product reviews with short names', function () {
    $product = $this->storeProduct(300);
    $a = $this->customer();
    $a->update(['name' => 'Lakshmi Prasad']);
    $b = $this->customer();
    productReview($product, $a->customerProfile->id, 5, 'published', 'Shines beautifully');
    productReview($product, $b->customerProfile->id, 1, 'pending', 'Secret pending text');

    $this->get(route('store.product', $product->slug))
        ->assertOk()
        ->assertSee('Shines beautifully')
        ->assertSee('Lakshmi P.')
        ->assertDontSee('Lakshmi Prasad')
        ->assertDontSee('Secret pending text')
        ->assertSee('"reviewCount":1', false);
});

it('lets a customer review a product once; the review waits for approval', function () {
    $product = $this->storeProduct(300);
    $user = $this->customer();
    $order = deliveredOrderOf($user, [$product]);

    $this->actingAs($user)
        ->post(route('store.product.reviews.store', $product->slug), ['rating' => 4, 'title' => 'Good', 'review_text' => '<b>Solid</b> brass'])
        ->assertRedirect(route('store.product', $product->slug) . '#reviews')
        ->assertSessionHas('review_success');

    $review = Review::query()->where('reviewable_type', Product::class)->where('reviewable_id', $product->id)->sole();
    expect($review->status)->toBe('pending')
        ->and($review->customer_visible)->toBeFalse()
        ->and($review->review_text)->toBe('Solid brass')
        ->and($review->is_verified)->toBeTrue()
        ->and($review->order_id)->toBe($order->id);

    $this->actingAs($user)
        ->post(route('store.product.reviews.store', $product->slug), ['rating' => 5])
        ->assertSessionHas('review_error');

    $this->actingAs($user)->get(route('store.product', $product->slug))->assertSee('already reviewed this product');
});

it('requires login and a valid rating to review', function () {
    $product = $this->storeProduct(300);

    $this->post(route('store.product.reviews.store', $product->slug), ['rating' => 5])->assertRedirect();
    expect(Review::query()->where('reviewable_id', $product->id)->where('reviewable_type', Product::class)->exists())->toBeFalse();

    $this->actingAs($this->customer())
        ->from(route('store.product', $product->slug))
        ->post(route('store.product.reviews.store', $product->slug), ['rating' => 0])
        ->assertSessionHasErrors('rating');
});

it('hides the buy buttons for out of stock products but keeps the wishlist', function () {
    $product = $this->storeProduct(300, 0);

    $this->get(route('store.product', $product->slug))
        ->assertOk()
        ->assertSee('Out of stock')
        ->assertDontSee('data-buy-now', false)
        ->assertSee('data-wishlist', false);
});
