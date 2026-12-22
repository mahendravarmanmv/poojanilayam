<?php

use App\Support\WebsiteAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

it('adds no analytics tag until a valid measurement ID is set', function (?string $id) {
    config(['services.google_analytics.measurement_id' => $id]);

    $this->get(route('privacy'))->assertOk()->assertDontSee('pg-analytics"', false);
})->with([null, '', 'UA-1234-1', '"><script>']);

it('adds the measurement ID and page path without a blocking Google script', function () {
    config(['services.google_analytics.measurement_id' => 'G-TEST12345']);

    $this->get(route('privacy') . '?email=someone@example.test')->assertOk()
        ->assertSee('<meta name="pg-analytics" content="G-TEST12345" data-path="/' . Route::getRoutes()->getByName('privacy')->uri() . '">', false)
        ->assertDontSee('googletagmanager.com', false)
        ->assertDontSee('someone@example.test');
});

it('keeps public slugs but hides personal references from the reported path', function (string $url, string $expected) {
    $request = Request::create($url);
    $request->setRouteResolver(fn () => Route::getRoutes()->match($request));

    expect(WebsiteAnalytics::pagePath($request))->toBe($expected);
})->with([
    ['/', '/'],
    ['/poojas/ganapathi-homam', '/poojas/ganapathi-homam'],
    ['/orders/ORD-123', '/orders/{order}'],
    ['/dashboard/bookings/priest/PRB-1', '/dashboard/bookings/{type}/{reference}'],
    ['/auth/reset-password?token=abc&email=a@b.test', '/auth/reset-password'],
]);

it('reports unknown addresses as not found', function () {
    expect(WebsiteAnalytics::pagePath(Request::create('/secret-value')))->toBe('/page-not-found');
});

it('lets visitors switch the statistics off on the privacy page', function () {
    $this->get(route('privacy'))->assertOk()
        ->assertSee('Google Analytics')
        ->assertSee('data-analytics-toggle', false);
});
