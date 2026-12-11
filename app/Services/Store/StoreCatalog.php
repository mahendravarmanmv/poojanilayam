<?php

namespace App\Services\Store;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Read side of the Store: product queries, filtering, sorting and the arrays the views render.
 */
class StoreCatalog
{
    public const SORTS = [
        'recommended' => 'Recommended',
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'rating' => 'Top rated',
        'discount' => 'Biggest savings',
    ];

    public const PER_PAGE = 12;

    public function __construct(
        private readonly StorePricing $pricing,
        private readonly StoreInventory $inventory,
        private readonly StoreSettings $settings,
    ) {
    }

    public function baseQuery(): Builder
    {
        $published = fn (Builder $query) => $query->where('customer_visible', true)
            ->whereNotNull('published_at')
            ->whereNull('hidden_at')
            ->whereIn('status', ['approved', 'published']);

        return Product::query()
            ->where('active', true)
            ->whereHas('category', fn (Builder $q) => $q->where('active', true))
            ->with([
                'category',
                'images' => fn ($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('id'),
                'prices' => fn ($query) => $query->where('active', true)->with('currency'),
                'inventories' => fn ($query) => $query->where('active', true),
            ])
            ->withAvg(['reviews as published_rating' => $published], 'rating')
            ->withCount(['reviews as published_reviews_count' => $published]);
    }

    /**
     * @param  array{q?:string, category?:string, min?:mixed, max?:mixed, sort?:string, in_stock?:mixed, rating?:mixed}  $filters
     */
    public function search(array $filters, int $page = 1, ?ProductCategory $scope = null): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if ($scope) {
            $query->whereIn('product_category_id', $this->categoryIds($scope));
        }

        $categorySlugs = array_filter((array) ($filters['category'] ?? []));
        if ($categorySlugs) {
            $ids = ProductCategory::query()->where('active', true)->whereIn('slug', $categorySlugs)->get()
                ->flatMap(fn (ProductCategory $category) => $this->categoryIds($category))->unique()->all();
            $query->whereIn('product_category_id', $ids ?: [0]);
        }

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like)));
        }

        // Prices depend on sale dates and currencies, so they are resolved through StorePricing
        // (the same rules the cart uses) rather than in SQL.
        $cards = $query->get()->map(fn (Product $product) => $this->card($product));

        $min = is_numeric($filters['min'] ?? null) ? (float) $filters['min'] : null;
        $max = is_numeric($filters['max'] ?? null) ? (float) $filters['max'] : null;
        $rating = is_numeric($filters['rating'] ?? null) ? (float) $filters['rating'] : null;
        $inStock = filter_var($filters['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $cards = $cards->filter(fn (array $card) => $card['price_available']
            && ($min === null || $card['price'] >= $min)
            && ($max === null || $card['price'] <= $max)
            && ($rating === null || $card['rating'] >= $rating)
            && (! $inStock || $card['in_stock']));

        $cards = $this->sort($cards, (string) ($filters['sort'] ?? 'recommended'))->values();

        $page = max(1, $page);

        return new LengthAwarePaginator(
            $cards->forPage($page, self::PER_PAGE)->values(),
            $cards->count(),
            self::PER_PAGE,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public function sort(Collection $cards, string $sort): Collection
    {
        return match ($sort) {
            'price_asc' => $cards->sortBy([['price', 'asc'], ['name', 'asc']]),
            'price_desc' => $cards->sortBy([['price', 'desc'], ['name', 'asc']]),
            'newest' => $cards->sortByDesc('id'),
            'rating' => $cards->sortBy([['rating', 'desc'], ['reviews', 'desc'], ['name', 'asc']]),
            'discount' => $cards->sortBy([['discount_percent', 'desc'], ['name', 'asc']]),
            default => $cards->sortBy([['in_stock', 'desc'], ['featured', 'desc'], ['sort_order', 'asc'], ['name', 'asc']]),
        };
    }

    /** Active root categories with their active product counts (children included). */
    public function navigationCategories(): Collection
    {
        $categories = ProductCategory::query()->where('active', true)->orderByDesc('featured')->orderBy('sort_order')->orderBy('name')->get();
        $counts = Product::query()->where('active', true)->selectRaw('product_category_id, COUNT(*) as aggregate')->groupBy('product_category_id')->pluck('aggregate', 'product_category_id');

        return $categories->whereNull('parent_id')->map(function (ProductCategory $category) use ($categories, $counts) {
            $ids = $categories->where('parent_id', $category->id)->pluck('id')->push($category->id);

            return $this->categoryCard($category, (int) $ids->sum(fn ($id) => $counts[$id] ?? 0));
        })->values();
    }

    public function categoryCard(ProductCategory $category, ?int $count = null): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description ?? '',
            'image' => $category->image_path,
            'count' => (int) ($count ?? $category->active_products_count ?? 0),
            'icon' => $this->categoryIcon($category->name),
            'icon_image' => $category->image_path ?: $this->categoryIconImage($category->name),
            'url' => route('store.category', $category->slug),
        ];
    }

    public function categoryIds(ProductCategory $category): array
    {
        return ProductCategory::query()->where('active', true)->where('parent_id', $category->id)->pluck('id')->push($category->id)->all();
    }

    public function card(Product $product): array
    {
        $price = $this->pricing->priceDetails($product);
        $status = $this->inventory->status($product, $this->settings->lowStockThreshold());
        $available = $this->inventory->available($product);
        $image = $product->images->first();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => route('store.product', $product->slug),
            'sku' => $product->sku,
            'brand' => $product->brand,
            'category' => $product->category?->name ?? 'Devotional Products',
            'category_slug' => $product->category?->slug,
            'description' => $product->short_description ?? '',
            'price' => $price['amount'],
            'compare_at' => $price['compare_at'],
            'discount_percent' => $price['discount_percent'],
            'currency_symbol' => $price['symbol'],
            'price_available' => $price['available'],
            'rating' => $product->published_rating !== null ? round((float) $product->published_rating, 1) : 0.0,
            'reviews' => (int) ($product->published_reviews_count ?? 0),
            'image' => $image?->file_path,
            'image_alt' => $image?->alt_text ?: $product->name,
            'featured' => (bool) $product->featured,
            'sort_order' => (int) $product->sort_order,
            'badge' => $this->badge($product, $price, $status),
            'stock_status' => $status,
            'in_stock' => $status !== 'out_of_stock',
            'available' => $available,
            'max_quantity' => min($available ?? PHP_INT_MAX, $this->settings->maxQuantityPerItem()),
            'stock_text' => match ($status) {
                'out_of_stock' => 'Out of stock',
                'low_stock' => "Only {$available} left",
                default => 'In stock',
            },
        ];
    }

    public function detail(Product $product): array
    {
        $card = $this->card($product);
        $tax = $this->pricing->taxFor($product);

        return $card + [
            'description_html' => $this->safeDescription($product->description),
            'images' => $product->images->map(fn ($image) => ['path' => $image->file_path, 'alt' => $image->alt_text ?: $product->name])->values()->all(),
            'unit' => $product->unit,
            'weight' => $product->weight ? rtrim(rtrim((string) $product->weight, '0'), '.') . ' ' . ($product->weight_unit ?: '') : null,
            'is_digital' => (bool) $product->is_digital,
            'tax_rate' => (float) $tax['rate'],
            'tax_inclusive' => (bool) $tax['inclusive'],
            'tax_names' => collect($tax['lines'])->pluck('name')->implode(', '),
        ];
    }

    private function badge(Product $product, array $price, string $status): ?string
    {
        return match (true) {
            $status === 'out_of_stock' => 'Sold out',
            $product->featured => 'Best Seller',
            $price['discount_percent'] >= 5 => $price['discount_percent'] . '% off',
            $product->created_at && $product->created_at->gt(now()->subDays(30)) => 'New',
            default => null,
        };
    }

    /** Descriptions are typed by admins as plain text; keep line breaks, never render raw HTML. */
    private function safeDescription(?string $text): string
    {
        $text = trim(strip_tags((string) $text));
        if ($text === '') {
            return '';
        }

        return collect(preg_split("/\R{2,}/", $text))
            ->map(fn ($paragraph) => '<p>' . nl2br(e(trim($paragraph))) . '</p>')
            ->implode('');
    }

    /** Round illustrated icons shipped in public/images/icons; null falls back to the Bootstrap icon. */
    private function categoryIconImage(string $name): ?string
    {
        $name = Str::lower($name);

        return match (true) {
            Str::contains($name, ['idol', 'murti']) => 'images/icons/idol-icon.webp',
            Str::contains($name, ['book', 'guide']) => 'images/icons/books-icon.webp',
            Str::contains($name, ['kit']) => 'images/icons/pooja-kits-icon.webp',
            Str::contains($name, ['samagri', 'kumkum']) => 'images/icons/samagri-icon.webp',
            Str::contains($name, ['decor']) => 'images/icons/home-decor.webp',
            Str::contains($name, ['diya', 'lamp', 'essential']) => 'images/icons/diya-icon.webp',
            default => null,
        };
    }

    private function categoryIcon(string $name): string
    {
        $name = Str::lower($name);

        return match (true) {
            Str::contains($name, ['idol', 'murti']) => 'bi-stars',
            Str::contains($name, ['incense', 'dhoop', 'agarbatti']) => 'bi-fire',
            Str::contains($name, ['book', 'guide']) => 'bi-book',
            Str::contains($name, ['gift']) => 'bi-gift',
            Str::contains($name, ['diya', 'lamp', 'essential']) => 'bi-brightness-high',
            Str::contains($name, ['samagri', 'kumkum']) => 'bi-flower1',
            Str::contains($name, ['kit']) => 'bi-basket',
            default => 'bi-box-seam',
        };
    }
}
