<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pooja;
use App\Models\PoojaCategory;
use App\Models\PoojaPricing;
use App\Models\PoojaWishlistItem;
use App\Models\BookingSlot;
use App\Models\Review;
use App\Models\Tax;
use App\Services\Booking\BookingAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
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

    /**
     * Pooja details page (/poojas/{slug}): gallery, packages, availability check,
     * published reviews, wishlist heart and related poojas.
     */
    public function show(Request $request, string $slug): View|RedirectResponse
    {
        // Old link to a pooja whose address changed (admin added "-1" etc.): send it to the new one.
        if ($renamed = Pooja::renamedSlug($slug)) {
            return redirect()->route('pooja.show', ['slug' => $renamed], 301);
        }

        $poojaModel = Pooja::query()
            ->with([
                'category',
                'detail',
                'media',
                'requirements' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                'pricing.currency',
                'templePoojas.temple',
            ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail();

        $user = $request->user();
        $customerProfileId = $user?->customerProfile?->id;

        // Published reviews only (same rule as the stars on the Poojas page).
        $reviewsQuery = fn () => $poojaModel->reviews()->where(self::publishedReviewScope());
        $ratingCounts = $reviewsQuery()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->map(fn ($n) => (int) $n);
        $reviewTotal = (int) $ratingCounts->sum();
        $ratingAverage = $reviewTotal > 0
            ? round($ratingCounts->map(fn ($n, $stars) => $n * (int) $stars)->sum() / $reviewTotal, 1)
            : 0.0;

        $reviews = $reviewsQuery()
            ->with('customerProfile.user:id,name')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(20)
            ->get()
            ->map(fn (Review $review) => [
                'name' => $this->reviewerName($review->customerProfile?->user?->name),
                'initial' => mb_strtoupper(mb_substr($this->reviewerName($review->customerProfile?->user?->name), 0, 1)),
                'rating' => (int) $review->rating,
                'title' => $review->title,
                'text' => $review->review_text,
                'date' => ($review->published_at ?? $review->submitted_at ?? $review->created_at)?->timezone('Asia/Kolkata')->format('d M Y'),
                'date_iso' => ($review->published_at ?? $review->submitted_at ?? $review->created_at)?->timezone('Asia/Kolkata')->toDateString(),
                'verified' => (bool) $review->is_verified,
            ])
            ->all();

        $alreadyReviewed = $customerProfileId
            ? $poojaModel->reviews()->where('customer_profile_id', $customerProfileId)->exists()
            : false;

        $isSaved = $user
            ? PoojaWishlistItem::query()->where('user_id', $user->id)->where('pooja_id', $poojaModel->id)->exists()
            : false;

        $pooja = $this->poojaDetailData($poojaModel);
        $pooja['rating'] = $ratingAverage;
        $pooja['reviews'] = $reviewTotal;
        $pooja['next_slot_date'] = $this->nextSlotDate($poojaModel->id);

        return view('frontend.poojas.show', [
            'pooja' => $pooja,
            'reviews' => $reviews,
            'ratingCounts' => $ratingCounts->all(),
            'alreadyReviewed' => $alreadyReviewed,
            'hasCustomerProfile' => (bool) $customerProfileId,
            'isSaved' => $isSaved,
            'relatedPoojas' => $this->relatedPoojas($poojaModel, $user?->id),
            'taxNote' => $this->poojaTaxNote(),
        ]);
    }

    /**
     * Free time slots of a pooja on one date, for the "Check availability" box
     * on the details page. Public and read-only (same slots the booking page shows).
     */
    public function availability(Request $request, string $slug, BookingAvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . BookingAvailabilityService::today()->toDateString(), 'before_or_equal:' . BookingAvailabilityService::today()->addYear()->toDateString()],
        ]);

        $pooja = Pooja::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail(['id', 'slug']);

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], BookingAvailabilityService::TIMEZONE)->startOfDay();

        $slots = $availability->slotsForDate($pooja->id, $date)
            ->map(fn (BookingSlot $slot) => [
                'time' => Carbon::parse($slot->start_time)->format('h:i A'),
                'end' => $slot->end_time ? Carbon::parse($slot->end_time)->format('h:i A') : null,
                'left' => $availability->remainingCapacity($slot),
            ])
            ->values();

        $nextDate = $slots->isEmpty() ? $this->nextSlotDate($pooja->id, $date->copy()->addDay()) : null;

        return response()->json([
            'date' => $date->toDateString(),
            'date_label' => $date->format('D, d M Y'),
            'slots' => $slots,
            'next_date' => $nextDate,
            'next_date_label' => $nextDate ? Carbon::parse($nextDate)->format('D, d M Y') : null,
            'book_url' => route('pooja.book', ['slug' => $pooja->slug, 'date' => $date->toDateString()]),
        ]);
    }

    /** Reviews a moderator published in admin > Reviews. */
    public static function publishedReviewScope(): \Closure
    {
        return fn ($query) => $query
            ->where('customer_visible', true)
            ->whereNotNull('published_at')
            ->whereNull('hidden_at')
            ->whereIn('status', ['approved', 'published']);
    }

    /** "Ravi Kumar" -> "Ravi K." so full names of customers are not shown publicly. */
    private function reviewerName(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! $parts) {
            return 'Devotee';
        }

        $first = mb_convert_case($parts[0], MB_CASE_TITLE);

        return count($parts) > 1 ? $first . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : $first;
    }

    /**
     * First date (from $from, default today) that still has a bookable slot,
     * looking at most 60 days ahead and checking at most 8 candidate dates.
     */
    private function nextSlotDate(int $poojaId, ?Carbon $from = null): ?string
    {
        $availability = app(BookingAvailabilityService::class);
        $from = ($from ?? BookingAvailabilityService::today())->copy()->startOfDay();

        // One query for the candidate dates, then the exact check (locks, past times) on the first few.
        foreach (array_slice($availability->datesWithSlots($poojaId, $from, $from->copy()->addDays(60)), 0, 8) as $candidate) {
            if ($availability->slotsForDate($poojaId, Carbon::parse($candidate, BookingAvailabilityService::TIMEZONE))->isNotEmpty()) {
                return $candidate;
            }
        }

        return null;
    }

    /** Taxes added at checkout for poojas (admin > Taxes), as a short line under the price. */
    private function poojaTaxNote(): string
    {
        try {
            $hasTax = Tax::query()
                ->where('is_active', true)
                ->whereHas('modules', fn ($query) => $query->where('module', 'poojas')->where('is_enabled', true))
                ->exists();
        } catch (\Throwable) {
            $hasTax = false;
        }

        return $hasTax ? 'Applicable taxes added at checkout' : 'Inclusive of all taxes';
    }

    /** Up to 4 poojas for "You May Also Like": same category first, then featured ones. */
    private function relatedPoojas(Pooja $pooja, ?int $userId): array
    {
        $base = fn () => Pooja::query()
            ->with(['category', 'media', 'pricing.currency', 'templePoojas.temple'])
            ->withAvg(['reviews as reviews_avg_rating' => self::publishedReviewScope()], 'rating')
            ->withCount(['reviews as reviews_count' => self::publishedReviewScope()])
            ->where('id', '!=', $pooja->id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name');

        $related = $pooja->pooja_category_id
            ? $base()->where('pooja_category_id', $pooja->pooja_category_id)->limit(4)->get()
            : collect();

        if ($related->count() < 4) {
            $related = $related->concat(
                $base()->whereNotIn('id', $related->pluck('id'))->limit(4 - $related->count())->get()
            );
        }

        $savedIds = $userId
            ? PoojaWishlistItem::query()->where('user_id', $userId)->whereIn('pooja_id', $related->pluck('id'))->pluck('pooja_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return $related
            ->map(fn (Pooja $item) => $this->poojaCardData($item) + ['saved' => in_array((int) $item->id, $savedIds, true)])
            ->values()
            ->all();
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
        $activeTemplePoojas = $pooja->templePoojas->where('status', 'active');

        $modes = $activeTemplePoojas
            ->pluck('service_mode')
            ->filter()
            ->unique()
            ->map(fn ($mode) => match (strtolower((string) $mode)) {
                'offline', 'temple' => 'At the temple',
                'online', 'virtual' => 'Online',
                'home', 'at_home' => 'At your home',
                'hybrid' => 'Temple or online',
                default => Str::headline((string) $mode),
            })
            ->values()
            ->all();

        $tiers = $this->bookablePricing($pooja);
        $defaultTier = $tiers[0] ?? null;
        $detail = $pooja->detail;
        $images = $this->galleryImagePaths($pooja) ?: array_filter([$this->imagePath($pooja)]);

        return [
            'id' => (int) $pooja->id,
            'slug' => $pooja->slug,
            'code' => $pooja->pooja_code,
            'name' => $pooja->name,
            'category' => $pooja->category?->name ?? 'Pooja',
            'category_slug' => $pooja->category?->slug,
            'featured' => (bool) $pooja->is_featured,
            'images' => array_values($images),
            'short_description' => trim((string) $pooja->short_description),
            'description' => trim((string) ($pooja->description ?: $pooja->short_description)),
            'duration' => $pooja->duration_minutes ? $this->durationLabel((int) $pooja->duration_minutes) : null,
            'duration_minutes' => $pooja->duration_minutes ? (int) $pooja->duration_minutes : null,
            'tiers' => $tiers,
            'default_tier' => $defaultTier,
            'currency_symbol' => $defaultTier['currency_symbol'] ?? '₹',
            'temples' => $this->activeTempleNames($pooja),
            'modes' => $modes,
            'live_available' => $activeTemplePoojas->contains(fn ($tp) => (bool) $tp->live_available),
            'recording_available' => $activeTemplePoojas->contains(fn ($tp) => (bool) $tp->recording_available),
            'prasadam_available' => $activeTemplePoojas->contains(fn ($tp) => (bool) $tp->prasadam_available),
            'benefits' => $this->textLines($detail?->benefits ?? $detail?->getAttribute('significance')),
            'procedure' => $this->textLines($detail?->procedure),
            'instructions' => trim((string) ($detail?->special_instructions ?? $detail?->getAttribute('instructions'))),
            'samagri' => $this->samagriList($pooja),
        ];
    }

    /**
     * Packages the booking page offers (active, in their date window, INR),
     * default first, each with its payable price.
     */
    private function bookablePricing(Pooja $pooja): array
    {
        return $pooja->pricing
            ->filter(fn ($price) => $price->is_active
                && (! $price->effective_from || $price->effective_from <= now())
                && (! $price->effective_until || $price->effective_until >= now())
                && (! $price->currency || strtoupper((string) $price->currency->code) === 'INR'))
            ->sortBy([
                fn ($a, $b) => (int) $b->is_default <=> (int) $a->is_default,
                fn ($a, $b) => (float) $a->amount <=> (float) $b->amount,
            ])
            ->map(function ($price) {
                $amount = (float) $price->amount;
                $discount = (float) $price->discount_amount;
                $hasDiscount = $discount > 0 && $discount < $amount;
                $final = $hasDiscount ? $amount - $discount : $amount;

                return [
                    'id' => (int) $price->id,
                    'title' => PoojaPricing::titleFor($price->pricing_type),
                    'description' => trim((string) $price->description),
                    'includes_samagri' => (bool) $price->includes_samagri,
                    'amount' => $amount,
                    'final' => $final,
                    'has_discount' => $hasDiscount,
                    'saving' => $hasDiscount ? $discount : 0.0,
                    'percent' => $hasDiscount && $amount > 0 ? (int) round($discount / $amount * 100) : 0,
                    'currency_symbol' => $price->currency?->symbol ?: '₹',
                ];
            })
            ->values()
            ->all();
    }

    /** 45 -> "45 mins", 90 -> "1 hr 30 mins", 120 -> "2 hrs". */
    private function durationLabel(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' mins';
        }
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours . ' ' . Str::plural('hr', $hours) . ($rest ? ' ' . $rest . ' mins' : '');
    }

    /** Admin text with one item per line (or a JSON list) -> clean list without bullets or numbering. */
    private function textLines(mixed $value): array
    {
        if (is_string($value) && str_starts_with(trim($value), '[')) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : $value;
        }

        $lines = is_array($value) ? $value : preg_split('/\r\n|\r|\n/', (string) $value);

        return collect($lines)
            ->map(fn ($line) => trim(preg_replace('/^\s*(?:[-*•·]+|\d+[.)]|step\s*\d+\s*[:.-])\s*/iu', '', (string) $line)))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();
    }

    /** Samagri checklist from pooja_requirements, or the older samagri_list detail column if a site still has one. */
    private function samagriList(Pooja $pooja): array
    {
        $items = $pooja->requirements
            ->map(function ($item) {
                $quantity = $item->quantity !== null && (float) $item->quantity > 0
                    ? rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') . ($item->unit ? ' ' . $item->unit : '')
                    : null;

                return [
                    'name' => trim((string) $item->name),
                    'quantity' => $quantity,
                    'optional' => (bool) $item->is_optional,
                ];
            })
            ->filter(fn ($item) => $item['name'] !== '')
            ->values()
            ->all();

        if ($items) {
            return $items;
        }

        return array_map(
            fn ($name) => ['name' => $name, 'quantity' => null, 'optional' => false],
            $this->textLines($pooja->detail?->getAttribute('samagri_list'))
        );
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

    /** Main photo of a pooja (absolute URL), also used by the booking page. */
    public function imagePath(Pooja $pooja): string
    {
        $gallery = $this->galleryImagePaths($pooja);
        if (!empty($gallery)) {
            return $gallery[0];
        }

        // Known fallback from the deployed admin upload folder.
        $fallback = 'images/poojas/pooja_6_primary_1792339607.jpg';
        return is_file(public_path($fallback)) ? asset($fallback) : '';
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
