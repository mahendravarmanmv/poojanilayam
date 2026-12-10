<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Review;
use App\Services\Store\StoreCatalog;
use App\Services\Store\StorePricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreCatalogController extends Controller
{
    public function __construct(
        private readonly StoreCatalog $catalog,
        private readonly StorePricing $pricing,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $products = $this->catalog->search($filters, (int) $request->integer('page', 1));
        $categories = $this->catalog->navigationCategories();

        $featured = $request->hasAny(['q', 'category', 'min', 'max', 'sort', 'page', 'in_stock', 'rating'])
            ? collect()
            : $this->catalog->sort(
                $this->catalog->baseQuery()->where('featured', true)->limit(12)->get()->map(fn ($p) => $this->catalog->card($p)),
                'recommended'
            )->take(4)->values();

        return view('frontend.store.product-listing', [
            'products' => $products,
            'categories' => $categories,
            'featured' => $featured,
            'filters' => $filters,
            'sorts' => StoreCatalog::SORTS,
            'category' => null,
            'subCategories' => collect(),
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        $category = ProductCategory::query()->where('slug', $slug)->where('active', true)->with('parent')->firstOrFail();
        $filters = $this->filters($request);
        $products = $this->catalog->search($filters, (int) $request->integer('page', 1), $category);
        $categories = $this->catalog->navigationCategories();

        $subCategories = $category->children()->where('active', true)
            ->withCount(['products as active_products_count' => fn ($q) => $q->where('active', true)])
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (ProductCategory $child) => $this->catalog->categoryCard($child))->values();

        return view('frontend.store.product-listing', [
            'products' => $products,
            'categories' => $categories,
            'featured' => collect(),
            'filters' => $filters,
            'sorts' => StoreCatalog::SORTS,
            'category' => $this->catalog->categoryCard($category, $products->total()) + [
                'parent' => $category->parent && $category->parent->active ? $this->catalog->categoryCard($category->parent) : null,
            ],
            'subCategories' => $subCategories,
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->catalog->baseQuery()
            ->with(['taxRules' => fn ($q) => $q->where('active', true)])
            ->where('slug', $slug)
            ->firstOrFail();

        $reviews = Review::query()
            ->where('reviewable_type', Product::class)
            ->where('reviewable_id', $product->id)
            ->where('customer_visible', true)
            ->whereNotNull('published_at')
            ->whereNull('hidden_at')
            ->whereIn('status', ['approved', 'published'])
            ->with('customerProfile.user')
            ->latest('published_at')
            ->limit(10)
            ->get()
            ->map(fn (Review $review) => [
                'name' => $review->customerProfile?->user?->name ?? 'Customer',
                'rating' => (int) $review->rating,
                'date' => optional($review->published_at)->format('d M Y'),
                'comment' => $review->review_text ?? '',
            ]);

        $related = $this->catalog->baseQuery()
            ->whereKeyNot($product->id)
            ->where('product_category_id', $product->product_category_id)
            ->orderByDesc('featured')->orderBy('sort_order')->limit(8)->get();

        if ($related->count() < 4) {
            $related = $related->concat($this->catalog->baseQuery()
                ->whereKeyNot($product->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->orderByDesc('featured')->orderBy('sort_order')->limit(4 - $related->count())->get());
        }

        $settings = $this->pricing->settings();

        return view('frontend.store.product-details', [
            'product' => $this->catalog->detail($product),
            'reviews' => $reviews,
            'related' => $related->map(fn ($item) => $this->catalog->card($item))->filter(fn ($c) => $c['price_available'])->take(4)->values(),
            'delivery' => [
                'free_threshold' => $settings->freeShippingThreshold(),
                'flat_fee' => $settings->shippingFlatFee(),
                'days' => $settings->defaultDeliveryDays(),
                'cod' => $settings->codEnabled(),
            ],
        ]);
    }

    /** Pincode check used on the product page and checkout. */
    public function serviceability(Request $request): JsonResponse
    {
        $validated = $request->validate(['pincode' => ['required', 'string', 'max:10']]);
        $result = $this->pricing->serviceability($validated['pincode']);
        [$min, $max] = $result['days'];

        return response()->json([
            'serviceable' => $result['serviceable'],
            'message' => $result['message'],
            'cod_available' => $result['serviceable'] && $result['cod_available'],
            'estimate' => $result['serviceable'] && $max > 0
                ? 'Usually delivered by ' . now()->addWeekdays($max)->format('D, d M') . ($min > 0 && $min !== $max ? " ({$min}–{$max} business days)" : '')
                : null,
        ], $result['serviceable'] ? 200 : 422);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable'],
            'category.*' => ['string', 'max:191'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'sort' => ['nullable', 'in:' . implode(',', array_keys(StoreCatalog::SORTS))],
            'in_stock' => ['nullable', 'boolean'],
        ]);

        // Older links used ?search=; keep them working.
        $validated['q'] = $validated['q'] ?? $request->string('search')->limit(100)->toString();
        $validated['category'] = array_values(array_filter((array) ($validated['category'] ?? [])));
        $validated['sort'] = $validated['sort'] ?? 'recommended';

        return $validated;
    }
}
