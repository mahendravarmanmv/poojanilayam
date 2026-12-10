@extends('frontend.store.layout')

@php
    $isCategory = (bool) $category;
    $pageTitle = $isCategory ? $category['name'] : 'Pooja Store';
    $hasFilters = filled($filters['q']) || $filters['category'] || isset($filters['min']) || isset($filters['max']) || ! empty($filters['rating']) || ! empty($filters['in_stock']);
    $metaDescription = $isCategory && $category['description']
        ? \Illuminate\Support\Str::limit($category['description'], 155)
        : 'Shop authentic pooja essentials, brass diyas, idols, samagri and spiritual gifts from Pooja Go, delivered across India.';
    $clearUrl = $isCategory ? $category['url'] : route('store.index');
    $filterQuery = fn (array $changes) => array_filter(array_merge(request()->except('page'), $changes), fn ($v) => $v !== null && $v !== '' && $v !== []);
@endphp

@section('title', ($filters['q'] ? 'Search: ' . $filters['q'] . ' | ' : '') . $pageTitle . ' | Pooja Go')
@section('meta_description', $metaDescription)

@push('head')
    <link rel="canonical" href="{{ $isCategory ? $category['url'] : route('store.index') }}{{ $products->currentPage() > 1 ? '?page=' . $products->currentPage() : '' }}">
    @if ($hasFilters)<meta name="robots" content="noindex, follow">@endif
    <meta property="og:title" content="{{ $pageTitle }} | Pooja Go">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
@endpush

@section('store')

{{-- Hero --}}
<section class="st-hero {{ $isCategory ? 'st-hero-compact' : 'py-5' }}">
    <div class="container">
        <div class="st-hero-inner py-lg-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="st-muted">Home</a></li>
                    @if ($isCategory)
                        <li class="breadcrumb-item"><a href="{{ route('store.index') }}" class="st-muted">Store</a></li>
                        @if ($category['parent'])
                            <li class="breadcrumb-item"><a href="{{ $category['parent']['url'] }}" class="st-muted">{{ $category['parent']['name'] }}</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $category['name'] }}</li>
                    @else
                        <li class="breadcrumb-item active" aria-current="page">Store</li>
                    @endif
                </ol>
            </nav>
            <p class="st-eyebrow mb-2">{{ $isCategory ? 'Collection' : 'The Pooja Go Store' }}</p>
            <h1 class="st-title mb-3">{{ $isCategory ? $category['name'] : 'Sacred essentials for every ritual' }}</h1>
            <p class="st-muted mb-4 {{ $isCategory ? 'mb-0' : '' }}">
                {{ $isCategory
                    ? ($category['description'] ?: 'Thoughtfully chosen products for your daily worship and festivals.')
                    : 'Brass diyas, idols, samagri and pooja kits, chosen with care and delivered to your door.' }}
            </p>
            @unless ($isCategory)
                <div class="st-trust">
                    <span><i class="bi bi-patch-check"></i>Authentic, quality checked</span>
                    <span><i class="bi bi-box2-heart"></i>Packed with care</span>
                    <span><i class="bi bi-shield-lock"></i>Secure payments</span>
                </div>
            @endunless
        </div>
    </div>
</section>

{{-- Category chips --}}
<section class="border-bottom bg-white">
    <div class="container py-3">
        <nav class="st-chips" aria-label="Product categories">
            <a href="{{ route('store.index', request()->only('q', 'sort')) }}" class="st-chip {{ ! $isCategory && ! $filters['category'] ? 'is-active' : '' }}" @if (! $isCategory && ! $filters['category']) aria-current="page" @endif>
                <i class="bi bi-grid" aria-hidden="true"></i> All products
            </a>
            @foreach ($categories as $item)
                @php $active = $isCategory && ($category['slug'] === $item['slug'] || ($category['parent']['slug'] ?? null) === $item['slug']); @endphp
                <a href="{{ $item['url'] }}" class="st-chip {{ $active ? 'is-active' : '' }}" @if ($active) aria-current="page" @endif>
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i> {{ $item['name'] }}
                    <span class="st-chip-count">{{ $item['count'] }}</span>
                </a>
            @endforeach
        </nav>
        @if ($subCategories->isNotEmpty())
            <nav class="st-chips mt-2" aria-label="Subcategories">
                @foreach ($subCategories as $sub)
                    <a href="{{ $sub['url'] }}" class="st-chip py-1 small">{{ $sub['name'] }} <span class="st-chip-count">{{ $sub['count'] }}</span></a>
                @endforeach
            </nav>
        @endif
    </div>
