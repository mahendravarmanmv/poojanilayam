<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use App\Services\Store\StoreCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreWishlistController extends Controller
{
    public function index(Request $request, StoreCatalog $catalog): View
    {
        $wishlist = $this->wishlist($request);
        $productIds = $wishlist->items()->latest('id')->pluck('product_id');

        // Only products that are still sold are shown; archived ones simply drop off the list.
        $products = $catalog->baseQuery()->whereIn('id', $productIds)->get()->keyBy('id');

        $wishlistProducts = $productIds
            ->map(fn ($id) => $products->get($id))
            ->filter()
            ->map(fn (Product $product) => $catalog->card($product))
            ->values();

        return view('frontend.store.wishlist', compact('wishlistProducts'));
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $product = Product::query()
            ->where('active', true)
            ->findOrFail($validated['product_id']);

        $wishlist = $this->wishlist($request);

        $wishlist->items()->firstOrCreate([
            'product_id' => $product->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product added to your wishlist.',
            'wishlist_count' => $wishlist->items()->count(),
        ]);
    }

    public function remove(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $wishlist = $this->wishlist($request);
        $wishlist->items()->where('product_id', $validated['product_id'])->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product removed from your wishlist.',
            'wishlist_count' => $wishlist->items()->count(),
        ]);
    }

    private function wishlist(Request $request): Wishlist
    {
        return Wishlist::query()->firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'is_default' => true,
            ],
            [
                'name' => 'My Wishlist',
                'active' => true,
            ]
        );
    }
}
