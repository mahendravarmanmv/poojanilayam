<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

dataset('legal pages', [
    'terms' => ['terms', 'Terms &amp; Conditions'],
    'privacy' => ['privacy', 'Privacy Policy'],
    'refund' => ['refund', 'Cancellation &amp; Refund Policy'],
    'shipping' => ['shipping', 'Shipping Policy'],
    'disclaimer' => ['disclaimer', 'Disclaimer'],
]);

it('renders the policy page with SEO tags and one h1', function (string $route, string $title) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain($title)
        ->and($html)->toContain('<link rel="canonical" href="' . route($route) . '">')
        ->and($html)->not->toContain('BreadcrumbList')
        ->and($html)->not->toContain('breadcrumb')
        ->and($html)->toContain('id="lgToc"')
        ->and($html)->not->toContain('style="');
})->with('legal pages');

it('links all five policies to each other', function () {
    $html = $this->get(route('privacy'))->assertOk()->getContent();

    foreach (['terms', 'refund', 'shipping', 'disclaimer'] as $name) {
        expect($html)->toContain(route($name));
    }
});

it('renders every policy page even when the legal config is missing', function (string $route, string $title) {
    // Live servers can lack config/legal.php or hold a config cache made before it existed.
    config(['legal' => null]);

    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)->toContain($title)
        ->and($html)->toContain('Pooja Go')
        ->and($html)->toContain('[Legal Entity Name]')
        ->and($html)->toContain(match ($route) {
            'refund' => '2 January 2027',
            'terms' => '1 January 2027',
            'privacy', 'shipping' => '24 December 2026',
            default => '14 December 2026',
        });
})->with('legal pages');
