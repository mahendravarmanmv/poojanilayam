<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\PoojaController;
use App\Http\Controllers\Web\StoreCartController;
use App\Models\Pooja;
use App\Models\PoojaWishlistItem;
use App\Models\PriestWishlistItem;
use App\Models\Product;
use App\Models\PujariProfile;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\Priests\PriestOffers;
use App\Services\Store\StoreCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Account wishlist: everything the devotee saved with a heart, in one place:
 * store products, poojas and priests.
 */
class CustomerWishlistController extends Controller
{
    public const TABS = ['all' => 'All', 'products' => 'Products', 'poojas' => 'Poojas', 'priests' => 'Priests'];

    public function index(Request $request, StoreCatalog $catalog): View
    {
        $userId = $request->user()->id;

        $groups = [
            'products' => $this->products($userId, $catalog),
            'poojas' => $this->poojas($userId),
            'priests' => $this->priests($userId),
        ];

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';
        $counts = collect($groups)->map->count()->put('all', collect($groups)->sum(fn ($g) => $g->count()));

        return view('frontend.account.wishlist.index', [
            'groups' => $groups,
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => $counts,
        ]);
    }

    /** Remove one saved product, pooja or priest. */
    public function remove(Request $request, string $kind, int $id): RedirectResponse
    {
        $userId = $request->user()->id;

        $deleted = match ($kind) {
            'products' => WishlistItem::query()
                ->where('product_id', $id)
                ->whereHas('wishlist', fn ($q) => $q->where('user_id', $userId))
                ->delete(),
            'poojas' => PoojaWishlistItem::query()->where('user_id', $userId)->where('pooja_id', $id)->delete(),
            'priests' => PriestWishlistItem::query()->where('user_id', $userId)->where('pujari_profile_id', $id)->delete(),
            default => abort(404),
        };

        return redirect()
            ->route('dashboard.wishlist', $request->only('tab'))
            ->with($deleted ? 'success' : 'error', $deleted ? 'Removed from your wishlist.' : 'That item was not in your wishlist.');
    }

    /** Move a saved product to the cart (one unit), using the store's own stock and price checks. */
    public function moveToCart(Request $request, int $product): RedirectResponse
    {
        $userId = $request->user()->id;
        $saved = WishlistItem::query()
            ->where('product_id', $product)
            ->whereHas('wishlist', fn ($q) => $q->where('user_id', $userId))
            ->exists();
        abort_unless($saved, 404);

        $request->merge(['product_id' => $product, 'quantity' => 1]);
        $response = app(StoreCartController::class)->add($request);
        $payload = $response->getData(true);

        if (! ($payload['success'] ?? false)) {
            return redirect()
                ->route('dashboard.wishlist', $request->only('tab'))
                ->with('error', $payload['message'] ?? 'This product could not be added to your cart.');
        }

        WishlistItem::query()
            ->where('product_id', $product)
            ->whereHas('wishlist', fn ($q) => $q->where('user_id', $userId))
            ->delete();

        return redirect()
            ->route('dashboard.wishlist', $request->only('tab'))
            ->with('success', ($payload['message'] ?? 'Added to your cart.') . ' It has been moved from your wishlist.');
    }

    // ------------------------------------------------------------------

    private function products(int $userId, StoreCatalog $catalog): Collection
    {
        $wishlist = Wishlist::query()->where('user_id', $userId)->where('is_default', true)->first();
        if (! $wishlist) {
            return collect();
        }

        $ids = $wishlist->items()->latest('id')->pluck('product_id');
        $products = $catalog->baseQuery()->whereIn('id', $ids)->get()->keyBy('id');

        return $ids->map(fn ($id) => $products->get($id))
            ->filter()
            ->map(fn (Product $product) => $catalog->card($product))
            ->values();
    }

    private function poojas(int $userId): Collection
    {
        $ids = PoojaWishlistItem::query()->where('user_id', $userId)->latest('id')->pluck('pooja_id');
        if ($ids->isEmpty()) {
            return collect();
        }

        $poojas = Pooja::query()
            ->where('is_active', true)
            ->where('status', 'active')
            ->whereIn('id', $ids)
            ->with(['category:id,name', 'pricing' => fn ($q) => $q->where('is_active', true)->with('currency'), ...PriestOffers::WITH])
            ->get()
            ->keyBy('id');
        $images = app(PoojaController::class);

        return $ids->map(fn ($id) => $poojas->get($id))->filter()->map(function (Pooja $pooja) use ($images) {
            $price = $pooja->pricing->sortByDesc('is_default')->first();
            $amount = PriestOffers::tiers($pooja)[0]['final'] ?? ($price ? (float) $price->amount - (float) $price->discount_amount : null);

            return [
                'id' => $pooja->id,
                'name' => $pooja->name,
                'url' => route('pooja.show', $pooja->slug),
                'image' => $images->imagePath($pooja),
                'category' => $pooja->category?->name ?? 'Pooja',
                'duration' => $pooja->duration_minutes ? $pooja->duration_minutes . ' min' : null,
                'price' => $amount !== null && $amount > 0 ? $amount : null,
                'symbol' => $price?->currency?->symbol ?: '₹',
            ];
        })->values();
    }

    private function priests(int $userId): Collection
    {
        $ids = PriestWishlistItem::query()->where('user_id', $userId)->latest('id')->pluck('pujari_profile_id');
        if ($ids->isEmpty()) {
            return collect();
        }

        $priests = PujariProfile::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved')
            ->with(['user.profile'])
            ->withMin(['services as min_price' => fn ($q) => $q->onWebsite()], 'price')
            ->get()
            ->keyBy('id');

        return $ids->map(fn ($id) => $priests->get($id))->filter()->map(function (PujariProfile $priest) {
            $photo = $priest->user?->profile?->profile_photo;

            return [
                'id' => $priest->id,
                'name' => $priest->display_name,
                'url' => route('priest.show', $priest->public_slug),
                'book_url' => route('priest.book', $priest->public_slug),
                'image' => $photo ? (filter_var($photo, FILTER_VALIDATE_URL) ? $photo : asset($photo)) : null,
                'experience' => $priest->experience_years ? $priest->experience_years . '+ years' : null,
                'location' => $priest->location,
                'verified' => $priest->verification_status === 'approved',
                'price' => $priest->min_price !== null ? (float) $priest->min_price : null,
            ];
        })->values();
    }
}
