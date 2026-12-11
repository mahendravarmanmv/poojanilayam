@extends('frontend.store.layout')

@php
    $isCategory = (bool) $category;
    $pageTitle = $isCategory ? $category['name'] : 'Pooja Store';
    $hasFilters = filled($filters['q']) || $filters['category'] || isset($filters['min']) || isset($filters['max']) || ! empty($filters['rating']) || ! empty($filters['in_stock']);
    $panelFilterCount = count($filters['category']) + (isset($filters['min']) || isset($filters['max']) ? 1 : 0) + (! empty($filters['rating']) ? 1 : 0) + (! empty($filters['in_stock']) ? 1 : 0);
    $metaDescription = $isCategory && $category['description']
        ? \Illuminate\Support\Str::limit($category['description'], 155)
        : 'Shop authentic pooja essentials, brass diyas, idols, samagri and spiritual gifts from Pooja Go, delivered across India.';
    $clearUrl = $isCategory ? $category['url'] : route('store.index');
    $filterQuery = fn (array $changes) => array_filter(array_merge(request()->except('page'), $changes), fn ($v) => $v !== null && $v !== '' && $v !== []);
    $allActive = ! $isCategory && ! $filters['category'];
@endphp

@section('title', ($filters['q'] ? 'Search: ' . $filters['q'] . ' | ' : '') . $pageTitle . ' | Pooja Go')
@section('meta_description', $metaDescription)

@push('head')
    <link rel="canonical" href="{{ $isCategory ? $category['url'] : route('store.index') }}{{ $products->currentPage() > 1 ? '?page=' . $products->currentPage() : '' }}">
    @if ($hasFilters)<meta name="robots" content="noindex, follow">@endif
    <meta property="og:title" content="{{ $pageTitle }} | Pooja Go">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    @unless ($isCategory)
        <link rel="preload" as="image" href="{{ asset('images/store-hero.webp') }}" fetchpriority="high">
    @endunless
@endpush

@section('store')

{{-- Hero --}}
<section class="st-banner position-relative overflow-hidden d-flex align-items-center {{ $isCategory ? 'is-compact' : '' }}">
    <div class="container position-relative z-1">
        <div class="st-banner-inner">
            @if ($isCategory)
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-2">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="st-muted">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('store.index') }}" class="st-muted">Store</a></li>
                        @if ($category['parent'])
                            <li class="breadcrumb-item"><a href="{{ $category['parent']['url'] }}" class="st-muted">{{ $category['parent']['name'] }}</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $category['name'] }}</li>
                    </ol>
                </nav>
            @endif
            <p class="st-banner-eyebrow d-inline-flex align-items-center fw-bold text-uppercase">{{ $isCategory ? 'Collection' : 'Pooja Store' }}</p>
            <h1 class="st-banner-title fw-bold">{{ $isCategory ? $category['name'] : 'Sacred products for every occasion' }}</h1>
            <p class="st-banner-text">
                {{ $isCategory
                    ? ($category['description'] ?: 'Thoughtfully chosen products for your daily worship and festivals.')
                    : 'Bring home divine products and pooja essentials for a more meaningful worship experience.' }}
            </p>
            @unless ($isCategory)
                <a href="#products" class="btn st-btn st-btn-primary st-banner-cta position-relative overflow-hidden fw-semibold rounded-pill">
                    Explore Collection <i class="bi bi-arrow-right ms-2 d-inline-block" aria-hidden="true"></i>
                </a>
                <ul class="st-banner-trust d-flex flex-wrap list-unstyled">
                    <li class="d-flex align-items-center rounded-pill fw-medium"><i class="bi bi-shield-check d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle" aria-hidden="true"></i><span>Quality Assured</span></li>
                    <li class="d-flex align-items-center rounded-pill fw-medium"><i class="bi bi-truck d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle" aria-hidden="true"></i><span>Secure Delivery</span></li>
                    <li class="d-flex align-items-center rounded-pill fw-medium"><i class="bi bi-flower1 d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle" aria-hidden="true"></i><span>Trusted Pooja Essentials</span></li>
                </ul>
            @endunless
        </div>
    </div>
