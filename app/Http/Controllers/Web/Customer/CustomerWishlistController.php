<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Services\Store\StorePricing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerWishlistController extends Controller
{
    public function index(Request $request, StorePricing $pricing): View
    {
        $wishlist = Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->where('active', true)
            ->where('is_default', true)
            ->with(['items.product.category', 'items.product.prices' => function ($query) {
                $query->where('active', true)->with('currency');
            }])
            ->first();

        $wishlistItems = $wishlist?->items->map(function ($item) use ($pricing): array {
            $product = $item->product;
            $price = $product ? $pricing->priceDetails($product) : null;

            return [
                'id' => $product?->id,
                'slug' => $product && $product->active && ! $product->trashed() ? $product->slug : null,
                'name' => $product?->name ?? 'Product',
                'category' => $product?->category?->name ?? 'Pooja Essentials',
                'description' => $product?->short_description ?? '',
                'price' => (float) ($price['amount'] ?? 0),
                'old_price' => (float) ($price['compare_at'] ?? 0),
                'discount' => (int) ($price['discount_percent'] ?? 0),
                'rating' => null,
                'reviews' => 0,
                'stock' => null,
                'stock_class' => 'secondary',
                'badge' => $product?->featured ? 'Featured' : null,
            ];
        })->values()->all() ?? [];

        return view('frontend.dashboard.wishlist', compact('wishlistItems'));
    }
}
