<?php

it('renders the About Us page with SEO tags, AboutPage data and one h1', function () {
    $html = $this->get(route('about'))->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<title>')
        ->and($html)->toContain('About Pooja Go')
        ->and($html)->toContain('<link rel="canonical" href="' . route('about') . '">')
        ->and($html)->toContain('"@type":"AboutPage"')
        ->and($html)->toContain('"@type":"Organization"')
        ->and($html)->toContain('"@type":"BreadcrumbList"');
});

it('links every service on the About Us page to its real section', function () {
    $response = $this->get(route('about'))->assertOk();

    foreach (['pooja.index', 'priest.index', 'astrology.index', 'store.index', 'donation.index', 'support.contact'] as $name) {
        $response->assertSee('href="' . route($name) . '"', false);
    }
});

it('leaves out services that Pooja Go does not offer', function () {
    $html = $this->get(route('about'))->assertOk()->getContent();
    $start = strpos($html, 'class="pd-page ab-page"');
    $page = substr($html, $start, strrpos($html, 'Book a pooja') - $start);

    foreach (['Digital Pooja', 'Temple Pooja', 'Festivals', 'Blog', 'Careers', 'AI '] as $word) {
        expect($page)->not->toContain($word);
    }
});

it('is linked from the site footer', function () {
    $this->get(route('home'))->assertOk()->assertSee('href="' . route('about') . '"', false);
});
