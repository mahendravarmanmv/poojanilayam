<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Search engine tags for pages that do not bring their own.
 * A page that pushes its own canonical or robots tag to the "head" stack is left alone.
 */
class PageSeo
{
    /** Status pages, searches and sections that are not offered yet: open to visitors, not for search results. */
    private const HIDDEN = [
        'system.*', 'search', 'store.track-order', 'orders.track', 'careers', 'resources',
        'blog.*', 'temple.*', 'festival.*', 'digital-pooja.*',
    ];

    /** Query values that make a different page; everything else (tracking, filters) is left out of the address. */
    private const PAGE_QUERY = ['sign', 'page'];

    /** @return array{robots: ?string, canonical: ?string, social: bool} */
    public static function defaults(Request $request, string $headTags, bool $privateLink = false): array
    {
        $hasRobots = Str::contains($headTags, 'name="robots"');
        $hasCanonical = Str::contains($headTags, 'rel="canonical"');
        $hidden = $privateLink || ! $request->route() || $request->routeIs(...self::HIDDEN) || self::needsSignIn($request);
        $noindex = $hidden || ($hasRobots && Str::contains($headTags, 'noindex'));

        return [
            'robots' => $hidden && ! $hasRobots ? 'noindex, follow' : null,
            'canonical' => $noindex || $hasCanonical ? null : self::address($request),
            'social' => ! $noindex && ! Str::contains($headTags, 'property="og:title"'),
        ];
    }

    private static function needsSignIn(Request $request): bool
    {
        return in_array('auth', (array) $request->route()?->gatherMiddleware(), true);
    }

    private static function address(Request $request): string
    {
        $query = array_filter(
            $request->only(self::PAGE_QUERY),
            fn ($value, $key) => is_string($value) && $value !== '' && ! ($key === 'page' && $value === '1'),
            ARRAY_FILTER_USE_BOTH
        );

        return $request->url() . ($query ? '?' . http_build_query($query) : '');
    }
}
