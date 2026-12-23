<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Google Analytics 4 settings for the public pages. The tag itself is loaded by
 * resources/js/analytics.js, after the page has finished loading.
 */
class WebsiteAnalytics
{
    /** The GA4 Measurement ID, or null while it is not set up (then no Google script is loaded). */
    public static function measurementId(): ?string
    {
        $id = strtoupper(trim((string) config('services.google_analytics.measurement_id')));

        return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : null;
    }

    /**
     * The page address reported to Google. Only public slugs and priest page names are kept: order numbers, booking
     * references and other personal ids are reported as their placeholder, e.g. /orders/{order}.
     */
    public static function pagePath(Request $request): string
    {
        $route = $request->route();

        if (!$route) {
            return '/page-not-found';
        }

        $path = preg_replace_callback('/\{(\w+)(?::\w+)?\??\}/', function (array $match) use ($route) {
            $value = in_array($match[1], ['slug', 'handle'], true) ? $route->originalParameter($match[1]) : null;

            return is_string($value) ? rawurlencode($value) : '{' . $match[1] . '}';
        }, $route->uri());

        return '/' . trim($path, '/');
    }
}
