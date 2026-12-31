<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pooja;
use App\Models\Product;
use App\Models\PujariProfile;
use App\Services\Priests\PriestOffers;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Display the homepage with featured, active poojas from the catalogue.
     */
    public function index(): View
    {
        $featuredPoojas = Pooja::query()
			->with(['category', 'media', 'pricing.currency', ...PriestOffers::WITH])
			->withCount([
			'reviews as approved_reviews_count' => function ($query) {
			$query->where('status', 'published')
			->where('customer_visible', true);
			},
			])
			->withAvg([
			'reviews as approved_reviews_avg_rating' => function ($query) {
			$query->where('status', 'published')
			->where('customer_visible', true);
			},
			], 'rating')
            ->where('is_active', true)
            ->where('status', 'active')
            // Featured poojas appear first, but regular active poojas are also shown.
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(function (Pooja $pooja): array {
                $media = $pooja->media
                    ->where('is_active', true)
                    ->sortByDesc('is_featured')
                    ->sortBy('sort_order')
                    ->first();

                $image = $this->normalizePoojaImagePath($media?->file_path);

                $price = $pooja->pricing
                    ->where('is_active', true)
                    ->sortByDesc('is_default')
                    ->first();
                // Offered by priests: the lowest price among them.
                $offer = PriestOffers::tiers($pooja)[0] ?? null;

                $currencySymbol = $price?->currency?->symbol ?? '₹';

                return [
                    'slug' => $pooja->slug,
                    'name' => $pooja->name,
                    'category' => $pooja->category?->name ?? 'Pooja',
                    'description' => $pooja->short_description
                        ?: $pooja->description
                        ?: 'Discover this sacred pooja and its traditional significance.',
                    'duration' => $pooja->duration_minutes
                        ? $pooja->duration_minutes . ' Mins'
                        : 'As per ritual',
						'rating' => $pooja->approved_reviews_avg_rating !== null
						? number_format((float) $pooja->approved_reviews_avg_rating, 1)
						: '—',
						'reviews' => (int) $pooja->approved_reviews_count,
						'price' => $offer ? '₹' . number_format($offer['final'], 2) : ($price
                        ? $currencySymbol . number_format((float) $price->amount, 2)
                        : 'Contact for pricing'),
                    'image' => $image,
                ];
            })
            ->values();

        // Reuse the same public visibility rules as PriestController.
        $priests = PujariProfile::query()
            ->withAvg([
                'reviews as published_rating' => fn ($query) => $query
                    ->where('customer_visible', true)
                    ->whereNotNull('published_at')
                    ->whereNull('hidden_at')
                    ->whereIn('status', ['approved', 'published']),
            ], 'rating')
            ->withCount([
                'reviews as published_reviews_count' => fn ($query) => $query
                    ->where('customer_visible', true)
                    ->whereNotNull('published_at')
                    ->whereNull('hidden_at')
                    ->whereIn('status', ['approved', 'published']),
            ])
            ->where('is_active', true)
            ->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved')
            ->with(['user.profile', 'experiences', 'languages.language'])
            ->orderByDesc('experience_years')
            ->orderBy('display_name')
            ->limit(4)
            ->get()
            ->map(function (PujariProfile $priest): array {
                $profile = $priest->user?->profile;
                $speciality = $priest->experiences
                    ->pluck('title')
                    ->filter()
                    ->unique()
                    ->first();

                return [
                    'name' => $priest->display_name,
                    'speciality' => $speciality ?: 'Traditional Rituals',
                    'experience' => $priest->experience_years !== null
                        ? $priest->experience_years . '+ Years'
                        : 'Experience not specified',
                    'rating' => $priest->published_rating !== null
                        ? number_format((float) $priest->published_rating, 1)
                        : '—',
                    'reviews' => (int) ($priest->published_reviews_count ?? 0),
                    'languages' => $priest->languages
                        ->map(fn ($item) => $item->language?->name)
                        ->filter()
                        ->values()
                        ->all(),
                    // Same slug PriestController uses for priest.show.
                    'slug' => $priest->public_slug,
                    'image' => $profile?->profile_photo,
                ];
            })
            ->values();

        // The same published reviews as on the Store pages, counted in the products query itself.
        $publishedReviews = fn ($query) => $query->where('customer_visible', true)->whereNotNull('published_at')->whereNull('hidden_at')->whereIn('status', ['approved', 'published']);

        // Reuse the Store catalogue's product model, visibility, image and pricing rules.
        $products = Product::query()
            ->where('active', true)
            ->with([
                'category',
                'images' => fn ($query) => $query->where('active', true)->orderBy('sort_order'),
                'prices' => fn ($query) => $query->where('active', true)->with('currency'),
            ])
            ->withAvg(['reviews as published_rating' => $publishedReviews], 'rating')
            ->withCount(['reviews as published_reviews_count' => $publishedReviews])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(function (Product $product): array {
                $price = $product->prices
                    ->filter(fn ($item) => $item->currency?->is_active !== false)
                    ->sortByDesc(fn ($item) => (int) $item->is_default)
                    ->first();

                $image = $product->images->first()?->file_path;
                $image = $image ? trim(str_replace('\\\\', '/', $image)) : null;

                return [
                    'name' => $product->name,
                    'rating' => number_format((float) $product->published_rating, 1),
                    'reviews' => (int) $product->published_reviews_count,
                    'image' => $image,
                    'price' => $price
                        ? (($price->currency?->symbol ?? '') . number_format((float) $price->amount, 2))
                        : 'Price unavailable',
                ];
            })
            ->values();

        return view('frontend.home', compact('featuredPoojas', 'priests', 'products'));
    }

    /**
     * Admin-managed pooja media is stored under public/images/poojas.
     * Normalize legacy values without generating links to arbitrary paths.
     */
    private function normalizePoojaImagePath(?string $storedPath): ?string
    {
        $path = trim(str_replace('\\', '/', (string) $storedPath));

        if ($path === '') {
            return null;
        }

        $path = preg_replace('#^https?://[^/]+/#i', '', $path) ?? $path;
        $path = ltrim($path, '/');
        $path = preg_replace('#^(?:public/)+#', '', $path) ?? $path;

        // Sample poojas use photos that ship with the website itself.
        if (str_starts_with($path, 'images/home/') && ! str_contains($path, '..') && is_file(public_path($path))) {
            return asset($path);
        }

        if (str_starts_with($path, 'images/poojas/')) {
            $relativePath = $path;
        } elseif (str_starts_with($path, 'poojas/')) {
            $relativePath = 'images/' . $path;
        } else {
            $relativePath = 'images/poojas/' . basename($path);
        }

        return 'https://admin.poojago.com/' . $relativePath;
    }
}
