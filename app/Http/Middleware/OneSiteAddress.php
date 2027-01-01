<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every page has one address. On the live server the same page also opens with "www." and under "/public",
 * which search engines count as copies, so those are sent on to the real address (APP_URL).
 */
class OneSiteAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = rtrim((string) config('app.url'), '/');
        $host = (string) parse_url($site, PHP_URL_HOST);

        // An APP_URL with a folder in it is not the clean address; leave everything as it is then.
        if ($host !== '' && ! parse_url($site, PHP_URL_PATH) && ! str_starts_with($host, 'www.') && $request->isMethodSafe()
            && in_array($request->getHost(), [$host, 'www.' . $host], true)
            && ($request->getHost() !== $host || $request->getBaseUrl() === '/public')) {
            $query = $request->getQueryString();

            return redirect()->away($site . $request->getPathInfo() . ($query ? '?' . $query : ''), 301);
        }

        return $next($request);
    }
}