</section>

{{-- Category icons --}}
<section class="st-cats">
    <div class="container">
        <nav class="st-cat-row d-flex overflow-x-auto" aria-label="Product categories">
            <a href="{{ route('store.index', request()->only('q', 'sort')) }}" class="st-cat d-flex flex-column align-items-center flex-shrink-0 text-center text-decoration-none {{ $allActive ? 'is-active' : '' }}" @if ($allActive) aria-current="page" @endif>
                <span class="st-cat-icon st-cat-icon-all position-relative d-flex align-items-center justify-content-center rounded-circle"><i class="bi bi-grid" aria-hidden="true"></i></span>
                <span class="st-cat-name position-relative">All</span>
            </a>
            @foreach ($categories as $item)
                @php $active = ($isCategory && ($category['slug'] === $item['slug'] || ($category['parent']['slug'] ?? null) === $item['slug'])) || (! $isCategory && $filters['category'] === [$item['slug']]); @endphp
                <a href="{{ $item['url'] }}" class="st-cat d-flex flex-column align-items-center flex-shrink-0 text-center text-decoration-none {{ $active ? 'is-active' : '' }}" @if ($active) aria-current="page" @endif>
                    <span class="st-cat-icon position-relative d-flex align-items-center justify-content-center rounded-circle">
                        @if ($item['icon_image'])
                            <img src="{{ asset($item['icon_image']) }}" alt="" width="56" height="56" loading="lazy">
                        @else
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        @endif
                    </span>
                    <span class="st-cat-name position-relative">{{ $item['name'] }}<span class="visually-hidden"> ({{ $item['count'] }})</span></span>
                </a>
            @endforeach
        </nav>
        @if ($subCategories->isNotEmpty())
            <nav class="st-chips mt-3" aria-label="Subcategories">
                @foreach ($subCategories as $sub)
                    <a href="{{ $sub['url'] }}" class="st-chip py-1 small">{{ $sub['name'] }} <span class="st-chip-count">{{ $sub['count'] }}</span></a>
                @endforeach
            </nav>
        @endif
    </div>
</section>

