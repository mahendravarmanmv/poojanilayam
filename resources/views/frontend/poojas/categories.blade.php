@extends('layouts.app')

@php
    $seoTitle = 'Pooja Categories – Homams, Vratams & More | Pooja Go';
    $seoDescription = 'Browse every pooja category on Pooja Go, compare poojas and prices, and book online with verified Vedic priests for health, prosperity, marriage and family occasions.';
    $structured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Poojas', 'item' => route('pooja.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Categories', 'item' => route('pooja.categories')],
            ]],
            ['@type' => 'ItemList', 'name' => 'Pooja categories', 'itemListElement' => $categories->values()->map(fn ($item, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['name'], 'url' => route('pooja.category', ['slug' => $item['slug']]),
            ])->all()],
        ],
    ];
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    <link rel="canonical" href="{{ route('pooja.categories') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ route('pooja.categories') }}">
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="pj-page py-4 py-lg-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="pg-kicker">Sacred Rituals</span>
            <h1 class="pj-title font-serif mb-0">Explore Pooja Categories</h1>
            <div class="pg-rule mx-auto mt-3"></div>
        </div>

        {{-- Searches all poojas, like the search in the header --}}
        <form action="{{ route('pooja.index') }}" method="GET" role="search" class="row justify-content-center mb-4 mb-lg-5">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="input-group">
                    <input type="search" name="search" class="form-control" maxlength="100" required placeholder="Search poojas, e.g. Ganapathi homam" aria-label="Search poojas">
                    <button type="submit" class="btn pg-btn-maroon px-4"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search</span></button>
                </div>
            </div>
        </form>

        <div class="row g-3 g-lg-4">
            @forelse ($categories as $category)
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <article class="pj-card position-relative bg-white h-100 rounded-4 overflow-hidden d-flex flex-column p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="pg-size-64 d-flex align-items-center justify-content-center rounded-circle bg-pn-cream text-pn-primary" aria-hidden="true"><i class="bi {{ $category['icon'] }} fs-3"></i></span>
                            <span class="badge rounded-pill bg-pn-cream text-pn-brown">{{ $category['count'] }} {{ Str::plural('pooja', $category['count']) }}</span>
                        </div>
                        <h2 class="pj-name h5 font-serif mb-2">
                            <a href="{{ route('pooja.category', ['slug' => $category['slug']]) }}" class="text-decoration-none stretched-link">{{ $category['name'] }}</a>
                        </h2>
                        @if ($category['description'])<p class="small text-secondary mb-3">{{ Str::limit($category['description'], 140) }}</p>@endif
                        <span class="small fw-semibold text-pn-primary mt-auto">Explore poojas <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></span>
                    </article>
                </div>
            @empty
                <div class="col-12 text-center text-secondary">Categories will appear here soon. <a href="{{ route('pooja.index') }}">See all poojas</a></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
