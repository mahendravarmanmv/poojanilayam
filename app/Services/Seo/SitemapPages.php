<?php

namespace App\Services\Seo;

use App\Models\Pooja;
use App\Models\PoojaCategory;
use App\Models\PriestPageLink;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PujariProfile;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The addresses in /sitemap.xml: public pages that search engines may show, each under its own canonical address.
 * The rules are those of the pages themselves (PoojaController, PriestController, StoreCatalog); keep them in step.
 */
class SitemapPages
{
    private const CACHE_KEY = 'sitemap.pages.v1';

    private const CACHE_SECONDS = 3600;

    /** Pages without a record of their own, so without a known change date. */
    private const FIXED = [
        'home', 'pooja.categories', 'priest.index', 'store.index', 'astrology.index', 'donation.index', 'priest.join',
        'about', 'support.contact', 'support.help-center', 'faq', 'privacy', 'terms', 'refund', 'shipping', 'disclaimer',
    ];

    /** @return list<array{0: string, 1: ?string}> path and change date */
    public function all(): array
    {
        try {
            $pages = Cache::get(self::CACHE_KEY);
            if (is_array($pages) && $pages) {
                return $pages;
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $pages = array_map(fn (string $name) => [$this->path($name), null], self::FIXED);
        $complete = true;

        foreach (['poojaCategories', 'poojas', 'priests', 'storeCategories', 'products'] as $section) {
            try {
                $pages = [...$pages, ...$this->{$section}()];
            } catch (Throwable $exception) {
                // One failing table must not take the other pages out of the sitemap.
                report($exception);
                $complete = false;
            }
        }

        if ($complete) {
            try {
                Cache::put(self::CACHE_KEY, $pages, self::CACHE_SECONDS);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $pages;
    }

    /** Categories without a pooja are noindex, so they are left out. */
    private function poojaCategories(): array
    {
        return PoojaCategory::query()->where('is_active', true)
            ->whereHas('poojas', fn ($query) => $query->where('is_active', true)->where('status', 'active'))
            ->orderBy('id')->toBase()->get(['slug', 'updated_at'])
            ->map(fn ($row) => $this->page('pooja.category', ['slug' => $row->slug], $row->updated_at))->all();
    }

    /** The list page too: it is noindex while there is no pooja to show. */
    private function poojas(): array
    {
        $poojas = Pooja::query()->where('is_active', true)->where('status', 'active')->whereNotNull('slug')->where('slug', '!=', '')
            ->orderBy('id')->toBase()->get(['slug', 'updated_at'])
            ->map(fn ($row) => $this->page('pooja.show', ['slug' => $row->slug], $row->updated_at))->all();

        return $poojas ? [$this->page('pooja.index', [], null), ...$poojas] : [];
    }

    /** The canonical address of a priest is the personal page (poojago.com/karthiksharma), as on the profile. */
    private function priests(): array
    {
        PriestPageLink::createMissing();

        $priests = PujariProfile::query()->where('is_active', true)->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved')
            ->orderBy('id')->toBase()->get(['id', 'slug', 'updated_at']);

        try {
            $handles = PriestPageLink::query()->where('is_current', true)->whereNotNull('pujari_profile_id')->pluck('handle', 'pujari_profile_id');
        } catch (Throwable) {
            $handles = collect(); // The table is not there yet: the profile is the canonical address.
        }

        return $priests->map(fn ($row) => match (true) {
            filled($handles[$row->id] ?? null) => $this->page('priest.page', ['handle' => $handles[$row->id]], $row->updated_at),
            filled($row->slug) => $this->page('priest.show', ['slug' => $row->slug], $row->updated_at),
            default => null,
        })->filter()->values()->all();
    }

    /** Only categories with products to show, their own or a sub-category's. */
    private function storeCategories(): array
    {
        $categories = ProductCategory::query()->where('active', true)->orderBy('id')->toBase()->get(['id', 'parent_id', 'slug', 'updated_at']);
        $filled = Product::query()->where('active', true)->whereHas('prices', fn ($query) => $query->where('active', true))
            ->distinct()->pluck('product_category_id')->flip();

        return $categories
            ->filter(fn ($row) => isset($filled[$row->id]) || $categories->where('parent_id', $row->id)->contains(fn ($child) => isset($filled[$child->id])))
            ->map(fn ($row) => $this->page('store.category', ['slug' => $row->slug], $row->updated_at))->values()->all();
    }

    private function products(): array
    {
        return Product::query()->where('active', true)
            ->whereHas('category', fn ($query) => $query->where('active', true))
            ->whereHas('prices', fn ($query) => $query->where('active', true))
            ->orderBy('id')->toBase()->get(['slug', 'updated_at'])
            ->map(fn ($row) => $this->page('store.product', ['slug' => $row->slug], $row->updated_at))->all();
    }

    private function page(string $route, array $parameters, ?string $updatedAt): array
    {
        return [$this->path($route, $parameters), $updatedAt ? str_replace(' ', 'T', substr($updatedAt, 0, 19)) . '+00:00' : null];
    }

    private function path(string $route, array $parameters = []): string
    {
        return route($route, $parameters, false);
    }
}
