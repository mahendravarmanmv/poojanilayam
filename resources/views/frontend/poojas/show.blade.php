@extends('layouts.app')

@php
    $money = fn ($value) => ($pooja['currency_symbol'] ?? '₹') . number_format((float) $value, (float) $value == floor((float) $value) ? 0 : 2);
    $imageUrl = fn ($path) => $path ? (filter_var($path, FILTER_VALIDATE_URL) ? $path : asset($path)) : null;

    $images = array_values(array_filter(array_map($imageUrl, $pooja['images'] ?? [])));
    $mainImage = $images[0] ?? null;
    $tiers = $pooja['tiers'] ?? [];
    $tier = $pooja['default_tier'] ?? null;
    $hasReviews = $pooja['reviews'] > 0;
    $nextSlot = $pooja['next_slot_date'] ? \Carbon\Carbon::parse($pooja['next_slot_date']) : null;
    $nextSlotLabel = $nextSlot ? ($nextSlot->isToday() ? 'Today' : ($nextSlot->isTomorrow() ? 'Tomorrow' : $nextSlot->format('D, d M'))) : null;
    $bookUrl = route('pooja.book', array_filter([
        'slug' => $pooja['slug'],
        'pricing' => $tier['id'] ?? null,
        'date' => $pooja['next_slot_date'],
    ]));
    $starClass = fn (float $value, int $i) => $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
    $samagriTiers = collect($tiers)->where('includes_samagri', true);
    $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $pooja['description']))));

    // "At a glance" facts: only things this pooja really has (no vague placeholders).
    $facts = array_values(array_filter([
        $pooja['duration'] ? ['bi-hourglass-split', 'Duration', 'About ' . $pooja['duration']] : null,
        ['bi-patch-check', 'Performed by', 'Verified Vedic priests'],
        $tiers ? ['bi-basket2', 'Samagri', $samagriTiers->count() === count($tiers) ? 'Included' : ($samagriTiers->isNotEmpty() ? 'Included in ' . $samagriTiers->pluck('title')->implode(' / ') : 'Arranged by you')] : null,
        $pooja['modes'] ? ['bi-geo-alt', 'Where', implode(' / ', $pooja['modes'])] : null,
        $pooja['temples'] ? ['bi-bank', Str::plural('Temple', count($pooja['temples'])), implode(', ', $pooja['temples'])] : null,
        $pooja['live_available'] ? ['bi-broadcast', 'Live streaming', 'Watch from anywhere'] : null,
        $pooja['prasadam_available'] ? ['bi-gift', 'Prasadam', 'Sent to your address'] : null,
        ['bi-person-heart', 'Sankalpam', 'In your name & gotram'],
    ]));

    $sections = array_values(array_filter([
        ['pdAbout', 'About'],
        $pooja['benefits'] ? ['pdBenefits', 'Benefits'] : null,
        $pooja['procedure'] ? ['pdProcedure', 'Procedure'] : null,
        ($pooja['samagri'] || $pooja['instructions']) ? ['pdSamagri', 'Samagri'] : null,
        ['reviews', 'Reviews'],
    ]));

    // SEO
    $seoUrl = route('pooja.show', ['slug' => $pooja['slug']]);
    $seoTitle = $pooja['name'] . ' – Book Online with Verified Priests | Pooja Go';
    $seoDescription = Str::limit(trim(
        rtrim($pooja['short_description'] ?: 'Book ' . $pooja['name'] . ' online with verified Vedic priests', '.') . '.'
        . ($pooja['duration'] ? ' Duration ' . $pooja['duration'] . '.' : '')
        . ($tier ? ' From ' . $money($tier['final']) . '.' : '')
        . ' Secure booking on Pooja Go.'
    ), 158, '…');
    $seoImage = $mainImage ?: asset('images/favicon.png');

    $productLd = array_filter([
        '@type' => 'Product',
        '@id' => $seoUrl . '#pooja',
        'name' => $pooja['name'],
        'description' => Str::limit(strip_tags($pooja['description'] ?: $seoDescription), 500),
        'image' => $images ?: [$seoImage],
        'sku' => $pooja['code'],
        'category' => $pooja['category'],
        'brand' => ['@type' => 'Brand', 'name' => 'Pooja Go'],
        'url' => $seoUrl,
        'offers' => $tier ? (count($tiers) > 1
            ? [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'INR',
                'lowPrice' => number_format(min(array_column($tiers, 'final')), 2, '.', ''),
                'highPrice' => number_format(max(array_column($tiers, 'final')), 2, '.', ''),
                'offerCount' => count($tiers),
                'availability' => 'https://schema.org/InStock',
                'url' => $seoUrl,
            ]
            : [
                '@type' => 'Offer',
                'priceCurrency' => 'INR',
                'price' => number_format($tier['final'], 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
                'url' => $seoUrl,
            ]) : null,
        'aggregateRating' => $hasReviews ? [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($pooja['rating'], 1),
            'reviewCount' => $pooja['reviews'],
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null,
        'review' => $hasReviews ? array_map(fn ($r) => array_filter([
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r['name']],
            'datePublished' => $r['date_iso'],
            'name' => $r['title'],
            'reviewBody' => $r['text'],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r['rating'], 'bestRating' => 5, 'worstRating' => 1],
        ]), array_slice($reviews, 0, 5)) : null,
    ]);

    $breadcrumbs = array_values(array_filter([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Poojas', 'url' => route('pooja.index')],
        $pooja['category_slug'] ? ['name' => $pooja['category'], 'url' => route('pooja.category', $pooja['category_slug'])] : null,
        ['name' => $pooja['name'], 'url' => $seoUrl],
    ]));

    $structured = [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter([
            $productLd,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($crumb, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ], $breadcrumbs, array_keys($breadcrumbs)),
            ],
            $pooja['procedure'] ? [
                '@type' => 'HowTo',
                'name' => 'How ' . $pooja['name'] . ' is performed',
                'step' => array_map(fn ($step, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'text' => $step], $pooja['procedure'], array_keys($pooja['procedure'])),
            ] : null,
        ])),
    ];
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $pooja['name'] }}">
    @if ($tier)
        <meta property="product:price:amount" content="{{ number_format($tier['final'], 2, '.', '') }}">
        <meta property="product:price:currency" content="INR">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @if ($mainImage)
        <link rel="preload" as="image" href="{{ $mainImage }}" fetchpriority="high">
    @endif
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page" data-pd-page>

    {{-- ============================ HERO: gallery + summary ============================ --}}
    <section class="pd-hero position-relative pb-4 pb-lg-5">
        <div class="container position-relative pt-3">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb pd-crumbs small mb-0">
                    @foreach ($breadcrumbs as $crumb)
                        @if ($loop->last)
                            <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $crumb['name'] }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>

            @if (session('success'))
                <div class="alert pd-flash d-flex align-items-center gap-2 rounded-pill py-2 px-3 small mb-3" role="status">
                    <i class="bi bi-heart-fill" aria-hidden="true"></i> {{ session('success') }}
                </div>
            @endif

            <div class="row g-4 g-xl-5">
                {{-- Gallery --}}
                <div class="col-12 col-lg-6">
                  <div class="pd-gallery-wrap">
                    <div class="pd-gallery position-relative rounded-4 overflow-hidden">
                        <div class="ratio ratio-4x3">
                            @if ($mainImage)
                                <img src="{{ $mainImage }}" class="w-100 h-100 object-fit-cover" alt="{{ $pooja['name'] }}"
                                     width="800" height="600" fetchpriority="high" data-pd-main>
                            @else
                                <div class="pd-placeholder d-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi bi-flower1"></i></div>
                            @endif
                        </div>

                        <div class="position-absolute top-0 start-0 m-3 d-flex flex-wrap gap-2">
                            @if ($pooja['featured'])
                                <span class="pd-badge badge rounded-pill fw-semibold"><i class="bi bi-stars me-1" aria-hidden="true"></i>Popular Pooja</span>
                            @endif
                            @if ($tier && $tier['has_discount'])
                                <span class="pd-badge pd-badge-gold badge rounded-pill fw-semibold" data-pd-off-badge>{{ $tier['percent'] }}% OFF</span>
                            @endif
                        </div>

                        <div class="position-absolute top-0 end-0 m-3 d-flex flex-column gap-2">
                            @auth
                                <button type="button"
                                        class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                        data-pd-wish="{{ route('pooja.wishlist.toggle', $pooja['id']) }}"
                                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                        aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                        title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                                    <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                </button>
                            @else
                                <a href="{{ route('pooja.wishlist.save', ['pooja' => $pooja['id'], 'from' => 'details']) }}"
                                   class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                   aria-label="Log in to save {{ $pooja['name'] }} to your wishlist" title="Log in to save" rel="nofollow">
                                    <i class="bi bi-heart" aria-hidden="true"></i>
                                </a>
                            @endauth
                            <button type="button" class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                    data-pd-share data-title="{{ $pooja['name'] }}" data-url="{{ $seoUrl }}" aria-label="Share this pooja" title="Share">
                                <i class="bi bi-share" aria-hidden="true"></i>
                            </button>
                        </div>

                        @if ($mainImage)
                            <button type="button" class="pd-round position-absolute bottom-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center"
                                    data-bs-toggle="modal" data-bs-target="#pdZoom" aria-label="Enlarge photo">
                                <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>

                    @if (count($images) > 1)
                        <div class="row row-cols-5 g-2 mt-1" role="list" aria-label="{{ $pooja['name'] }} photos">
                            @foreach (array_slice($images, 0, 5) as $index => $image)
                                <div class="col" role="listitem">
                                    <button type="button" class="pd-thumb w-100 p-0 rounded-3 overflow-hidden {{ $index === 0 ? 'is-active' : '' }}"
                                            data-pd-thumb="{{ $image }}" aria-label="Show photo {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}">
                                        <span class="ratio ratio-4x3 d-block">
                                            <img src="{{ $image }}" class="w-100 h-100 object-fit-cover" alt="" loading="lazy" width="160" height="120">
                                        </span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                  </div>
                </div>

                {{-- Summary --}}
                <div class="col-12 col-lg-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        @if ($pooja['category_slug'])
                            <a href="{{ route('pooja.category', $pooja['category_slug']) }}" class="pd-chip rounded-pill">{{ $pooja['category'] }}</a>
                        @else
                            <span class="pd-chip rounded-pill">{{ $pooja['category'] }}</span>
                        @endif
                        @if ($nextSlotLabel)
                            <span class="pd-live small fw-semibold d-inline-flex align-items-center gap-2"><span class="pd-live-dot rounded-circle" aria-hidden="true"></span>Bookings open</span>
                        @endif
                    </div>

                    <h1 class="pd-title font-serif fw-bold mb-2">{{ $pooja['name'] }}</h1>

                    <div class="d-flex flex-wrap align-items-center column-gap-3 row-gap-1 mb-3">
                        @if ($hasReviews)
                            <a href="#reviews" class="pd-rating d-inline-flex align-items-center gap-1">
                                <span class="pd-stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass((float) $pooja['rating'], $i) }}"></i>@endfor</span>
                                <strong>{{ number_format($pooja['rating'], 1) }}</strong>
                                <span class="pd-muted">({{ $pooja['reviews'] }} {{ Str::plural('review', $pooja['reviews']) }})</span>
                            </a>
                        @else
                            <a href="#reviews" class="pd-muted small"><i class="bi bi-star me-1" aria-hidden="true"></i>Be the first to review</a>
                        @endif
                        @if ($pooja['duration'])
                            <span class="pd-muted small"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $pooja['duration'] }}</span>
                        @endif
                    </div>

                    @if ($pooja['short_description'])
                        <p class="pd-lead mb-4">{{ $pooja['short_description'] }}</p>
                    @endif

                    {{-- Packages (radio cards); the price, discount and Book links follow the choice --}}
                    @if ($tiers)
                        <fieldset class="mb-3">
                            <legend class="pd-label text-uppercase fw-semibold mb-2">{{ count($tiers) > 1 ? 'Choose a package' : 'Package' }}</legend>
                            <div class="vstack gap-2">
                                @foreach ($tiers as $option)
                                    <div>
                                        <input type="radio" class="btn-check" name="pd_package" id="pdPkg{{ $option['id'] }}" value="{{ $option['id'] }}"
                                               @checked($option['id'] === ($tier['id'] ?? null)) data-pd-package
                                               data-price="{{ $money($option['final']) }}" data-was="{{ $money($option['amount']) }}"
                                               data-off="{{ $option['has_discount'] ? $option['percent'] . '% OFF' : '' }}"
                                               data-save="{{ $option['has_discount'] ? 'You save ' . $money($option['saving']) : '' }}">
                                        <label for="pdPkg{{ $option['id'] }}" class="pd-pkg d-flex align-items-center gap-3 w-100 rounded-4 px-3 py-2">
                                            <span class="pd-pkg-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                                            <span class="flex-grow-1 pd-minw-0 lh-sm py-1">
                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                    <strong class="pd-pkg-name">{{ $option['title'] }}</strong>
                                                    @if ($option['includes_samagri'])<span class="pd-tag rounded-pill"><i class="bi bi-basket2 me-1" aria-hidden="true"></i>Samagri included</span>@endif
                                                </span>
                                                @if ($option['description'])<span class="d-block small pd-muted mt-1">{{ $option['description'] }}</span>@endif
                                            </span>
                                            <span class="text-end flex-shrink-0 lh-sm">
                                                <strong class="pd-pkg-price d-block">{{ $money($option['final']) }}</strong>
                                                @if ($option['has_discount'])<span class="pd-was small text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $money($option['amount']) }}</span>@endif
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    {{-- Price + actions --}}
                    <div class="pd-buy rounded-4 p-3 p-sm-4" data-pd-cta>
                        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                            <div>
                                <span class="pd-label text-uppercase fw-semibold d-block mb-1">{{ count($tiers) > 1 ? 'Selected package' : 'Price' }}</span>
                                @if ($tier)
                                    <div class="d-flex flex-wrap align-items-baseline column-gap-2">
                                        <span class="pd-price font-serif fw-bold" data-pd-price>{{ $money($tier['final']) }}</span>
                                        <span class="pd-was text-decoration-line-through {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-was><span class="visually-hidden">Was </span><span data-pd-was-value>{{ $money($tier['amount']) }}</span></span>
                                        <span class="pd-save badge rounded-pill {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-save>You save {{ $money($tier['saving']) }}</span>
                                    </div>
                                @else
                                    <span class="pd-price-ask fw-semibold">Contact us for pricing</span>
                                @endif
                                <span class="pd-muted small">{{ $taxNote }}</span>
                            </div>
                            <div class="text-sm-end small">
                                <span class="pd-label text-uppercase fw-semibold d-block mb-1">Next available</span>
                                @if ($nextSlotLabel)
                                    <span class="fw-semibold pd-ink"><i class="bi bi-calendar-check me-1 pd-gold" aria-hidden="true"></i>{{ $nextSlotLabel }}</span>
                                @else
                                    <a href="#availability" class="pd-link" data-pd-check-dates>Check dates</a>
                                @endif
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-12 col-sm-7">
                                <a href="{{ $bookUrl }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill d-inline-flex align-items-center justify-content-center gap-2" data-pd-book rel="nofollow">
                                    Book This Pooja <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div class="col-12 col-sm-5">
                                <a href="#availability" class="btn pd-btn-soft btn-lg w-100 rounded-pill d-inline-flex align-items-center justify-content-center gap-2" data-pd-check-dates>
                                    <i class="bi bi-calendar3" aria-hidden="true"></i> Check Dates
                                </a>
                            </div>
                        </div>
                        <p class="pd-muted small text-center mb-0 mt-3"><i class="bi bi-shield-lock me-1 pd-gold" aria-hidden="true"></i>Secure payment · Booking confirmation by SMS &amp; email</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ At a glance ============================ --}}
    <section class="pd-glance py-4" aria-label="{{ $pooja['name'] }} at a glance">
        <div class="container">
            <div class="row row-cols-2 row-cols-md-4 g-3 g-lg-4">
                @foreach (array_slice($facts, 0, 4) as [$icon, $label, $value])
                    <div class="col">
                        <div class="d-flex align-items-center gap-3">
                            <span class="pd-glance-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                            <span class="lh-sm pd-minw-0">
                                <span class="d-block pd-glance-label small">{{ $label }}</span>
                                <strong class="d-block pd-glance-value">{{ $value }}</strong>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================ Details + sidebar ============================ --}}
    <div class="container py-4 py-lg-5">
        <div class="row g-4 g-xl-5">

            {{-- Sidebar (first on phones so the date check sits right under the summary) --}}
            <aside class="col-12 col-lg-4 order-lg-2">
                <div class="pd-side vstack gap-3">
                    <section id="availability" class="pd-card-box rounded-4 p-3 p-sm-4" aria-labelledby="pdAvailTitle">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="pd-box-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-calendar2-week"></i></span>
                            <div class="lh-sm">
                                <h2 id="pdAvailTitle" class="h6 fw-bold mb-1 pd-ink">Check availability</h2>
                                <span class="pd-muted small">See the open muhurtham slots on a date.</span>
                            </div>
                        </div>
                        {{-- Without JavaScript the form opens the booking page on that date. --}}
                        <form action="{{ route('pooja.book', ['slug' => $pooja['slug']]) }}" method="GET" class="d-flex gap-2" data-pd-avail-form
                              data-endpoint="{{ route('pooja.availability', ['slug' => $pooja['slug']]) }}">
                            <label for="pdDate" class="visually-hidden">Date</label>
                            <input type="date" id="pdDate" name="date" class="form-control pd-input" required
                                   min="{{ \App\Services\Booking\BookingAvailabilityService::today()->toDateString() }}"
                                   max="{{ \App\Services\Booking\BookingAvailabilityService::today()->addYear()->toDateString() }}"
                                   value="{{ $pooja['next_slot_date'] ?? \App\Services\Booking\BookingAvailabilityService::today()->toDateString() }}">
                            @if ($tier)<input type="hidden" name="pricing" value="{{ $tier['id'] }}" data-pd-pricing-input>@endif
                            <button type="submit" class="btn pg-btn-maroon rounded-3 px-3 flex-shrink-0">Check</button>
                        </form>
                        <div class="pd-avail-result mt-3 d-none" data-pd-avail-result aria-live="polite"></div>
                    </section>

                    @if (count($facts) > 4)
                        <section class="pd-card-box rounded-4 p-3 p-sm-4 d-none d-lg-block" aria-labelledby="pdIncludesTitle">
                            <h2 id="pdIncludesTitle" class="h6 fw-bold pd-ink mb-3">What you get</h2>
                            <ul class="list-unstyled vstack gap-3 mb-0 small">
                                @foreach (array_slice($facts, 1) as [$icon, $label, $value])
                                    <li class="d-flex align-items-center gap-3">
                                        <i class="bi {{ $icon }} pd-gold fs-5" aria-hidden="true"></i>
                                        <span class="lh-sm"><span class="pd-muted d-block">{{ $label }}</span><strong class="pd-ink">{{ $value }}</strong></span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <section class="pd-help rounded-4 p-3 p-sm-4 d-none d-lg-block">
                        <h2 class="h6 fw-bold mb-1">Need help choosing?</h2>
                        <p class="small mb-3">Our team can suggest the right pooja, package and muhurtham for you.</p>
                        <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-sm rounded-pill px-3 position-relative overflow-hidden">Talk to us <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    </section>
                </div>
            </aside>

            {{-- Content --}}
            <div class="col-12 col-lg-8 order-lg-1">
                <nav class="pd-tabs sticky-top mb-4" aria-label="On this page">
                    <ul class="nav flex-nowrap overflow-x-auto gap-1 p-1 rounded-pill">
                        @foreach ($sections as [$anchor, $label])
                            <li class="nav-item flex-shrink-0"><a class="nav-link rounded-pill {{ $loop->first ? 'active' : '' }}" href="#{{ $anchor }}" data-pd-tab>{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <section id="pdAbout" class="pd-section mb-5" aria-labelledby="pdAboutTitle">
                    <span class="pg-kicker">The ritual</span>
                    <h2 id="pdAboutTitle" class="pd-h2 font-serif fw-bold mb-2">About {{ $pooja['name'] }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>
                    <div class="pd-prose">
                        @forelse ($paragraphs as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @empty
                            <p>{{ $pooja['name'] }} is performed by our verified Vedic priests with the full sankalpam in your name and gotram.</p>
                        @endforelse
                    </div>
                </section>

                @if ($pooja['benefits'])
                    <section id="pdBenefits" class="pd-section mb-5" aria-labelledby="pdBenefitsTitle">
                        <span class="pg-kicker">Blessings</span>
                        <h2 id="pdBenefitsTitle" class="pd-h2 font-serif fw-bold mb-2">Benefits of this pooja</h2>
                        <div class="pg-rule mb-4" aria-hidden="true"></div>
                        <ul class="list-unstyled row row-cols-1 row-cols-sm-2 g-3 mb-0">
                            @foreach ($pooja['benefits'] as $benefit)
                                <li class="col">
                                    <div class="pd-benefit h-100 d-flex align-items-start gap-3 rounded-4 p-3">
                                        <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-flower2"></i></span>
                                        <span class="pt-1">{{ $benefit }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($pooja['procedure'])
                    <section id="pdProcedure" class="pd-section mb-5" aria-labelledby="pdProcedureTitle">
                        <span class="pg-kicker">Step by step</span>
                        <h2 id="pdProcedureTitle" class="pd-h2 font-serif fw-bold mb-2">How the pooja is performed</h2>
                        <div class="pg-rule mb-4" aria-hidden="true"></div>
                        <ol class="pd-timeline list-unstyled mb-0">
                            @foreach ($pooja['procedure'] as $step)
                                <li class="d-flex gap-3 position-relative">
                                    <span class="pd-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold font-serif">{{ $loop->iteration }}</span>
                                    <span class="pd-step-text pt-2 {{ $loop->last ? '' : 'pb-4' }}">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($pooja['samagri'] || $pooja['instructions'])
                    <section id="pdSamagri" class="pd-section mb-5" aria-labelledby="pdSamagriTitle">
                        <span class="pg-kicker">Be prepared</span>
                        <h2 id="pdSamagriTitle" class="pd-h2 font-serif fw-bold mb-2">Samagri &amp; devotee instructions</h2>
                        <div class="pg-rule mb-4" aria-hidden="true"></div>

                        @if ($pooja['samagri'])
                            <div class="pd-card-box rounded-4 p-3 p-sm-4 mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <h3 class="h6 fw-bold pd-ink mb-0"><i class="bi bi-basket2 pd-gold me-2" aria-hidden="true"></i>Samagri list</h3>
                                    @if ($samagriTiers->isNotEmpty())
                                        <span class="pd-tag rounded-pill">Included in {{ $samagriTiers->count() === count($tiers) ? 'every package' : $samagriTiers->pluck('title')->implode(' / ') }}</span>
                                    @endif
                                </div>
                                <ul class="list-unstyled row row-cols-1 row-cols-sm-2 g-2 mb-0">
                                    @foreach ($pooja['samagri'] as $item)
                                        <li class="col d-flex align-items-baseline gap-2">
                                            <i class="bi bi-check2 pd-gold" aria-hidden="true"></i>
                                            <span>{{ $item['name'] }}@if ($item['quantity']) <span class="pd-muted">· {{ $item['quantity'] }}</span>@endif @if ($item['optional'])<span class="pd-muted fst-italic">(optional)</span>@endif</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($pooja['instructions'])
                            <div class="pd-note d-flex gap-3 rounded-4 p-3 p-sm-4">
                                <i class="bi bi-info-circle fs-5 flex-shrink-0" aria-hidden="true"></i>
                                <div>
                                    <h3 class="h6 fw-bold mb-1">Instructions for devotees</h3>
                                    <p class="mb-0 small">{!! nl2br(e($pooja['instructions'])) !!}</p>
                                </div>
                            </div>
                        @endif
                    </section>
                @endif

                {{-- How booking works --}}
                <section class="pd-section mb-5" aria-labelledby="pdHowTitle">
                    <span class="pg-kicker">Simple &amp; secure</span>
                    <h2 id="pdHowTitle" class="pd-h2 font-serif fw-bold mb-2">How booking works</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>
                    <div class="row row-cols-2 row-cols-md-4 g-3">
                        @foreach ([
                            ['bi-calendar2-check', 'Pick a slot', 'Choose the date, muhurtham and package.'],
                            ['bi-person-vcard', 'Add sankalpam', 'Names, gotram and nakshatram of devotees.'],
                            ['bi-shield-lock', 'Pay securely', 'UPI, cards or net banking.'],
                            ['bi-flower1', 'Receive blessings', 'The priest performs the pooja for you.'],
                        ] as [$icon, $title, $text])
                            <div class="col">
                                <div class="pd-how h-100 rounded-4 p-3 text-center">
                                    <span class="pd-how-no small fw-bold">{{ $loop->iteration }}</span>
                                    <i class="bi {{ $icon }} d-block pd-how-icon mb-2" aria-hidden="true"></i>
                                    <h3 class="h6 fw-bold pd-ink mb-1">{{ $title }}</h3>
                                    <p class="small pd-muted mb-0">{{ $text }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="small pd-muted mt-3 mb-0">Need to change plans? Read our <a href="{{ route('refund') }}" class="pd-link">cancellation &amp; refund policy</a> or <a href="{{ route('support.contact') }}" class="pd-link">contact us</a>.</p>
                </section>

                {{-- Reviews --}}
                <section id="reviews" class="pd-section" aria-labelledby="pdReviewsTitle">
                    <span class="pg-kicker">Devotee experiences</span>
                    <h2 id="pdReviewsTitle" class="pd-h2 font-serif fw-bold mb-2">Reviews &amp; ratings</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @if (session('review_success'))
                        <div class="alert alert-success small rounded-4" role="status">{{ session('review_success') }}</div>
                    @endif
                    @if (session('review_error'))
                        <div class="alert alert-warning small rounded-4" role="alert">{{ session('review_error') }}</div>
                    @endif

                    <div class="row g-4">
                        <div class="col-12 col-md-5">
                            <div class="pd-score-box rounded-4 p-4 text-center">
                                <span class="pd-score font-serif fw-bold d-block">{{ $hasReviews ? number_format($pooja['rating'], 1) : '–' }}</span>
                                <span class="pd-stars d-block mb-1" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass((float) $pooja['rating'], $i) }}"></i>@endfor</span>
                                <span class="small">{{ $hasReviews ? 'Based on ' . $pooja['reviews'] . ' ' . Str::plural('review', $pooja['reviews']) : 'No reviews yet' }}</span>
                                @if ($hasReviews)
                                    <ul class="list-unstyled small mt-3 mb-0 text-start">
                                        @for ($s = 5; $s >= 1; $s--)
                                            @php $n = (int) ($ratingCounts[$s] ?? 0); $pct = $pooja['reviews'] ? (int) round($n / $pooja['reviews'] * 100) : 0; @endphp
                                            <li class="d-flex align-items-center gap-2 mb-1">
                                                <span class="pd-bar-label">{{ $s }} <i class="bi bi-star-fill" aria-hidden="true"></i></span>
                                                <div class="progress flex-grow-1 pd-progress" role="progressbar" aria-label="{{ $s }} star reviews" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar pd-progress-bar pd-w-{{ (int) (round($pct / 5) * 5) }}"></div>
                                                </div>
                                                <span class="pd-bar-count text-end">{{ $n }}</span>
                                            </li>
                                        @endfor
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="col-12 col-md-7">
                            <div class="pd-review-form rounded-4 p-3 p-sm-4 h-100">
                                @auth
                                    @if ($alreadyReviewed)
                                        <p class="small mb-0"><i class="bi bi-check2-circle pd-gold me-1" aria-hidden="true"></i>Thank you, you have already reviewed this pooja. Reviews appear here once approved.</p>
                                    @elseif (! $hasCustomerProfile)
                                        <p class="small mb-0">Please complete your profile to write a review.</p>
                                    @else
                                        <form action="{{ route('pooja.reviews.store', ['slug' => $pooja['slug']]) }}" method="POST" novalidate>
                                            @csrf
                                            <h3 class="h6 fw-bold pd-ink mb-2">Share your experience</h3>
                                            <fieldset class="mb-2">
                                                <legend class="form-label small fw-semibold mb-1">Your rating <span class="text-danger">*</span></legend>
                                                <div class="pd-star-input d-inline-flex flex-row-reverse">
                                                    @for ($star = 5; $star >= 1; $star--)
                                                        <input type="radio" class="visually-hidden" name="rating" id="pdRate{{ $star }}" value="{{ $star }}" @checked((string) old('rating') === (string) $star) required>
                                                        <label for="pdRate{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">{{ $star }} {{ Str::plural('star', $star) }}</span></label>
                                                    @endfor
                                                </div>
                                                @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                            </fieldset>
                                            <div class="mb-2">
                                                <label for="pdReviewTitle" class="form-label small fw-semibold mb-1">Title <span class="pd-muted fw-normal">(optional)</span></label>
                                                <input type="text" id="pdReviewTitle" name="title" maxlength="150" value="{{ old('title') }}" class="form-control pd-input @error('title') is-invalid @enderror" placeholder="Sum up your experience">
                                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="mb-3">
                                                <label for="pdReviewText" class="form-label small fw-semibold mb-1">Your review <span class="pd-muted fw-normal">(optional)</span></label>
                                                <textarea id="pdReviewText" name="review_text" rows="3" maxlength="2000" class="form-control pd-input @error('review_text') is-invalid @enderror" placeholder="How was the pooja, the priest and the arrangements?">{{ old('review_text') }}</textarea>
                                                @error('review_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-3">
                                                <button type="submit" class="btn pg-btn-maroon rounded-pill px-4">Submit Review</button>
                                                <span class="pd-muted small">Reviews are checked before they appear.</span>
                                            </div>
                                        </form>
                                    @endif
                                @else
                                    <div class="h-100 d-flex flex-column justify-content-center text-center text-md-start">
                                        <i class="bi bi-chat-heart pd-gold fs-2 mb-2" aria-hidden="true"></i>
                                        <h3 class="h6 fw-bold pd-ink mb-1">Booked this pooja?</h3>
                                        <p class="small pd-muted mb-3">Log in to share your experience and help other devotees.</p>
                                        <div><a href="{{ route('login') }}" class="btn pd-btn-soft rounded-pill px-4" rel="nofollow">Log in to review</a></div>
                                    </div>
                                @endauth
                            </div>
                        </div>
                    </div>

                    @if ($reviews)
                        <div class="vstack gap-3 mt-4">
                            @foreach ($reviews as $review)
                                <article class="pd-review rounded-4 p-3 p-sm-4 {{ $loop->index >= 4 ? 'd-none' : '' }}" data-pd-review-more="{{ $loop->index >= 4 ? '1' : '0' }}">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <span class="pd-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $review['initial'] }}</span>
                                        <div class="flex-grow-1 lh-sm pd-minw-0">
                                            <strong class="pd-ink">{{ $review['name'] }}</strong>
                                            @if ($review['verified'])<span class="pd-verified small ms-1 text-nowrap"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified booking</span>@endif
                                            <div class="pd-muted small">{{ $review['date'] }}</div>
                                        </div>
                                        <span class="pd-stars small flex-shrink-0" role="img" aria-label="Rated {{ $review['rating'] }} out of 5">
                                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $review['rating'] >= $i ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                                        </span>
                                    </div>
                                    @if ($review['title'])<h3 class="h6 fw-bold pd-ink mb-1">{{ $review['title'] }}</h3>@endif
                                    @if ($review['text'])<p class="small mb-0 pd-review-text">{!! nl2br(e($review['text'])) !!}</p>@endif
                                </article>
                            @endforeach
                        </div>
                        @if (count($reviews) > 4)
                            <button type="button" class="btn pd-btn-soft rounded-pill px-4 mt-3" data-pd-more-reviews>Show all {{ count($reviews) }} reviews</button>
                        @endif
                    @endif
                </section>
            </div>
        </div>
    </div>

    {{-- ============================ You May Also Like ============================ --}}
    @if ($relatedPoojas)
        <section class="pd-related-band py-5" aria-labelledby="pdRelatedTitle">
            <div class="container">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                    <div>
                        <span class="pg-kicker">Explore more</span>
                        <h2 id="pdRelatedTitle" class="pd-h2 font-serif fw-bold mb-0">You may also like</h2>
                    </div>
                    <a href="{{ route('pooja.index') }}" class="btn pd-btn-soft btn-sm rounded-pill px-3 flex-shrink-0">View all<span class="d-none d-sm-inline"> poojas</span> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>

                <div class="row flex-nowrap flex-md-wrap overflow-x-auto pd-related g-3 pb-2" role="list">
                    @foreach ($relatedPoojas as $related)
                        @php $relUrl = route('pooja.show', ['slug' => $related['slug']]); $relImage = $imageUrl($related['image']); @endphp
                        <div class="col-8 col-sm-5 col-md-6 col-lg-3" role="listitem">
                            <article class="pd-rel-card h-100 bg-white rounded-4 overflow-hidden position-relative">
                                <div class="ratio ratio-4x3 pd-rel-media">
                                    @if ($relImage)
                                        <img src="{{ $relImage }}" class="w-100 h-100 object-fit-cover" alt="" loading="lazy" width="400" height="300">
                                    @else
                                        <span class="pd-placeholder d-flex align-items-center justify-content-center"><i class="bi bi-flower1"></i></span>
                                    @endif
                                </div>
                                @auth
                                    <button type="button" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $related['saved'] ? 'is-active' : '' }}"
                                            data-pd-wish="{{ route('pooja.wishlist.toggle', $related['id']) }}"
                                            aria-pressed="{{ $related['saved'] ? 'true' : 'false' }}"
                                            aria-label="{{ $related['saved'] ? 'Remove ' . $related['name'] . ' from wishlist' : 'Save ' . $related['name'] . ' to wishlist' }}">
                                        <i class="bi {{ $related['saved'] ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <a href="{{ route('pooja.wishlist.save', $related['id']) }}" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center"
                                       aria-label="Log in to save {{ $related['name'] }} to your wishlist" rel="nofollow"><i class="bi bi-heart" aria-hidden="true"></i></a>
                                @endauth
                                <div class="p-3">
                                    <span class="pd-rel-cat small d-block mb-1 text-truncate">{{ $related['category'] }}</span>
                                    <h3 class="pd-rel-name font-serif fw-bold mb-1 text-truncate"><a href="{{ $relUrl }}" class="stretched-link">{{ $related['name'] }}</a></h3>
                                    <div class="d-flex align-items-center justify-content-between gap-2 small">
                                        <span class="d-flex flex-wrap align-items-baseline column-gap-2">
                                            @if ($related['has_discount'])
                                                <strong class="pd-rel-price">{{ $related['currency_symbol'] }}{{ number_format($related['discount_price'], 0) }}</strong>
                                                <span class="pd-was text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $related['currency_symbol'] }}{{ number_format($related['price'], 0) }}</span>
                                            @elseif ($related['price'] !== null)
                                                <strong class="pd-rel-price">{{ $related['currency_symbol'] }}{{ number_format($related['price'], 0) }}</strong>
                                            @else
                                                <span class="pd-muted">Contact for price</span>
                                            @endif
                                        </span>
                                        @if ((int) $related['reviews'] > 0)
                                            <span class="text-nowrap"><i class="bi bi-star-fill pd-star" aria-hidden="true"></i> {{ $related['rating'] }}</span>
                                        @else
                                            <span class="pd-muted text-nowrap">{{ $related['duration'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>

{{-- ============================ Sticky booking bar ============================ --}}
<div class="pd-bar fixed-bottom" data-pd-bar aria-hidden="true">
    <div class="container d-flex align-items-center gap-2 gap-sm-3 py-2">
        @if ($mainImage)
            <img src="{{ $mainImage }}" class="pd-bar-thumb rounded-3 object-fit-cover flex-shrink-0 d-none d-sm-block" alt="" width="48" height="48" loading="lazy">
        @endif
        <div class="flex-grow-1 pd-minw-0 lh-sm">
            <div class="pd-bar-name fw-semibold text-truncate">{{ $pooja['name'] }}</div>
            @if ($tier)
                <div class="d-flex align-items-baseline flex-wrap column-gap-2">
                    <strong class="pd-bar-price" data-pd-price>{{ $money($tier['final']) }}</strong>
                    <span class="pd-bar-was small text-decoration-line-through {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-was><span data-pd-was-value>{{ $money($tier['amount']) }}</span></span>
                </div>
            @endif
        </div>
        <a href="#availability" class="btn pg-btn-ghost rounded-pill d-none d-md-inline-flex align-items-center gap-2 flex-shrink-0" tabindex="-1" data-pd-check-dates>
            <i class="bi bi-calendar3" aria-hidden="true"></i> Check Dates
        </a>
        <a href="{{ $bookUrl }}" class="btn pg-btn-gold rounded-pill flex-shrink-0 px-3 px-sm-4 position-relative overflow-hidden" tabindex="-1" data-pd-book rel="nofollow">Book Now</a>
    </div>
</div>

<div class="pd-toast position-fixed start-50 translate-middle-x rounded-pill px-3 py-2 small" role="status" aria-live="polite" data-pd-toast></div>

@if ($mainImage)
    <div class="modal fade" id="pdZoom" tabindex="-1" aria-label="{{ $pooja['name'] }} photo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent border-0">
                <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" aria-label="Close"></button>
                <img src="{{ $mainImage }}" class="img-fluid rounded-4" alt="{{ $pooja['name'] }}" data-pd-zoom-img loading="lazy">
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        var page = document.querySelector('[data-pd-page]');
        if (!page) return;
        var token = document.querySelector('meta[name="csrf-token"]');
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var toastEl = document.querySelector('[data-pd-toast]');
        var toastTimer;
        var toast = function (text) {
            if (!toastEl) return;
            toastEl.textContent = text;
            toastEl.classList.add('is-visible');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 2200);
        };

        // Gallery thumbnails -> main photo (and the zoom view).
        var main = document.querySelector('[data-pd-main]');
        var zoomImg = document.querySelector('[data-pd-zoom-img]');
        document.querySelectorAll('[data-pd-thumb]').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                var src = thumb.getAttribute('data-pd-thumb');
                if (main) main.src = src;
                if (zoomImg) zoomImg.src = src;
                document.querySelectorAll('[data-pd-thumb]').forEach(function (t) {
                    t.classList.toggle('is-active', t === thumb);
                    t.setAttribute('aria-current', t === thumb ? 'true' : 'false');
                });
            });
        });

        // Package choice -> price, saving, the OFF badge and the Book links.
        var currentPricing = (document.querySelector('[data-pd-package]:checked') || {}).value || null;
        var setBookLinks = function (pricingId, date) {
            document.querySelectorAll('[data-pd-book]').forEach(function (link) {
                var url = new URL(link.href, window.location.origin);
                if (pricingId) url.searchParams.set('pricing', pricingId);
                if (date) url.searchParams.set('date', date);
                link.href = url.toString();
            });
            var hidden = document.querySelector('[data-pd-pricing-input]');
            if (hidden && pricingId) hidden.value = pricingId;
        };
        document.querySelectorAll('[data-pd-package]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (!radio.checked) return;
                currentPricing = radio.value;
                var save = radio.getAttribute('data-save');
                var off = radio.getAttribute('data-off');
                document.querySelectorAll('[data-pd-price]').forEach(function (el) { el.textContent = radio.getAttribute('data-price'); });
                document.querySelectorAll('[data-pd-was]').forEach(function (el) { el.classList.toggle('d-none', !save); });
                document.querySelectorAll('[data-pd-was-value]').forEach(function (el) { el.textContent = radio.getAttribute('data-was'); });
                document.querySelectorAll('[data-pd-save]').forEach(function (el) { el.textContent = save; el.classList.toggle('d-none', !save); });
                document.querySelectorAll('[data-pd-off-badge]').forEach(function (el) { el.textContent = off; el.classList.toggle('d-none', !off); });
                setBookLinks(radio.value, null);
            });
        });

        // Wishlist hearts (photo and related cards).
        document.querySelectorAll('[data-pd-wish]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                var url = btn.getAttribute('data-pd-wish');
                var twins = document.querySelectorAll('[data-pd-wish="' + url + '"]');
                twins.forEach(function (b) { b.disabled = true; });
                fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!res.ok) throw new Error('failed');
                    return res.json();
                }).then(function (data) {
                    twins.forEach(function (b) {
                        b.classList.toggle('is-active', data.saved);
                        b.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                        var label = b.getAttribute('aria-label') || '';
                        b.setAttribute('aria-label', data.saved ? label.replace(/^Save (.*) to wishlist$/, 'Remove $1 from wishlist').replace(/^Save to wishlist$/, 'Remove from wishlist')
                                                               : label.replace(/^Remove (.*) from wishlist$/, 'Save $1 to wishlist').replace(/^Remove from wishlist$/, 'Save to wishlist'));
                        if (b.hasAttribute('title')) b.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                        b.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    });
                    toast(data.saved ? 'Saved to your wishlist' : 'Removed from your wishlist');
                }).catch(function (e) {
                    if (e.message !== 'session') twins.forEach(function (b) { b.classList.add('is-error'); setTimeout(function () { b.classList.remove('is-error'); }, 1200); });
                }).finally(function () { twins.forEach(function (b) { b.disabled = false; }); });
            });
        });

        // Share: the phone's share sheet, else copy the link.
        var share = document.querySelector('[data-pd-share]');
        if (share) share.addEventListener('click', function () {
            var data = { title: share.getAttribute('data-title'), url: share.getAttribute('data-url') };
            if (navigator.share) { navigator.share(data).catch(function () {}); return; }
            if (navigator.clipboard) {
                navigator.clipboard.writeText(data.url).then(function () { toast('Link copied'); }, function () { toast(data.url); });
            } else {
                toast(data.url);
            }
        });

        // Availability: the open slots of a date without leaving the page.
        var form = document.querySelector('[data-pd-avail-form]');
        var result = document.querySelector('[data-pd-avail-result]');
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var bookHref = function (base) {
            var url = new URL(base, window.location.origin);
            if (currentPricing) url.searchParams.set('pricing', currentPricing);
            return url.toString();
        };
        var check = function (date) {
            var btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            result.classList.remove('d-none');
            result.innerHTML = '<div class="pd-muted small"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Checking slots…</div>';
            fetch(form.getAttribute('data-endpoint') + '?date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (res) { if (!res.ok) throw res; return res.json(); })
                .then(function (data) {
                    if (data.slots.length) {
                        var pills = data.slots.map(function (s) {
                            return '<span class="pd-slot rounded-pill">' + esc(s.time) + (s.left <= 2 ? ' <span class="pd-slot-left">· ' + esc(s.left) + ' left</span>' : '') + '</span>';
                        }).join('');
                        result.innerHTML = '<p class="small fw-semibold pd-ink mb-2"><i class="bi bi-check-circle-fill pd-ok me-1" aria-hidden="true"></i>' + data.slots.length + ' slot' + (data.slots.length > 1 ? 's' : '') + ' open on ' + esc(data.date_label) + '</p>'
                            + '<div class="d-flex flex-wrap gap-2 mb-3">' + pills + '</div>'
                            + '<a class="btn pg-btn-maroon btn-sm rounded-pill px-3 w-100" rel="nofollow" href="' + esc(bookHref(data.book_url)) + '">Book for ' + esc(data.date_label) + ' <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>';
                        setBookLinks(null, data.date);
                    } else {
                        result.innerHTML = '<p class="small mb-0"><i class="bi bi-calendar-x me-1 text-danger" aria-hidden="true"></i>No open slots on ' + esc(data.date_label) + '.'
                            + (data.next_date ? ' Next available: <button type="button" class="btn btn-link pd-link p-0 align-baseline small" data-pd-next="' + esc(data.next_date) + '">' + esc(data.next_date_label) + '</button>' : ' Please try another date or contact us.')
                            + '</p>';
                    }
                })
                .catch(function () {
                    result.innerHTML = '<p class="small text-danger mb-0">Could not check this date. Please pick a date from today onwards and try again.</p>';
                })
                .finally(function () { btn.disabled = false; });
        };
        if (form && result && window.fetch) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var input = form.querySelector('input[type="date"]');
                if (!input.value) { input.reportValidity(); return; }
                check(input.value);
            });
            result.addEventListener('click', function (e) {
                var next = e.target.closest('[data-pd-next]');
                if (!next) return;
                form.querySelector('input[type="date"]').value = next.getAttribute('data-pd-next');
                check(next.getAttribute('data-pd-next'));
            });
        }

        // "Check Dates" buttons: scroll to the box and focus the date.
        document.querySelectorAll('[data-pd-check-dates]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                var box = document.getElementById('availability');
                if (!box) return;
                e.preventDefault();
                box.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                var input = box.querySelector('input[type="date"]');
                if (input) setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
            });
        });

        var more = document.querySelector('[data-pd-more-reviews]');
        if (more) more.addEventListener('click', function () {
            document.querySelectorAll('[data-pd-review-more="1"]').forEach(function (r) { r.classList.remove('d-none'); });
            more.remove();
        });

        // Section tabs: highlight the section in view.
        var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-pd-tab]'));
        if (tabs.length && 'IntersectionObserver' in window) {
            var setActive = function (id) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('href') === '#' + id;
                    t.classList.toggle('active', on);
                    if (on) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
                });
            };
            var spy = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) { if (entry.isIntersecting) setActive(entry.target.id); });
            }, { rootMargin: '-35% 0px -60% 0px' });
            tabs.forEach(function (t) { var s = document.querySelector(t.getAttribute('href')); if (s) spy.observe(s); });
        }

        // Sticky booking bar: shown once the main buttons scroll out of view.
        var bar = document.querySelector('[data-pd-bar]');
        var cta = document.querySelector('[data-pd-cta]');
        if (bar && cta && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                var show = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
                bar.classList.toggle('is-visible', show);
                bar.setAttribute('aria-hidden', show ? 'false' : 'true');
                bar.querySelectorAll('a').forEach(function (a) { a.tabIndex = show ? 0 : -1; });
                document.body.classList.toggle('pd-bar-on', show);
            }).observe(cta);
        }
    })();
</script>
@endpush