<section class="container pb-5" id="products">

    {{-- Search --}}
    <form method="get" action="{{ $clearUrl }}" class="st-searchbar position-relative" role="search">
        @foreach (request()->except('q', 'page') as $key => $value)
            @foreach ((array) $value as $v)
                <input type="hidden" name="{{ is_array($value) ? $key . '[]' : $key }}" value="{{ $v }}">
            @endforeach
        @endforeach
        <i class="bi bi-search position-absolute top-50 translate-middle-y pe-none" aria-hidden="true"></i>
        <label for="storeSearch" class="visually-hidden">Search products</label>
        <input type="search" id="storeSearch" name="q" class="form-control" placeholder="Search products, pooja essentials..." value="{{ $filters['q'] }}" maxlength="100">
    </form>

    {{-- Count, layout, filters, sort --}}
    <div class="st-results-bar d-flex align-items-center">
        <span class="st-results-count me-auto" role="status">
            Showing <strong>{{ $products->total() }}</strong> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
            @if (filled($filters['q'])) for “{{ $filters['q'] }}”@endif
        </span>

        <div class="st-view-toggle d-inline-flex rounded-pill" role="group" aria-label="Product layout">
            <button type="button" class="d-inline-flex align-items-center justify-content-center border-0 rounded-circle is-active" data-view="grid" aria-pressed="true" aria-label="Grid view"><i class="bi bi-grid" aria-hidden="true"></i></button>
            <button type="button" class="d-inline-flex align-items-center justify-content-center border-0 rounded-circle" data-view="list" aria-pressed="false" aria-label="List view"><i class="bi bi-list-ul" aria-hidden="true"></i></button>
        </div>

        <button class="st-filter-btn d-inline-flex align-items-center rounded-pill fw-medium" type="button" data-bs-toggle="offcanvas" data-bs-target="#storeFilters" aria-controls="storeFilters">
            <i class="bi bi-sliders" aria-hidden="true"></i><span class="d-none d-sm-inline ms-1">Filters</span>
            @if ($panelFilterCount)<span class="st-filter-count rounded-pill text-center">{{ $panelFilterCount }}</span>@endif
        </button>

        <form method="get" action="{{ $clearUrl }}" class="st-sort" data-autosubmit>
            @foreach (request()->except('sort', 'page') as $key => $value)
                @foreach ((array) $value as $v)
                    <input type="hidden" name="{{ is_array($value) ? $key . '[]' : $key }}" value="{{ $v }}">
                @endforeach
            @endforeach
            <label for="sortProducts" class="visually-hidden">Sort by</label>
            <select id="sortProducts" name="sort" class="form-select rounded-pill">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm st-btn st-btn-outline" type="submit">Sort</button></noscript>
        </form>
    </div>

    @if ($hasFilters)
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            @if (filled($filters['q']))
                <a class="st-active-filter" href="{{ url()->current() . '?' . http_build_query($filterQuery(['q' => null])) }}">“{{ $filters['q'] }}” <i class="bi bi-x" aria-label="Remove"></i></a>
            @endif
            @foreach ($filters['category'] as $slug)
                @php $label = $categories->firstWhere('slug', $slug)['name'] ?? $slug; @endphp
                <a class="st-active-filter" href="{{ url()->current() . '?' . http_build_query($filterQuery(['category' => array_values(array_diff($filters['category'], [$slug]))])) }}">{{ $label }} <i class="bi bi-x" aria-label="Remove"></i></a>
            @endforeach
            @if (isset($filters['min']) || isset($filters['max']))
                <a class="st-active-filter" href="{{ url()->current() . '?' . http_build_query($filterQuery(['min' => null, 'max' => null])) }}">₹{{ $filters['min'] ?? 0 }} – {{ isset($filters['max']) ? '₹' . $filters['max'] : 'any' }} <i class="bi bi-x" aria-label="Remove"></i></a>
            @endif
            @if (! empty($filters['rating']))
                <a class="st-active-filter" href="{{ url()->current() . '?' . http_build_query($filterQuery(['rating' => null])) }}">{{ $filters['rating'] }}★ & above <i class="bi bi-x" aria-label="Remove"></i></a>
            @endif
            @if (! empty($filters['in_stock']))
                <a class="st-active-filter" href="{{ url()->current() . '?' . http_build_query($filterQuery(['in_stock' => null])) }}">In stock <i class="bi bi-x" aria-label="Remove"></i></a>
            @endif
            <a href="{{ $clearUrl }}" class="small st-text-maroon text-decoration-underline ms-1">Clear all</a>
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="st-card st-empty">
            <div class="st-empty-icon"><i class="bi bi-search-heart" aria-hidden="true"></i></div>
            <h2 class="st-title h4">No products found</h2>
            <p class="st-muted mb-4">
                {{ $hasFilters ? 'Try removing a filter or searching for something else.' : 'New products are being added. Please check back soon.' }}
            </p>
            @if ($hasFilters)
                <a href="{{ $clearUrl }}" class="btn st-btn st-btn-primary">Clear filters</a>
            @else
                <a href="{{ route('home') }}" class="btn st-btn st-btn-outline">Back to home</a>
            @endif
        </div>
    @else
        <div class="row g-3 g-lg-4 st-grid" data-product-grid>
            @foreach ($products as $product)
                <div class="col-6 col-md-4 col-xl-3">@include('frontend.store.partials.product-card', ['product' => $product])</div>
            @endforeach
        </div>

        @if ($products->hasPages())
            <nav class="mt-5 d-flex justify-content-center" aria-label="Product pages">
                {{ $products->fragment('products')->onEachSide(1)->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    @endif
</section>

{{-- Filters panel --}}
<div class="offcanvas offcanvas-end st-filter-panel" tabindex="-1" id="storeFilters" aria-labelledby="storeFiltersLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h5 st-serif" id="storeFiltersLabel">Filter products</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close filters"></button>
    </div>
    <div class="offcanvas-body">
        <form method="get" action="{{ $clearUrl }}" aria-label="Filter products">
            @if (filled($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

            @unless ($isCategory)
                <fieldset class="mb-4">
                    <legend class="st-filter-title mb-2">Category</legend>
                    @foreach ($categories as $item)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="category[]" value="{{ $item['slug'] }}" id="cat-{{ $item['slug'] }}" @checked(in_array($item['slug'], $filters['category'], true))>
                            <label class="form-check-label d-flex justify-content-between" for="cat-{{ $item['slug'] }}">
                                <span>{{ $item['name'] }}</span><span class="st-muted small">{{ $item['count'] }}</span>
                            </label>
                        </div>
                    @endforeach
                </fieldset>
            @endunless

            <fieldset class="mb-4">
                <legend class="st-filter-title mb-2">Price (₹)</legend>
                <div class="d-flex align-items-center gap-2">
                    <label class="visually-hidden" for="filterMin">Minimum price</label>
                    <input type="number" min="0" step="1" inputmode="numeric" class="form-control" id="filterMin" name="min" placeholder="Min" value="{{ $filters['min'] ?? '' }}">
                    <span class="st-muted">–</span>
                    <label class="visually-hidden" for="filterMax">Maximum price</label>
                    <input type="number" min="0" step="1" inputmode="numeric" class="form-control" id="filterMax" name="max" placeholder="Max" value="{{ $filters['max'] ?? '' }}">
                </div>
            </fieldset>

            <fieldset class="mb-4">
                <legend class="st-filter-title mb-2">Customer rating</legend>
                @foreach ([4, 3] as $stars)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="rating" value="{{ $stars }}" id="rating-{{ $stars }}" @checked((int) ($filters['rating'] ?? 0) === $stars)>
                        <label class="form-check-label" for="rating-{{ $stars }}">{{ $stars }}<i class="bi bi-star-fill text-warning mx-1" aria-hidden="true"></i>& above</label>
                    </div>
                @endforeach
            </fieldset>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" name="in_stock" value="1" id="inStock" @checked(! empty($filters['in_stock']))>
                <label class="form-check-label" for="inStock">In stock only</label>
            </div>

            <div class="d-flex gap-2">
                @if ($hasFilters)
                    <a href="{{ $clearUrl }}" class="btn st-btn st-btn-outline flex-fill">Clear all</a>
                @endif
                <button type="submit" class="btn st-btn st-btn-primary flex-fill">Show results</button>
            </div>
        </form>
    </div>
</div>

{{-- Help strip --}}
<section class="bg-white border-top">
    <div class="container py-4">
        <div class="row g-3 text-center text-md-start">
            <div class="col-md-4"><div class="st-feature justify-content-center justify-content-md-start"><i class="bi bi-truck" aria-hidden="true"></i><div><strong>Delivery across India</strong>Check your pincode on any product.</div></div></div>
            <div class="col-md-4"><div class="st-feature justify-content-center justify-content-md-start"><i class="bi bi-cash-coin" aria-hidden="true"></i><div><strong>Pay your way</strong>UPI, cards, net banking or cash on delivery.</div></div></div>
            <div class="col-md-4"><div class="st-feature justify-content-center justify-content-md-start"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><strong>Track your order</strong><a href="{{ route('store.track-order') }}" class="st-text-maroon">Find an order</a> with its number and email.</div></div></div>
        </div>
    </div>
</section>
@endsection
