<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pooja;
use App\Models\PoojaCategory;
use App\Models\PoojaWishlistItem;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\PujariTempleAssignment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PoojaController extends Controller
{
    /** Sort options of the Poojas page: query value => label. */
    public const SORTS = [
        'recommended' => 'Recommended',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'rating' => 'Highest Rated',
        'popular' => 'Most Popular',
    ];

    /** Occasion filters; a pooja matches when its name, descriptions or benefits mention the word. */
    public const OCCASIONS = ['Health', 'Prosperity', 'Success', 'Peace', 'Marriage', 'Education', 'House Warming', 'Birthday'];

    /**
     * /poojas: every filter, the sort and the paging run on the server, so they
     * work across all pages (the old in-browser script only saw the current page).
     */
    public function index(Request $request): View
    {
        // Only reviews a moderator published in admin > Reviews count towards the stars.
        $publishedReviews = fn ($query) => $query
            ->where('customer_visible', true)
            ->whereNotNull('published_at')
            ->whereNull('hidden_at')
            ->whereIn('status', ['approved', 'published']);

        $all = Pooja::query()
            ->with(['category', 'media', 'pricing.currency', 'templePoojas.temple', 'detail'])
            ->withAvg(['reviews as reviews_avg_rating' => $publishedReviews], 'rating')
            ->withCount(['reviews as reviews_count' => $publishedReviews, 'bookings'])
            ->where('is_active', true)
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $locations = $all
            ->flatMap(fn (Pooja $pooja) => $this->activeTempleNames($pooja))
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Read the filters.
        $search = mb_strtolower(trim((string) $request->input('search', '')));
        $selectedCategories = $this->stringList($request->input('category'));
        $selectedOccasions = array_values(array_intersect(self::OCCASIONS, $this->stringList($request->input('occasion'))));
        $location = trim((string) $request->input('location', ''));
        $min = is_numeric($request->input('min')) ? max(0, (float) $request->input('min')) : null;
        $max = is_numeric($request->input('max')) ? max(0, (float) $request->input('max')) : null;
        $sort = array_key_exists((string) $request->input('sort'), self::SORTS) ? (string) $request->input('sort') : 'recommended';

        // Poojas this customer saved with the heart; ?saved=1 lists only those.
        $savedIds = $request->user()
            ? PoojaWishlistItem::query()->where('user_id', $request->user()->id)->pluck('pooja_id')->map(fn ($id) => (int) $id)->all()
            : [];
        $showSaved = $request->boolean('saved') && $request->user();

        $filtered = $all->filter(function (Pooja $pooja) use ($search, $selectedCategories, $selectedOccasions, $location, $min, $max, $showSaved, $savedIds) {
            $text = mb_strtolower(implode(' ', [
                $pooja->name, $pooja->short_description, $pooja->description, $pooja->category?->name,
                is_array($pooja->detail?->benefits) ? implode(' ', $pooja->detail->benefits) : (string) $pooja->detail?->benefits,
            ]));

            if ($search !== '' && ! str_contains($text, $search)) {
                return false;
            }
            if ($selectedCategories && ! in_array((string) $pooja->category?->slug, $selectedCategories, true)) {
                return false;
            }
            if ($selectedOccasions && ! collect($selectedOccasions)->contains(fn ($occasion) => str_contains($text, mb_strtolower($occasion)))) {
                return false;
            }
            if ($location !== '' && ! in_array(mb_strtolower($location), array_map('mb_strtolower', $this->activeTempleNames($pooja)), true)) {
                return false;
            }
            if ($min !== null || $max !== null) {
                $price = $this->effectivePrice($pooja);
                if ($price === null || ($min !== null && $price < $min) || ($max !== null && $max > 0 && $price > $max)) {
                    return false;
                }
            }
            if ($showSaved && ! in_array((int) $pooja->id, $savedIds, true)) {
                return false;
            }

            return true;
        });

        // Sort (stable: ties keep the recommended order from the query).
        $priceKey = fn (Pooja $p, float $missing) => $this->effectivePrice($p) ?? $missing;
        $filtered = match ($sort) {
            'price_asc' => $filtered->sortBy(fn (Pooja $p) => $priceKey($p, PHP_FLOAT_MAX)),
            'price_desc' => $filtered->sortByDesc(fn (Pooja $p) => $priceKey($p, -1)),
            'rating' => $filtered->sortBy([
                fn (Pooja $a, Pooja $b) => (float) $b->reviews_avg_rating <=> (float) $a->reviews_avg_rating,
                fn (Pooja $a, Pooja $b) => (int) $b->reviews_count <=> (int) $a->reviews_count,
            ]),
            'popular' => $filtered->sortBy([
                fn (Pooja $a, Pooja $b) => (int) $b->bookings_count <=> (int) $a->bookings_count,
                fn (Pooja $a, Pooja $b) => (int) $b->reviews_count <=> (int) $a->reviews_count,
            ]),
            default => $filtered,
        };
        $filtered = $filtered->values();

        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $poojas = new LengthAwarePaginator(
            $filtered->slice(($currentPage - 1) * $perPage, $perPage)->map(fn (Pooja $pooja) => $this->poojaCardData($pooja))->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $categories = PoojaCategory::query()
            ->where('is_active', true)
            ->withCount(['poojas' => function ($query) {
                $query->where('is_active', true)->where('status', 'active');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (PoojaCategory $category) => [
                'icon' => $this->categoryIcon($category->slug),
                'name' => $category->name,
                'count' => (int) $category->poojas_count,
                'slug' => $category->slug,
            ]);

        $categories->prepend([
            'icon' => 'bi-flower1',
            'name' => 'All Poojas',
            'count' => $all->count(),
            'slug' => null,
        ]);

        return view('frontend.poojas.index', [
            'poojas' => $poojas,
            'categories' => $categories,
            'occasions' => self::OCCASIONS,
            'locations' => $locations,
            'sorts' => self::SORTS,
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'category' => $selectedCategories,
                'occasion' => $selectedOccasions,
                'location' => $location,
                'min' => $min,
                'max' => $max,
                'sort' => $sort,
            ],
            'savedIds' => $savedIds,
            'showSaved' => (bool) $showSaved,
        ]);
    }

    /** Names of the temples that offer this pooja right now. */
    private function activeTempleNames(Pooja $pooja): array
    {
        return $pooja->templePoojas
            ->where('status', 'active')
            ->map(fn ($tp) => $tp->temple?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** The price a customer pays from (after the discount), or null when no price is set. */
    private function effectivePrice(Pooja $pooja): ?float
    {
        $pricing = $this->pricingData($pooja);
        if ($pricing['amount'] === null) {
            return null;
        }

        return $pricing['has_discount'] ? (float) $pricing['discount_price'] : (float) $pricing['amount'];
    }

    /** ?category=a&category[]=b → ['a', 'b'] (trimmed, no blanks). */
    private function stringList(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim($v))
            ->unique()
            ->values()
            ->all();
    }

    public function categories(): View
    {
        $categories = PoojaCategory::query()
            ->where('is_active', true)
            ->withCount(['poojas' => function ($query) {
                $query->where('is_active', true)->where('status', 'active');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (PoojaCategory $category) => [
                'icon' => $this->categoryIcon($category->slug),
                'name' => $category->name,
                'description' => $category->description,
                'count' => $category->poojas_count . ' Poojas',
                'slug' => $category->slug,
            ]);

        return view('frontend.poojas.categories', compact('categories'));
    }

    public function category(string $slug, Request $request): View
    {
        $category = PoojaCategory::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $poojas = Pooja::query()
            ->with(['category', 'media', 'pricing.currency'])
            ->where('pooja_category_id', $category->id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->string('search'));

                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('short_description', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Pooja $pooja) => $this->poojaCardData($pooja));

        return view('frontend.poojas.category', [
            'category' => $category,
            'categoryName' => $category->name,
            'poojas' => $poojas,
        ]);
    }

    public function show(string $slug): View
    {
        $poojaModel = Pooja::query()
            ->with([
                'category',
                'detail',
                'gods',
                'media',
                'requirements',
                'extras.options.currency',
                'pricing.currency',
                'templePoojas.temple.profile',
                'templePoojas.pricing.currency',
				'reviews' => function ($query) {
				$query->where('status', 'published')
				->where('customer_visible', true)
				->whereNotNull('published_at');
				},
            ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail();

        $pooja = $this->poojaDetailData($poojaModel);

        $relatedPoojas = Pooja::query()
            ->with(['category', 'media', 'pricing.currency'])
            ->where('id', '!=', $poojaModel->id)
            ->where('pooja_category_id', $poojaModel->pooja_category_id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(3)
            ->get()
            ->map(fn (Pooja $related) => [
                'image' => $this->imagePath($related),
                'name' => $related->name,
                'description' => $related->short_description ?: $related->description ?: 'Traditional devotional service.',
                'price' => $this->pricingData($related)['amount'],
				'discount_price' => $this->pricingData($related)['discount_price'],
				'currency_symbol' => $this->pricingData($related)['currency_symbol'],
				'has_discount' => $this->pricingData($related)['has_discount'],
                'rating' => '—',
                'slug' => $related->slug,
            ])->all();

        return view('frontend.poojas.show', compact('pooja', 'relatedPoojas'));
    }

    private function poojaCardData(Pooja $pooja): array
    {
        $temple = $pooja->templePoojas
            ->where('status', 'active')
            ->map(fn ($tp) => $tp->temple)
            ->filter()
            ->first();
		
		$pricing = $this->pricingData($pooja);

        return [
            'id' => (int) $pooja->id,
            'slug' => $pooja->slug,
            'name' => $pooja->name,
            'image' => $this->imagePath($pooja),
            'category' => $pooja->category?->name ?? 'Pooja',
            'description' => $pooja->short_description ?: $pooja->description ?: 'Traditional devotional service.',
            'duration' => $pooja->duration_minutes ? $pooja->duration_minutes . ' Mins' : 'As per ritual',
			'rating' => $pooja->reviews_count > 0
			? number_format((float) $pooja->reviews_avg_rating, 1)
			: '—',
			'reviews' => (string) ($pooja->reviews_count ?? 0),
            'price' => $pricing['amount'],
			'discount_price' => $pricing['discount_price'],
			'currency_symbol' => $pricing['currency_symbol'],
			'has_discount' => $pricing['has_discount'],
            'location' => $temple?->name ?? 'Multiple locations',
            'featured' => (bool) $pooja->is_featured,
        ];
    }

    private function poojaDetailData(Pooja $pooja): array
    {		
        $temple = $pooja->templePoojas
            ->where('status', 'active')
            ->map(fn ($tp) => $tp->temple)
            ->filter()
            ->first();

        $mode = $pooja->templePoojas
            ->where('status', 'active')
            ->pluck('service_mode')
            ->filter()
            ->unique()
            ->implode(' / ');

        $assignment = $temple
            ? PujariTempleAssignment::query()
                ->with('pujariProfile')
                ->where('temple_id', $temple->id)
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('ended_at')->orWhere('ended_at', '>=', now());
                })
                ->whereHas('pujariProfile', function ($query) {
                    $query->where('is_active', true)->where('verification_status', 'approved');
                })
                ->orderBy('assigned_at')
                ->first()
            : null;

        $priestProfile = $assignment?->pujariProfile;
        $priest = $priestProfile ? [
            'name' => $priestProfile->display_name,
            'image' => null,
            'experience' => $priestProfile->experience_years ? $priestProfile->experience_years . '+ Years' : 'Experience not specified',
            'speciality' => 'Vedic Rituals',
            'rating' => '—',
            'slug' => $priestProfile->pujari_number ?: $priestProfile->display_name,
        ] : null;
		
		$pricing = $this->pricingData($pooja);

        return [
            'slug' => $pooja->slug,
            'name' => $pooja->name,
            'category' => $pooja->category?->name ?? 'Pooja',
            'image' => $this->imagePath($pooja),
            'gallery' => $this->galleryImagePaths($pooja),
            'short_description' => $pooja->short_description ?: '',
            'description' => $pooja->description ?: $pooja->short_description ?: '',
			'rating' => $pooja->reviews->isNotEmpty()
			? number_format((float) $pooja->reviews->avg('rating'), 1)
			: '—',
			'reviews' => (string) $pooja->reviews->count(),
            'duration' => $pooja->duration_minutes ? $pooja->duration_minutes . ' Mins' : 'As per ritual',
            'starting_price' => $pricing['amount'],
			'discount_price' => $pricing['discount_price'],
			'currency_symbol' => $pricing['currency_symbol'],
			'has_discount' => $pricing['has_discount'],
            'location' => $temple?->name ?? 'Multiple locations',
            'language' => 'As per selected service',
            'mode' => $mode ?: 'As per selected service',
            'priest' => $priest,
        ];
    }

    private function pricingData(Pooja $pooja): array
	{
    $price = $pooja->pricing
        ->where('is_active', true)
        ->sortByDesc('is_default')
        ->first();

    if (!$price) {
        return [
            'amount' => null,
            'discount_amount' => null,
            'discount_price' => null,
            'currency_symbol' => '',
            'has_discount' => false,
        ];
    }

    $amount = (float) $price->amount;
    $discountAmount = (float) $price->discount_amount;
	$finalPrice = $amount - $discountAmount;

    return [
        'amount' => $amount,
		'discount_amount' => $discountAmount,
		'discount_price' => $finalPrice,
		'currency_symbol' => $price->currency?->symbol ?? '',
		'has_discount' => $discountAmount > 0 && $discountAmount < $amount,
    ];
	}

    /**
     * Return a public-relative path for an admin-uploaded pooja image.
     * Admin uploads are stored in public/images/poojas.
     */
    private function normalizePoojaImagePath(?string $storedPath): ?string
    {
        $path = trim(str_replace('\\', '/', (string) $storedPath));
        if ($path === '') {
            return null;
        }

        // Handle URLs or absolute paths by using their filename; pooja media
        // managed by the admin panel is stored in public/images/poojas.
        $path = preg_replace('#^https?://[^/]+/#i', '', $path) ?? $path;
        $path = ltrim($path, '/');
        $path = preg_replace('#^(?:public/)+#', '', $path) ?? $path;

        if (str_starts_with($path, 'images/poojas/')) {
            $relativePath = $path;
        } elseif (str_starts_with($path, 'poojas/')) {
            $relativePath = 'images/' . $path;
        } else {
            // Legacy records may store only the uploaded filename or a path
            // rooted in another directory. Use the basename in the known
            // admin upload folder rather than generating a broken URL.
            $relativePath = 'images/poojas/' . basename($path);
        }

        return 'https://admin.poojago.com/' . $relativePath;
    }

    private function galleryImagePaths(Pooja $pooja): array
    {
        return $pooja->media
            ->where('is_active', true)
            ->sortBy('sort_order')
            ->sortByDesc('is_featured')
            ->map(fn ($media) => $this->normalizePoojaImagePath($media->file_path))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function imagePath(Pooja $pooja): string
    {
        $gallery = $this->galleryImagePaths($pooja);
        if (!empty($gallery)) {
            return $gallery[0];
        }

        // Known fallback from the deployed admin upload folder.
        $fallback = 'images/poojas/pooja_6_primary_1792339607.jpg';
        return is_file(public_path($fallback)) ? $fallback : '';
    }

    private function categoryIcon(string $slug): string
    {
        return match (true) {
            str_contains($slug, 'festival') => 'bi-stars',
            str_contains($slug, 'ganap') || str_contains($slug, 'vinay') => 'bi-flower1',
            str_contains($slug, 'lakshmi') || str_contains($slug, 'prosper') => 'bi-coin',
            str_contains($slug, 'shiva') || str_contains($slug, 'rudra') => 'bi-moon-stars',
            str_contains($slug, 'vishnu') => 'bi-brightness-high',
            str_contains($slug, 'navagraha') => 'bi-circle-half',
            str_contains($slug, 'homam') || str_contains($slug, 'havan') => 'bi-fire',
            str_contains($slug, 'marriage') || str_contains($slug, 'family') => 'bi-people',
            str_contains($slug, 'health') || str_contains($slug, 'wellbeing') => 'bi-heart-pulse',
            str_contains($slug, 'special') => 'bi-gift',
            str_contains($slug, 'daily') => 'bi-sunrise',
            default => 'bi-flower1',
        };
    }
}
