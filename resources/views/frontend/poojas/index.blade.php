@extends('layouts.app')


@php
    use Illuminate\Support\Str;

    $total = $poojas->total();
    // Filters chosen in the side panel (search and the saved view are shown separately).
    $panelCount = count($filters['category']) + count($filters['occasion'])
        + ($filters['location'] !== '' ? 1 : 0)
        + ($filters['min'] !== null || $filters['max'] !== null ? 1 : 0);
    $hasFilters = $panelCount > 0 || $filters['search'] !== '';
    $priceValue = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

    // SEO: one address per category; filtered, searched, sorted and saved views are not indexed.
    $page = $poojas->currentPage();
    $listUrl = $category ? route('pooja.category', ['slug' => $category->slug]) : route('pooja.index');
    $canonical = $listUrl . ($page > 1 ? '?page=' . $page : '');
    $categoryText = $category ? trim(strip_tags((string) $category->description)) : '';
    $pageTitle = ($category ? $category->name . ' – Book Online with Verified Priests' : 'Book Poojas Online with Verified Vedic Priests')
        . ($page > 1 ? ' – Page ' . $page : '') . ' | Pooja Go';
    $pageDescription = Str::limit($category
        ? ($categoryText !== '' ? rtrim($categoryText, '.') . '. ' : '') . 'Compare prices, choose a date and book ' . $category->name . ' online with verified Vedic priests on Pooja Go.'
        : 'Explore and book authentic poojas for health, prosperity, success, peace and special occasions with Pooja Go.', 158, '…');
    $isIndexable = $total > 0 && ! $showSaved && $filters['sort'] === 'recommended'
        && ! array_diff(array_keys(request()->query()), ['page']);

    $structured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($crumb, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1]], $crumbs = array_values(array_filter([
                    ['Home', url('/')],
                    ['Poojas', route('pooja.index')],
                    $category ? [$category->name, $listUrl] : null,
                ])), array_keys($crumbs)),
            ],
            [
                '@type' => 'ItemList',
                'name' => $category ? $category->name : 'Poojas',
                'numberOfItems' => $total,
                'itemListElement' => $poojas->getCollection()->values()->map(fn ($item, $i) => [
                    '@type' => 'ListItem',
                    'position' => $poojas->firstItem() + $i,
                    'name' => $item['name'],
                    'url' => route('pooja.show', ['slug' => $item['slug']]),
                ])->all(),
            ],
        ],
    ];
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)

@push('head')
    <link rel="canonical" href="{{ $canonical }}">
    @unless ($isIndexable)<meta name="robots" content="noindex, follow">@endunless
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

