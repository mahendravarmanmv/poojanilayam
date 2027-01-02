<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AstrologyService;
use App\Models\Pooja;
use App\Models\Product;
use App\Models\PujariProfile;
use App\Support\SearchWords;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->input('q', ''));

        $results = $keyword === ''
            ? collect()
            : $this->search($keyword);

        $categories = [
            'All',
            'Pooja',
            'Priests',
            'Astrology',
            'Products',
        ];

        return view('frontend.search.results', [
            'keyword' => $keyword,
            'results' => $results,
            'categories' => $categories,
        ]);
    }

    private function search(string $keyword)
    {
        $results = collect();

        // Other spellings of the same word. The lists are short, so names are compared here rather than in the database.
        $words = SearchWords::of(Str::limit($keyword, 100, ''));
        $poojaIds = $this->alike($words, Pooja::query()->where('is_active', true)->where('status', 'active')->get(['id', 'name', 'short_description']), ['name', 'short_description']);
        $productIds = $this->alike($words, Product::query()->where('active', true)->limit(2000)->get(['id', 'name', 'short_description']), ['name', 'short_description']);
        // "pandit" or "priest" alone lists the priests.
        $anyPriest = $words === SearchWords::of('priest');

        $results = $results->merge(
            Pooja::query()
                ->where('is_active', true)
                ->where('status', 'active')
                ->where(function ($query) use ($keyword, $poojaIds) {
                    $this->matchColumns($query, $keyword, ['name', 'short_description', 'description']);
                    $query->orWhereIn('id', $poojaIds);
                })
                ->with(['media' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')])
                ->when($poojaIds, fn ($query) => $query->orderByRaw('id IN (' . implode(',', array_map('intval', $poojaIds)) . ') DESC'))
                ->orderBy('name')
                ->limit(10)
                ->get()
                ->map(fn (Pooja $item) => $this->result(
                    'Pooja',
                    'bi-flower1',
                    $item->name,
                    $item->short_description ?: $item->description,
                    route('pooja.show', ['slug' => $item->slug]),
                    $item->media->first()?->file_path,
                    $item->created_at,
                    $keyword
                ))
        );

        $results = $results->merge(
            PujariProfile::query()
                ->where('is_active', true)
                ->where('profile_status', '!=', 'incomplete')
                ->where('verification_status', 'approved')
                ->when(! $anyPriest, fn ($priests) => $priests->where(function ($query) use ($keyword) {
                    $query->where('display_name', 'like', "%{$keyword}%")
                        ->orWhere('bio', 'like', "%{$keyword}%")
                        ->orWhereHas('experiences', function ($experience) use ($keyword) {
                            $experience->where('title', 'like', "%{$keyword}%")
                                ->orWhere('description', 'like', "%{$keyword}%")
                                ->orWhere('temple_or_organization', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('languages.language', function ($language) use ($keyword) {
                            $language->where('name', 'like', "%{$keyword}%");
                        });
                }))
                ->with('experiences')
                ->orderBy('display_name')
                ->limit(10)
                ->get()
                ->map(fn (PujariProfile $item) => $this->result(
                    'Priests',
                    'bi-person-badge',
                    $item->display_name,
                    $item->bio ?: ($item->experiences->pluck('title')->filter()->first() ?: 'Pooja priest profile'),
                    route('priest.show', ['slug' => $item->public_slug]),
                    null,
                    $item->created_at,
                    $keyword
                ))
        );

        $results = $results->merge(
            AstrologyService::query()
                ->where('active', true)
                ->where('status', 'published')
                ->where(function ($query) use ($keyword) {
                    $this->matchColumns($query, $keyword, ['name', 'short_description', 'description']);
                })
                ->orderByDesc('featured')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(10)
                ->get()
                ->map(fn (AstrologyService $item) => $this->result(
                    'Astrology',
                    'bi-stars',
                    $item->name,
                    $item->short_description ?: $item->description,
                    route('astrology.index'),
                    $item->image_path,
                    $item->created_at,
                    $keyword
                ))
        );

        $results = $results->merge(
            Product::query()
                ->where('active', true)
                ->where(function ($query) use ($keyword, $productIds) {
                    $query->whereIn('id', $productIds);
                    $this->matchColumns($query, $keyword, ['name', 'sku', 'short_description', 'description']);
                })
                ->with(['category', 'images' => fn ($query) => $query
                    ->where('active', true)
                    ->orderByDesc('featured')
                    ->orderBy('sort_order')])
                ->when($productIds, fn ($query) => $query->orderByRaw('id IN (' . implode(',', array_map('intval', $productIds)) . ') DESC'))
                ->orderByDesc('featured')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(10)
                ->get()
                ->map(fn (Product $item) => $this->result(
                    'Products',
                    'bi-bag',
                    $item->name,
                    $item->short_description ?: $item->description,
                    route('store.product', ['slug' => $item->slug]),
                    $item->images->first()?->file_path,
                    $item->created_at,
                    $keyword
                ))
        );

        return $results
            ->sort(function (array $a, array $b) {
                $scoreCompare = $b['score'] <=> $a['score'];
                return $scoreCompare !== 0
                    ? $scoreCompare
                    : strcasecmp($a['title'], $b['title']);
            })
            ->values()
            ->map(function (array $result, int $index) {
                $result['index'] = $index;
                unset($result['score']);
                return $result;
            });
    }

    /** Ids of the rows whose name or short text has every word searched for, in any common spelling. */
    private function alike(array $words, $rows, array $columns): array
    {
        return $rows->filter(fn ($row) => SearchWords::match($words, implode(' ', array_map(fn ($column) => (string) $row->{$column}, $columns))))->pluck('id')->all();
    }

    private function matchColumns($query, string $keyword, array $columns): void
    {
        foreach ($columns as $column) {
            $query->orWhere($column, 'like', "%{$keyword}%");
        }
    }

    private function result(
        string $type,
        string $icon,
        string $title,
        ?string $description,
        string $url,
        ?string $image,
        $date,
        string $keyword
    ): array {
        $title = trim($title);
        $description = trim(strip_tags((string) $description));
        $term = Str::lower($keyword);
        $titleLower = Str::lower($title);

        $score = strcasecmp($title, $keyword) === 0 ? 100 : 0;
        $score += Str::startsWith($titleLower, $term) ? 60 : 0;
        $score += Str::contains($titleLower, $term) ? 35 : 0;
        $score += Str::contains(Str::lower($description), $term) ? 10 : 0;
        $score += SearchWords::match(SearchWords::of($keyword), $title) ? 40 : 0;

        return [
            'type' => $type,
            'icon' => $icon,
            'title' => $title,
            'description' => Str::limit($description ?: 'Explore this section of Pooja Go.', 220),
            'url' => $url,
            'image' => $this->assetUrl($image),
            'date' => $date ? $date->timestamp : 0,
            'score' => $score,
        ];
    }

    private function assetUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//', 'data:'])) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}