</section>

{{-- Featured (landing only) --}}
@if ($featured->isNotEmpty() && $products->total() > 4)
    <section class="container pt-5">
        <div class="d-flex align-items-end justify-content-between mb-3">
            <div>
                <p class="st-eyebrow mb-1">Most loved</p>
                <h2 class="st-title h3 mb-0">Devotee favourites</h2>
            </div>
        </div>
        <div class="row g-3 g-lg-4">
            @foreach ($featured as $product)
                <div class="col-6 col-lg-3">@include('frontend.store.partials.product-card', ['product' => $product])</div>
            @endforeach
        </div>
        <hr class="st-divider mt-5 mb-0">
    </section>
@endif

<section class="container py-5" id="products">
    <div class="row g-4">

        {{-- Filters --}}
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="storeFilters" aria-labelledby="storeFiltersLabel">
                <div class="offcanvas-header border-bottom">
                    <h2 class="offcanvas-title h5 st-serif" id="storeFiltersLabel">Filters</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#storeFilters" aria-label="Close filters"></button>
                </div>
                <div class="offcanvas-body d-block p-3 p-lg-0">
                    <form method="get" action="{{ $clearUrl }}" class="st-card st-filters p-4" data-autosubmit aria-label="Filter products">
                        @if (filled($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="st-serif h5 mb-0 d-none d-lg-block">Refine</span>
                            @if ($hasFilters)
                                <a href="{{ $clearUrl }}" class="small st-text-maroon text-decoration-underline">Clear all</a>
                            @endif
                        </div>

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
                                <input type="number" min="0" step="1" inputmode="numeric" class="form-control form-control-sm" id="filterMin" name="min" placeholder="Min" value="{{ $filters['min'] ?? '' }}">
                                <span class="st-muted">–</span>
                                <label class="visually-hidden" for="filterMax">Maximum price</label>
                                <input type="number" min="0" step="1" inputmode="numeric" class="form-control form-control-sm" id="filterMax" name="max" placeholder="Max" value="{{ $filters['max'] ?? '' }}">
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

                        <button type="submit" class="btn st-btn st-btn-primary w-100">Apply filters</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Results --}}
        <div class="col-lg-9">
            <div class="st-toolbar mb-3">
                <form method="get" action="{{ $clearUrl }}" class="st-search" role="search">
                    @foreach (request()->except('q', 'page') as $key => $value)
                        @foreach ((array) $value as $v)
                            <input type="hidden" name="{{ is_array($value) ? $key . '[]' : $key }}" value="{{ $v }}">
                        @endforeach
                    @endforeach
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label for="storeSearch" class="visually-hidden">Search products</label>
                    <input type="search" id="storeSearch" name="q" class="form-control" placeholder="Search diyas, idols, kumkum…" value="{{ $filters['q'] }}" maxlength="100">
                </form>

                <button class="btn st-btn st-btn-outline d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#storeFilters" aria-controls="storeFilters">
                    <i class="bi bi-sliders me-1" aria-hidden="true"></i> Filters
                </button>

                <form method="get" action="{{ $clearUrl }}" class="ms-auto d-flex align-items-center gap-2" data-autosubmit>
                    @foreach (request()->except('sort', 'page') as $key => $value)
                        @foreach ((array) $value as $v)
                            <input type="hidden" name="{{ is_array($value) ? $key . '[]' : $key }}" value="{{ $v }}">
                        @endforeach
                    @endforeach
                    <label for="sortProducts" class="small st-muted text-nowrap">Sort by</label>
                    <select id="sortProducts" name="sort" class="form-select form-select-sm">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm st-btn st-btn-outline" type="submit">Sort</button></noscript>
                </form>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                <span class="small st-muted me-1" role="status">
                    {{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
                    @if (filled($filters['q'])) for “{{ $filters['q'] }}”@endif
                </span>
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
            </div>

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
                <div class="row g-3 g-lg-4">
                    @foreach ($products as $product)
                        <div class="col-6 col-md-4">@include('frontend.store.partials.product-card', ['product' => $product])</div>
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <nav class="mt-5 d-flex justify-content-center" aria-label="Product pages">
                        {{ $products->fragment('products')->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </nav>
                @endif
            @endif
        </div>
    </div>
</section>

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
