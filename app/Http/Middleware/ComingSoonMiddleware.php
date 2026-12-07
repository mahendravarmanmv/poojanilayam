<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ComingSoonMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('app.coming_soon', false)) {
            return $next($request);
        }

        // Allow authenticated administrators
        if (auth()->check() && auth()->user()->is_admin) {
            return $next($request);
        }

        // Block public visitors
        return response()->view(
            'frontend.cms.coming-soon',
            [],
            503
        );
    }
}