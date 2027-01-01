<?php

use App\Models\PriestPageLink;
use App\Models\PoojaCategory;
use App\Services\Seo\SitemapPages;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    Cache::flush();
    config(['app.url' => 'http://poojago.test']);
});

/** @return array<string, ?string> path => lastmod */
function sitemapPaths($test): array
{
    $xml = simplexml_load_string($test->get('/sitemap.xml')->assertOk()->getContent());
    $paths = [];
    foreach ($xml->url as $url) {
        expect((string) $url->loc)->toStartWith('https://poojago.test/');
        $paths[Str::after((string) $url->loc, 'https://poojago.test')] = isset($url->lastmod) ? (string) $url->lastmod : null;
    }

    return $paths;
}

it('is valid XML, without a cookie, and named in robots.txt', function () {
    $response = $this->get('/sitemap.xml')->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('application/xml')
        ->and($response->headers->getCookies())->toBe([])
        ->and($response->getContent())->toStartWith('<?xml version="1.0" encoding="UTF-8"?>')->not->toContain('<changefreq>')->not->toContain('<priority>')
        ->and(simplexml_load_string($response->getContent())->getName())->toBe('urlset')
        ->and(file_get_contents(public_path('robots.txt')))->toBe("User-agent: *\nDisallow:\n\nSitemap: https://poojago.com/sitemap.xml\n")
        ->and(file_exists(public_path('sitemap.xml')))->toBeFalse();
    $this->get('/sitemap')->assertOk()->assertSee('HTML Sitemap');
});

it('lists public poojas, priests and products, and leaves out hidden ones', function () {
    $pooja = centralPooja('Zqmap Pooja');
    $pooja->forceFill(['updated_at' => '2026-11-05 06:07:08'])->saveQuietly();
    $hidden = [centralPooja('Zqmap Off', ['is_active' => false]), centralPooja('Zqmap Draft', ['status' => 'inactive']), centralPooja('Zqmap Gone')];
    $hidden[2]->delete();

    $priest = linkPriest();
    $copy = function (array $attributes) use ($priest) {
        $other = $priest->replicate(['slug'])->forceFill(['pujari_number' => 'PUJ-' . Str::upper(Str::random(8)), 'user_id' => accountUser()->id] + $attributes);
        $other->save();

        return $other->fresh();
    };
    $waiting = $copy(['verification_status' => 'pending']);
    $incomplete = $copy(['profile_status' => 'incomplete']);
    $inactive = $copy(['is_active' => false]);

    $source = $this->storeProduct();
    $off = $this->storeProduct(attributes: ['active' => false]);
    $closed = $this->storeProduct(category: $this->storeCategory(['active' => false]));
    $empty = $this->storeCategory();

    $paths = sitemapPaths($this);
    $handle = PriestPageLink::handleFor($priest->fresh());

    expect($paths)->toHaveKeys(['/', '/poojas', '/priests', '/store', '/astrology', '/donations', '/join-as-priest', '/support/contact', '/support/help-center', '/pages/privacy-policy',
        '/poojas/' . $pooja->slug, '/' . $handle, '/store/products/' . $source->slug, '/store/category/' . $source->category->slug])
        ->and($paths['/poojas/' . $pooja->slug])->toBe('2026-11-05T06:07:08+00:00')
        ->and($paths['/'])->toBeNull()
        // The priest's profile names the personal page as its canonical address.
        ->and($paths)->not->toHaveKey('/priests/' . $priest->slug)
        ->and($paths)->not->toHaveKey('/store/products/' . $off->slug)->not->toHaveKey('/store/products/' . $closed->slug)->not->toHaveKey('/store/category/' . $closed->category->slug)
        ->and($paths)->not->toHaveKey('/store/category/' . $empty->slug);
    foreach ($hidden as $row) {
        expect($paths)->not->toHaveKey('/poojas/' . $row->slug);
    }
    foreach ([$waiting, $incomplete, $inactive] as $row) {
        expect($paths)->not->toHaveKey('/priests/' . $row->slug);
        foreach (PriestPageLink::query()->where('pujari_profile_id', $row->id)->pluck('handle') as $address) {
            expect($paths)->not->toHaveKey('/' . $address);
        }
    }
    foreach (array_keys($paths) as $path) {
        expect($path)->not->toMatch('~\?|/auth|/login|/dashboard|/cart|/checkout|/search|/buy-now|/book|payment|success|receipt|digital-pooja~');
    }
});

it('lists only pages that open, may be indexed and are their own canonical address', function () {
    $category = PoojaCategory::query()->forceCreate(['category_code' => 'ZQ' . Str::random(6), 'name' => 'Zqmap Homams', 'slug' => 'zqmap-homams', 'is_active' => true]);
    $pooja = centralPooja('Zqmap Homam', ['pooja_category_id' => $category->id]);
    $product = $this->storeProduct();
    $handle = PriestPageLink::handleFor(linkPriest());
    $paths = array_keys(sitemapPaths($this));
    expect($paths)->toContain('/poojas/category/zqmap-homams', '/poojas/' . $pooja->slug, '/store/products/' . $product->slug, '/' . $handle);

    // Priests left in the test database by earlier tests are all the same kind of page: one is enough.
    $others = PriestPageLink::query()->where('handle', '!=', $handle)->pluck('handle')->map(fn ($other) => '/' . $other)->all();
    foreach (array_diff($paths, $others) as $path) {
        if (str_starts_with($path, '/priests/')) {
            continue;
        }
        app()->forgetScopedInstances();
        $html = $this->get($path)->assertStatus(200)->getContent();
        expect(preg_match('~<meta\s+name="robots"[^>]*noindex~i', $html))->toBe(0, $path . ' is noindex');
        if (preg_match('~<link\s+rel="canonical"\s+href="([^"]+)"~', $html, $canonical)) {
            expect(parse_url($canonical[1], PHP_URL_PATH) ?: '/')->toBe($path)->and(parse_url($canonical[1], PHP_URL_QUERY))->toBeNull();
        }
    }
});

it('keeps plain arrays in the cache and uses them', function () {
    $first = app(SitemapPages::class)->all();
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });
    expect(app(SitemapPages::class)->all())->toBe($first)->and($queries)->toBe(0)
        ->and(json_decode(json_encode(Cache::get('sitemap.pages.v1')), true))->toBe($first);
});

it('makes the sitemap with a few queries, whatever the number of records', function () {
    while (PriestPageLink::createMissing()) {
        // Every priest has an address first; that happens once per priest.
    }
    DB::enableQueryLog();
    app(SitemapPages::class)->all();
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(10);
});

it('still answers when the cache or one table fails', function () {
    centralPooja('Zqmap Pooja');
    Cache::shouldReceive('get')->andThrow(new RuntimeException('cache down'));
    Cache::shouldReceive('put')->never();
    DB::listen(function ($query) {
        if (str_contains($query->sql, 'from `products`')) {
            throw new RuntimeException('table down');
        }
    });
    $paths = sitemapPaths($this);
    expect($paths)->toHaveKey('/')->toHaveKey('/poojas')->and(implode(' ', array_keys($paths)))->not->toContain('/store/products/');
});