{{-- ============================================================
     MAIN LISTING
============================================================ --}}
<section class="pj-page py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">

            {{-- =================================================
                 FILTER SIDEBAR (a slide-in panel on phones and tablets)
            ================================================= --}}
            <div class="col-lg-3">
                <div class="d-lg-none d-flex gap-2 mb-1">
                    <button class="btn pj-filter-toggle fw-semibold flex-fill rounded-pill" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#poojaFilters" aria-controls="poojaFilters">
                        <i class="bi bi-funnel me-2"></i>Filters
                        @if ($panelCount)<span class="pj-filter-badge rounded-pill ms-1">{{ $panelCount }}</span>@endif
                    </button>
                </div>

                <div class="offcanvas-lg offcanvas-start pj-offcanvas" tabindex="-1" id="poojaFilters" aria-labelledby="poojaFiltersLabel">
                    <div class="offcanvas-header pj-offcanvas-head">
                        <h5 class="offcanvas-title font-serif mb-0" id="poojaFiltersLabel">Filter Poojas</h5>
                        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#poojaFilters" aria-label="Close"></button>
                    </div>

                    <div class="offcanvas-body d-block p-0">
                        <form id="pjFilters" action="{{ route('pooja.index') }}" method="GET" class="pj-filter rounded-4" aria-label="Filter poojas">
                            @if ($filters['search'] !== '')<input type="hidden" name="search" value="{{ $filters['search'] }}">@endif
                            @if ($showSaved)<input type="hidden" name="saved" value="1">@endif

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="pj-filter-title font-serif mb-0">Filters</h2>
                                <a href="{{ route('pooja.index', $showSaved ? ['saved' => 1] : []) }}" class="pj-clear small fw-semibold">Clear All</a>
                            </div>

                            {{-- Category --}}
                            <fieldset class="pj-group">
                                <legend class="pj-group-title fw-bold text-uppercase">Pooja Category</legend>
                                <div class="vstack gap-1">
                                    @foreach ($categories as $index => $option)
                                        @continue($index === 0 || ! $option['slug'])
                                        <label class="pj-check d-flex align-items-center" for="category{{ $index }}">
                                            <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="category[]" value="{{ $option['slug'] }}"
                                                   id="category{{ $index }}" @checked(in_array($option['slug'], $filters['category'], true))>
                                            <span class="flex-grow-1">{{ $option['name'] }}</span>
                                            <span class="pj-check-count rounded-pill fw-semibold text-center">{{ $option['count'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            {{-- Occasion --}}
                            <fieldset class="pj-group">
                                <legend class="pj-group-title fw-bold text-uppercase">Occasion</legend>
                                <div class="pj-occasions d-flex flex-wrap gap-2">
                                    @foreach ($occasions as $index => $occasion)
                                        <input class="btn-check" type="checkbox" name="occasion[]" value="{{ $occasion }}" id="occasion{{ $index }}"
                                               autocomplete="off" @checked(in_array($occasion, $filters['occasion'], true))>
                                        <label class="pj-chip rounded-pill user-select-none" for="occasion{{ $index }}">{{ $occasion }}</label>
                                    @endforeach
                                </div>
                            </fieldset>

                            {{-- Location (temples that offer the poojas, from the admin panel) --}}
                            @if (count($locations))
                                <fieldset class="pj-group">
                                    <legend class="pj-group-title fw-bold text-uppercase">Location</legend>
                                    <select class="form-select pj-control rounded-pill bg-white ps-3" name="location" aria-label="Location">
                                        <option value="">All Locations</option>
                                        @foreach ($locations as $location)
                                            <option value="{{ $location }}" @selected($filters['location'] === $location)>{{ $location }}</option>
                                        @endforeach
                                    </select>
                                </fieldset>
                            @endif

                            {{-- Price --}}
                            <fieldset class="pj-group">
                                <legend class="pj-group-title fw-bold text-uppercase">Price Range</legend>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="pj-price-field position-relative">
                                            <span class="position-absolute top-50 translate-middle-y fw-semibold pe-none" aria-hidden="true">₹</span>
                                            <input type="number" min="0" step="1" inputmode="numeric" class="form-control pj-control rounded-pill bg-white" name="min"
                                                   placeholder="Min" aria-label="Minimum price" value="{{ $priceValue($filters['min']) }}">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="pj-price-field position-relative">
                                            <span class="position-absolute top-50 translate-middle-y fw-semibold pe-none" aria-hidden="true">₹</span>
                                            <input type="number" min="0" step="1" inputmode="numeric" class="form-control pj-control rounded-pill bg-white" name="max"
                                                   placeholder="Max" aria-label="Maximum price" value="{{ $priceValue($filters['max']) }}">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <button type="submit" class="btn pj-apply fw-semibold w-100 rounded-pill position-relative overflow-hidden">
                                <i class="bi bi-funnel me-1"></i> Apply Filters
                            </button>
                        </form>
                    </div>
                </div>
            </div>


            {{-- =================================================
                 RESULTS
            ================================================= --}}
            <div class="col-lg-9">

                <div class="pj-head mt-2 mt-lg-0 d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
                    <div>
                        <span class="pg-kicker">{{ $category ? 'Pooja Category' : 'Sacred Rituals' }}</span>
                        <h1 class="pj-title font-serif mb-1">{{ $category?->name ?? ($showSaved ? 'Saved Poojas' : 'All Poojas') }}</h1>
                        @if ($categoryText !== '')<p class="small text-secondary mb-2">{{ $categoryText }}</p>@endif
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <p class="pj-count small mb-0">
                                Showing <strong>{{ $total }}</strong> {{ Str::plural('pooja', $total) }}
                                @if ($filters['search'] !== '')
                                    for “<strong>{{ $filters['search'] }}</strong>”
                                @endif
                            </p>
                            @auth
                                @if ($showSaved)
                                    <a href="{{ route('pooja.index') }}" class="pj-saved-link is-active rounded-pill d-inline-flex align-items-center fw-semibold">
                                        <i class="bi bi-heart-fill"></i> Saved <span data-pj-saved-count>{{ count($savedIds) }}</span>
                                        <i class="bi bi-x-lg ms-1 small"></i>
                                    </a>
                                @else
                                    <a href="{{ route('pooja.index', ['saved' => 1]) }}" class="pj-saved-link rounded-pill d-inline-flex align-items-center fw-semibold">
                                        <i class="bi bi-heart"></i> Saved <span data-pj-saved-count>{{ count($savedIds) }}</span>
                                    </a>
                                @endif
                            @endauth
                            @if ($hasFilters)
                                <a href="{{ route('pooja.index', $showSaved ? ['saved' => 1] : []) }}" class="pj-reset small fw-semibold">
                                    <i class="bi bi-x-circle me-1"></i>Reset
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <label for="sortPoojas" class="pj-sort-label small text-nowrap">Sort by</label>
                        <select id="sortPoojas" name="sort" form="pjFilters" class="form-select pj-control pj-sort rounded-pill bg-white ps-3">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Pooja Grid --}}
                <div class="row g-3 g-lg-4" id="poojas">
                    @forelse ($poojas as $pooja)
                        @php
                            // Real published review average only; without one the card says "No reviews yet".
                            $reviewCount = (int) $pooja['reviews'];
                            $hasReviews = $reviewCount > 0 && $pooja['rating'] !== '—';
                            $ratingValue = $hasReviews ? (float) $pooja['rating'] : 0.0;
                            $isSaved = in_array($pooja['id'], $savedIds, true);
                            $detailsUrl = route('pooja.show', ['slug' => $pooja['slug']]);
                        @endphp

                        <div class="col-6 col-md-6 col-xl-4 pj-col" id="pooja-{{ $pooja['id'] }}">
                            <article class="pj-card position-relative bg-white h-100 rounded-4 overflow-hidden d-flex flex-column">

                                {{-- Image --}}
                                <div class="pj-media position-relative overflow-hidden">
                                    <a href="{{ $detailsUrl }}" class="ratio ratio-16x9 d-block" tabindex="-1" aria-hidden="true">
                                        <img src="{{ $pooja['image'] ?: asset('images/poojas/pooja_6_primary_1792339607.jpg') }}"
                                             class="w-100 h-100 object-fit-cover" alt="" loading="{{ $loop->index < 2 ? 'eager' : 'lazy' }}"
                                             {{ \App\Support\SmallPhoto::attributes($pooja['image'], '(max-width: 767.98px) 44vw, 420px') }}>
                                    </a>
                                    <div class="pj-media-shade position-absolute top-0 start-0 end-0 bottom-0 pe-none" aria-hidden="true"></div>

                                    @if ($pooja['featured'])
                                        <span class="pj-featured z-2 d-inline-flex align-items-center rounded-pill fw-bold position-absolute top-0 start-0 m-2">
                                            <i class="bi bi-stars"></i> Featured
                                        </span>
                                    @endif

                                    @auth
                                        <button type="button" class="pj-wish z-2 text-decoration-none position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                                data-pj-wish="{{ route('pooja.wishlist.toggle', $pooja['id']) }}"
                                                data-pj-name="{{ $pooja['name'] }}"
                                                aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                                aria-label="{{ $isSaved ? 'Remove ' . $pooja['name'] . ' from wishlist' : 'Save ' . $pooja['name'] . ' to wishlist' }}"
                                                title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                                            <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                                        </button>
                                    @else
                                        <a href="{{ route('pooja.wishlist.save', $pooja['id']) }}"
                                           class="pj-wish z-2 text-decoration-none position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center"
                                           aria-label="Log in to save {{ $pooja['name'] }} to your wishlist" title="Log in to save">
                                            <i class="bi bi-heart"></i>
                                        </a>
                                    @endauth
                                </div>

                                {{-- Content: same order as before (tag + location, title, text, reviews, duration, price + button) --}}
                                <div class="pj-body d-flex flex-column flex-grow-1">

                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="pj-tag flex-shrink-0 fw-semibold rounded-pill text-truncate">{{ $pooja['category'] }}</span>
                                        <span class="pj-location text-truncate"><i class="bi bi-geo-alt"></i> {{ $pooja['location'] }}</span>
                                    </div>

                                    <h3 class="pj-name lh-sm font-serif mb-1">
                                        <a href="{{ $detailsUrl }}" class="text-decoration-none">{{ $pooja['name'] }}</a>
                                    </h3>

                                    <p class="pj-desc overflow-hidden mb-2">{{ $pooja['description'] }}</p>

                                    {{-- Rating: average of published reviews (moderated in admin > Reviews) --}}
                                    <div class="pj-stars lh-1 d-flex flex-wrap align-items-center column-gap-2 mb-1">
                                        @if ($hasReviews)
                                            <span class="pj-star-row d-inline-flex" role="img" aria-label="Rated {{ $pooja['rating'] }} out of 5 from {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <i class="bi {{ $ratingValue >= $i ? 'bi-star-fill' : ($ratingValue >= $i - .5 ? 'bi-star-half' : 'bi-star') }}" aria-hidden="true"></i>
                                                @endfor
                                            </span>
                                            <strong class="pj-rating-value">{{ $pooja['rating'] }}</strong>
                                            <span class="pj-rating-count">({{ $reviewCount }} {{ Str::plural('review', $reviewCount) }})</span>
                                        @else
                                            <span class="pj-rating-count">No reviews yet</span>
                                        @endif
                                        {{-- Opens the review form on the pooja page; signed-out visitors log in first --}}
                                        <a href="{{ route('pooja.reviews.write', ['slug' => $pooja['slug']]) }}" class="pg-card-title fw-semibold text-decoration-underline py-2" rel="nofollow">Rate &amp; review<span class="visually-hidden"> {{ $pooja['name'] }}</span></a>
                                    </div>

                                    <div class="pj-meta d-flex flex-wrap align-items-center gap-2 mb-3">
                                        @if ($pooja['duration'])<span class="d-inline-flex align-items-center"><i class="bi bi-clock"></i> {{ $pooja['duration'] }}</span>@endif
                                        <span class="d-inline-flex align-items-center"><i class="bi bi-patch-check"></i> Verified</span>
                                    </div>

                                    {{-- Bottom: price on the left, View Details on the right --}}
                                    <div class="pj-foot mt-auto d-flex align-items-end justify-content-between gap-2">
                                        <div class="pj-price-block">
                                            <small class="pj-from d-block">Starting from</small>
                                            @if ($pooja['has_discount'])
                                                <strong class="pj-price fw-bold">{{ $pooja['currency_symbol'] }}{{ number_format($pooja['discount_price'], 0) }}</strong>
                                                <div class="d-flex flex-wrap align-items-center column-gap-2">
                                                    <span class="pj-was text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $pooja['currency_symbol'] }}{{ number_format($pooja['price'], 0) }}</span>
                                                    @if ($pooja['price'] > 0)
                                                        <span class="pj-off fw-bold">{{ round((($pooja['price'] - $pooja['discount_price']) / $pooja['price']) * 100) }}% OFF</span>
                                                    @endif
                                                </div>
                                            @elseif ($pooja['price'] !== null)
                                                <strong class="pj-price fw-bold">{{ $pooja['currency_symbol'] }}{{ number_format($pooja['price'], 0) }}</strong>
                                            @else
                                                <strong class="pj-price-ask">Contact for pricing</strong>
                                            @endif
                                        </div>

                                        <a href="{{ $detailsUrl }}" class="btn pj-btn flex-shrink-0 fw-semibold rounded-pill text-nowrap position-relative overflow-hidden"
                                           aria-label="View details of {{ $pooja['name'] }}">
                                            View<span class="d-none d-sm-inline">&nbsp;Details</span>
                                            <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="pj-empty bg-white text-center rounded-4 p-5">
                                <span class="pj-empty-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                    <i class="bi {{ $showSaved ? 'bi-heart' : 'bi-search' }}"></i>
                                </span>
                                @if ($showSaved && ! $hasFilters)
                                    <h3 class="h4 font-serif pg-card-title">No saved poojas yet</h3>
                                    <p class="text-secondary mb-4 mx-auto pj-empty-text">Tap the heart on any pooja to save it here for later.</p>
                                @else
                                    <h3 class="h4 font-serif pg-card-title">No matching poojas</h3>
                                    <p class="text-secondary mb-4 mx-auto pj-empty-text">Try removing a filter or two to see more poojas.</p>
                                @endif
                                <a href="{{ route('pooja.index') }}" class="btn pg-btn-maroon rounded-pill px-4">Show all poojas</a>
                            </div>
                        </div>
                    @endforelse
                </div>

                @if ($poojas->hasPages())
                    <div class="pj-pages d-flex justify-content-center mt-5">
                        {{ $poojas->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>


{{-- ============================================================
     WHY BOOK WITH Pooja Go
============================================================ --}}
<section class="pj-why py-5">
    <div class="container py-lg-3">
        <div class="text-center mb-5 pg-reveal">
            <span class="pg-kicker">Our Promise</span>
            <h2 class="pg-title font-serif mb-0">Why Book With Pooja Go?</h2>
            <div class="pg-rule mx-auto mt-3"></div>
        </div>

        <div class="row row-cols-sm-2 row-cols-lg-4 g-4 pg-scroll-row" data-pj-autoscroll>
            @foreach ([
                ['bi-patch-check', 'Authentic Rituals', 'Traditional rituals performed with devotion and care.'],
                ['bi-person-check', 'Trusted Priests', 'Connect with experienced and verified priests.'],
                ['bi-calendar-check', 'Easy Booking', 'Choose your preferred service and schedule with ease.'],
                ['bi-shield-check', 'Secure Payments', 'Safe and convenient payment experience.'],
            ] as $i => [$icon, $heading, $text])
                <div class="col-10 col-sm pg-reveal pg-stagger-{{ $i }}">
                    <div class="pj-benefit bg-white h-100 rounded-4 text-center p-4">
                        <span class="pj-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                        <h3 class="h5 font-serif pg-card-title mb-2">{{ $heading }}</h3>
                        <p class="small text-secondary mb-0">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     FINAL CTA
============================================================ --}}
<section class="py-5">
    <div class="container">
        <div class="pg-cta position-relative overflow-hidden rounded-4 px-4 py-5 p-md-5 pg-reveal">
            <div class="position-relative d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <span class="pg-kicker pg-kicker-light">Need help choosing?</span>
                    <h2 class="font-serif text-white h2 mb-2">Find the right pooja for your occasion.</h2>
                    <p class="pg-hero-lead mb-0">Talk to us and we will suggest a pooja, priest and muhurtham that suits your family.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 gap-sm-3 flex-shrink-0">
                    <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden">
                        Talk to us <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('priest.index') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4">
                        Browse Priests
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('pjFilters');
        if (form) {
            var wide = window.matchMedia('(min-width: 992px)');
            var send = function () { if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); } };

            // Sort applies at once. On computers, ticking a filter applies it too;
            // in the phone panel the customer picks several and taps Apply Filters.
            document.getElementById('sortPoojas')?.addEventListener('change', send);
            form.querySelectorAll('input[type="checkbox"], select').forEach(function (field) {
                field.addEventListener('change', function () { if (wide.matches) send(); });
            });

            form.addEventListener('submit', function () {
                // Keep the address tidy: drop empty fields and the default sort.
                form.querySelectorAll('input[name], select[name]').forEach(function (field) {
                    if (!field.value) { field.disabled = true; }
                });
                var sort = document.getElementById('sortPoojas');
                if (sort && sort.value === 'recommended') { sort.disabled = true; }
                form.classList.add('is-loading');
            });
            // Coming back with the browser's Back button: make the form usable again.
            window.addEventListener('pageshow', function () {
                form.classList.remove('is-loading');
                document.querySelectorAll('#pjFilters [disabled], #sortPoojas[disabled]').forEach(function (field) { field.disabled = false; });
            });
        }

        // Wishlist heart: saved to the customer's account without leaving the page.
        var token = document.querySelector('meta[name="csrf-token"]');
        var counters = document.querySelectorAll('[data-pj-saved-count]');
        var popup = function (btn, title, kind, name) {
            if (!window.pgToast) return;
            var photo = btn && btn.closest('.pj-card').querySelector('.pj-media img');
            window.pgToast(title, { kind: kind, detail: name || '', image: photo ? photo.currentSrc || photo.src : '' });
        };
        @if (session('success'))
            // Back from the login page: the page opens at the saved card, so the message is a popup too.
            window.addEventListener('DOMContentLoaded', function () { popup(null, @json(session('success')), 'saved'); });
        @endif
        document.querySelectorAll('[data-pj-wish]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                btn.disabled = true;
                fetch(btn.getAttribute('data-pj-wish'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!res.ok) throw new Error('failed');
                    return res.json();
                }).then(function (data) {
                    var name = btn.getAttribute('data-pj-name');
                    btn.classList.toggle('is-active', data.saved);
                    btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    btn.setAttribute('aria-label', (data.saved ? 'Remove ' : 'Save ') + name + (data.saved ? ' from wishlist' : ' to wishlist'));
                    btn.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                    btn.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    counters.forEach(function (el) { el.textContent = data.count; });
                    popup(btn, data.saved ? 'Saved to your wishlist' : 'Removed from your wishlist', data.saved ? 'saved' : 'removed', name);
                }).catch(function (e) {
                    if (e.message !== 'session') { popup(null, 'We could not update your wishlist. Please try again.', 'error'); btn.classList.add('is-error'); setTimeout(function () { btn.classList.remove('is-error'); }, 1200); }
                }).finally(function () { btn.disabled = false; });
            });
        });
    })();

    // Phones: "Why Book With Pooja Go?" cards slide on their own every 1.5 seconds.
    // Stops while the customer touches the row, when it is off screen, and with reduced motion.
    (function () {
        var row = document.querySelector('[data-pj-autoscroll]');
        if (!row || row.children.length < 2 || !('IntersectionObserver' in window)) return;
        var phone = window.matchMedia('(max-width: 575.98px)');
        var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var timer = null, resume = null;

        var next = function () {
            if (!phone.matches) return;
            var step = row.children[1].offsetLeft - row.children[0].offsetLeft;
            var atEnd = row.scrollLeft + row.clientWidth >= row.scrollWidth - 4;
            row.scrollTo({ left: atEnd ? 0 : row.scrollLeft + step, behavior: 'smooth' });
        };
        var start = function () { if (!still && !timer && phone.matches) timer = setInterval(next, 1500); };
        var stop = function () { clearInterval(timer); timer = null; };
        var hold = function () { stop(); clearTimeout(resume); };
        var later = function () { clearTimeout(resume); resume = setTimeout(start, 2500); };

        new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting && phone.matches) {
                    // Cards hidden to the side never reach the reveal observer, so show them all.
                    row.querySelectorAll('.pg-reveal').forEach(function (el) { el.classList.add('is-visible'); });
                    start();
                } else { hold(); }
            });
        }, { threshold: 0.3 }).observe(row);

        row.addEventListener('pointerdown', hold, { passive: true });
        row.addEventListener('touchstart', hold, { passive: true });
        row.addEventListener('pointerup', later, { passive: true });
        row.addEventListener('touchend', later, { passive: true });
    })();

    // Gentle reveal on scroll. Content stays visible without JS or with reduced motion.
    (function () {
        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var items = document.querySelectorAll('.pg-reveal');
        document.documentElement.classList.add('pg-js-reveal');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px' });
        items.forEach(function (el) { io.observe(el); });
    })();
</script>
@endpush
