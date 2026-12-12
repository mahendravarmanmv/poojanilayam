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
    $bookUrl = route('pooja.book', array_filter([
        'slug' => $pooja['slug'],
        'pricing' => $tier['id'] ?? null,
        'date' => $pooja['next_slot_date'],
    ]));
    $starClass = fn (float $value, int $i) => $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');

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
        '@graph' => [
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
        ],
    ];

    // Open the reviews panel after a review was sent or failed validation.
    $openReviews = session()->has('review_success') || session()->has('review_error') || $errors->hasAny(['rating', 'title', 'review_text']);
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
<div class="pd-page pb-5" data-pd-page>
    <div class="container pt-3 pt-lg-4">

        @if (session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 rounded-4 py-2 small" role="status">
                <i class="bi bi-heart-fill text-danger" aria-hidden="true"></i> {{ session('success') }}
            </div>
        @endif

        {{-- ============================ TOP: gallery + summary ============================ --}}
        <div class="row g-4 g-xl-5">

            {{-- Gallery --}}
            <div class="col-12 col-md-6">
                <div class="pd-gallery position-relative rounded-4 overflow-hidden">
                    <div class="ratio ratio-4x3">
                        @if ($mainImage)
                            <img src="{{ $mainImage }}" class="w-100 h-100 object-fit-cover" alt="{{ $pooja['name'] }}"
                                 width="800" height="600" fetchpriority="high" data-pd-main>
                        @else
                            <div class="pd-placeholder d-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi bi-flower1"></i></div>
                        @endif
                    </div>

                    @if ($pooja['featured'])
                        <span class="pd-badge position-absolute top-0 start-0 m-3 badge rounded-pill fw-semibold">Featured</span>
                    @endif

                    @auth
                        <button type="button"
                                class="pd-heart position-absolute top-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                data-pd-wish="{{ route('pooja.wishlist.toggle', $pooja['id']) }}"
                                aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                            <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                        </button>
                    @else
                        <a href="{{ route('pooja.wishlist.save', ['pooja' => $pooja['id'], 'from' => 'details']) }}"
                           class="pd-heart position-absolute top-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center text-decoration-none"
                           aria-label="Log in to save {{ $pooja['name'] }} to your wishlist" title="Log in to save" rel="nofollow">
                            <i class="bi bi-heart" aria-hidden="true"></i>
                        </a>
                    @endauth

                    @if ($mainImage)
                        <button type="button" class="pd-zoom position-absolute bottom-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center"
                                data-bs-toggle="modal" data-bs-target="#pdZoom" aria-label="Enlarge image">
                            <i class="bi bi-zoom-in" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                @if (count($images) > 1)
                    <div class="row row-cols-5 g-2 mt-1" role="list" aria-label="{{ $pooja['name'] }} photos">
                        @foreach (array_slice($images, 0, 5) as $index => $image)
                            <div class="col" role="listitem">
                                <button type="button" class="pd-thumb w-100 p-0 rounded-3 overflow-hidden {{ $index === 0 ? 'is-active' : '' }}"
                                        data-pd-thumb="{{ $image }}" aria-label="Show photo {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}">
                                    <span class="ratio ratio-1x1 d-block">
                                        <img src="{{ $image }}" class="w-100 h-100 object-fit-cover" alt="" loading="lazy" width="120" height="120">
                                    </span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Summary --}}
            <div class="col-12 col-md-6">
                @if ($pooja['category_slug'])
                    <a href="{{ route('pooja.category', $pooja['category_slug']) }}" class="pd-eyebrow text-uppercase fw-semibold small text-decoration-none">{{ $pooja['category'] }}</a>
                @else
                    <span class="pd-eyebrow text-uppercase fw-semibold small">{{ $pooja['category'] }}</span>
                @endif

                <h1 class="pd-title font-serif fw-bold mt-1 mb-2">{{ $pooja['name'] }}</h1>

                <div class="d-flex flex-wrap align-items-center column-gap-2 row-gap-1 small mb-3">
                    @if ($hasReviews)
                        <a href="#reviews" class="pd-rating d-inline-flex align-items-center gap-1 text-decoration-none" data-pd-open-reviews>
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            <strong>{{ number_format($pooja['rating'], 1) }}</strong>
                            <span class="pd-muted">({{ $pooja['reviews'] }} {{ Str::plural('review', $pooja['reviews']) }})</span>
                        </a>
                    @else
                        <a href="#reviews" class="pd-muted text-decoration-none" data-pd-open-reviews><i class="bi bi-star me-1" aria-hidden="true"></i>No reviews yet</a>
                    @endif
                    @if ($pooja['duration'])
                        <span class="pd-dot" aria-hidden="true"></span>
                        <span class="pd-muted"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $pooja['duration'] }}</span>
                    @endif
                    @if ($pooja['code'])
                        <span class="pd-dot d-none d-xl-inline-block" aria-hidden="true"></span>
                        <span class="pd-muted d-none d-xl-inline">Code: {{ $pooja['code'] }}</span>
                    @endif
                </div>

                {{-- Price (follows the package chosen below) --}}
                <div class="mb-1" data-pd-price-block>
                    @if ($tier)
                        <div class="d-flex flex-wrap align-items-center column-gap-2 row-gap-1">
                            <span class="pd-price fw-bold" data-pd-price>{{ $money($tier['final']) }}</span>
                            <span class="pd-was text-decoration-line-through {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-was>
                                <span class="visually-hidden">Was </span>{{ $money($tier['amount']) }}
                            </span>
                            <span class="pd-save badge rounded-pill fw-semibold {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-save>
                                Save {{ $money($tier['saving']) }} ({{ $tier['percent'] }}% OFF)
                            </span>
                        </div>
                    @else
                        <span class="pd-price-ask fw-semibold">Contact us for pricing</span>
                    @endif
                </div>
                <p class="pd-muted small mb-3">{{ $taxNote }}</p>

                @if ($pooja['short_description'])
                    <p class="pd-lead mb-3">{{ $pooja['short_description'] }}</p>
                @endif

                <div class="mb-3">
                    @if ($nextSlot)
                        <span class="pd-status pd-status-ok d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold">
                            <span class="pd-status-dot rounded-circle" aria-hidden="true"></span>
                            Bookings open · Next slot {{ $nextSlot->isToday() ? 'today' : ($nextSlot->isTomorrow() ? 'tomorrow' : $nextSlot->format('D, d M')) }}
                        </span>
                    @else
                        <span class="pd-status pd-status-ok d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold">
                            <span class="pd-status-dot rounded-circle" aria-hidden="true"></span>
                            Available for booking
                        </span>
                    @endif
                </div>

                {{-- Package + wishlist --}}
                @if ($tiers)
                    <label for="pdPackage" class="form-label small fw-semibold mb-1">Package</label>
                @endif
                <div class="d-flex align-items-center gap-2 mb-3">
                    @if (count($tiers) > 1)
                        <select id="pdPackage" class="form-select pd-select" data-pd-package>
                            @foreach ($tiers as $option)
                                <option value="{{ $option['id'] }}" @selected($option['id'] === ($tier['id'] ?? null))
                                        data-price="{{ $money($option['final']) }}"
                                        data-was="{{ $money($option['amount']) }}"
                                        data-save="{{ $option['has_discount'] ? 'Save ' . $money($option['saving']) . ' (' . $option['percent'] . '% OFF)' : '' }}">
                                    {{ $option['title'] }} – {{ $money($option['final']) }}{{ $option['includes_samagri'] ? ' · with samagri' : '' }}
                                </option>
                            @endforeach
                        </select>
                    @elseif ($tier)
                        <div id="pdPackage" class="pd-package-single rounded-3 small px-3 py-2">
                            <strong>{{ $tier['title'] }}</strong>
                            @if ($tier['includes_samagri'])<span class="pd-muted"> · Samagri included</span>@endif
                        </div>
                    @endif

                    @auth
                        <button type="button"
                                class="pd-heart-outline ms-auto rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $isSaved ? 'is-active' : '' }}"
                                data-pd-wish="{{ route('pooja.wishlist.toggle', $pooja['id']) }}"
                                aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                            <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                        </button>
                    @else
                        <a href="{{ route('pooja.wishlist.save', ['pooja' => $pooja['id'], 'from' => 'details']) }}"
                           class="pd-heart-outline ms-auto rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 text-decoration-none"
                           aria-label="Log in to save {{ $pooja['name'] }} to your wishlist" title="Log in to save" rel="nofollow">
                            <i class="bi bi-heart" aria-hidden="true"></i>
                        </a>
                    @endauth
                </div>

                <div class="row g-2" data-pd-cta>
                    <div class="col-6">
                        <a href="#availability" class="btn btn-pn-outline btn-lg w-100 pd-btn d-inline-flex align-items-center justify-content-center gap-2" data-pd-check-dates>
                            <i class="bi bi-calendar3" aria-hidden="true"></i> Check Dates
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ $bookUrl }}" class="btn btn-pn btn-lg w-100 pd-btn" data-pd-book rel="nofollow">Book Now</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================ Trust badges ============================ --}}
        <div class="pd-trust rounded-4 mt-4 px-3 py-3">
            <div class="row row-cols-2 row-cols-lg-4 g-3">
                @foreach ([
                    ['bi-patch-check', 'Verified', 'Vedic Priests'],
                    ['bi-book', 'Authentic', 'Vedic Rituals'],
                    ['bi-shield-lock', 'Secure', 'Online Payments'],
                    ['bi-person-heart', 'Sankalpam', 'In Your Name'],
                ] as [$icon, $line1, $line2])
                    <div class="col">
                        <div class="d-flex align-items-center gap-2">
                            <span class="pd-trust-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                            <span class="pd-trust-text small lh-sm">{{ $line1 }}<br>{{ $line2 }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ============================ Availability check ============================ --}}
        <section id="availability" class="pd-avail rounded-4 mt-3 p-3 p-md-4" aria-labelledby="pdAvailTitle">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="d-flex align-items-start gap-3">
                        <span class="pd-avail-icon flex-shrink-0" aria-hidden="true"><i class="bi bi-calendar-check"></i></span>
                        <div>
                            <h2 id="pdAvailTitle" class="h6 fw-bold mb-1">Check slot availability</h2>
                            <p class="pd-muted small mb-0">Pick a date to see the open time slots for this pooja.</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    {{-- Without JavaScript the form opens the booking page on that date. --}}
                    <form action="{{ route('pooja.book', ['slug' => $pooja['slug']]) }}" method="GET" class="d-flex gap-2" data-pd-avail-form
                          data-endpoint="{{ route('pooja.availability', ['slug' => $pooja['slug']]) }}">
                        <label for="pdDate" class="visually-hidden">Date</label>
                        <div class="input-group">
                            <span class="input-group-text pd-input-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                            <input type="date" id="pdDate" name="date" class="form-control pd-input" required
                                   min="{{ today()->toDateString() }}" max="{{ today()->addYear()->toDateString() }}"
                                   value="{{ $pooja['next_slot_date'] ?? today()->toDateString() }}">
                        </div>
                        @if ($tier)<input type="hidden" name="pricing" value="{{ $tier['id'] }}" data-pd-pricing-input>@endif
                        <button type="submit" class="btn btn-pn px-4 flex-shrink-0">Check</button>
                    </form>
                </div>
            </div>
            <div class="pd-avail-result mt-3 d-none" data-pd-avail-result aria-live="polite"></div>
        </section>

        {{-- ============================ Details accordion ============================ --}}
        <div class="accordion pd-accordion rounded-4 mt-3" id="pdInfo">

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdDesc" aria-expanded="false" aria-controls="pdDesc">
                        <i class="bi bi-file-earmark-text pd-acc-icon" aria-hidden="true"></i> Pooja Description
                    </button>
                </h2>
                <div id="pdDesc" class="accordion-collapse collapse">
                    <div class="accordion-body pd-prose">
                        @forelse (preg_split('/\R{2,}/', $pooja['description']) as $paragraph)
                            @if (trim($paragraph) !== '')<p>{!! nl2br(e(trim($paragraph))) !!}</p>@endif
                        @empty
                            <p>Details of this pooja will be added soon.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdFacts" aria-expanded="false" aria-controls="pdFacts">
                        <i class="bi bi-info-square pd-acc-icon" aria-hidden="true"></i> Pooja Information
                    </button>
                </h2>
                <div id="pdFacts" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        <dl class="row small mb-0 pd-facts">
                            <dt class="col-5 col-sm-4">Category</dt><dd class="col-7 col-sm-8">{{ $pooja['category'] }}</dd>
                            @if ($pooja['duration'])<dt class="col-5 col-sm-4">Duration</dt><dd class="col-7 col-sm-8">About {{ $pooja['duration'] }}</dd>@endif
                            @if ($pooja['modes'])<dt class="col-5 col-sm-4">Mode</dt><dd class="col-7 col-sm-8">{{ implode(' / ', $pooja['modes']) }}</dd>@endif
                            @if ($pooja['temples'])<dt class="col-5 col-sm-4">{{ Str::plural('Temple', count($pooja['temples'])) }}</dt><dd class="col-7 col-sm-8">{{ implode(', ', $pooja['temples']) }}</dd>@endif
                            @if ($tiers)
                                <dt class="col-5 col-sm-4">{{ Str::plural('Package', count($tiers)) }}</dt>
                                <dd class="col-7 col-sm-8">
                                    @foreach ($tiers as $option)
                                        <span class="d-block {{ $loop->last ? '' : 'mb-1' }}">{{ $option['title'] }}: {{ $money($option['final']) }}{{ $option['includes_samagri'] ? ', samagri included' : '' }}@if ($option['description'])<span class="d-block pd-muted">{{ $option['description'] }}</span>@endif</span>
                                    @endforeach
                                </dd>
                            @endif
                            <dt class="col-5 col-sm-4">Live streaming</dt><dd class="col-7 col-sm-8">{{ $pooja['live_available'] ? 'Available' : 'Not available' }}</dd>
                            <dt class="col-5 col-sm-4">Recording</dt><dd class="col-7 col-sm-8">{{ $pooja['recording_available'] ? 'Available' : 'Not available' }}</dd>
                            <dt class="col-5 col-sm-4">Prasadam</dt><dd class="col-7 col-sm-8">{{ $pooja['prasadam_available'] ? 'Available' : 'Not available' }}</dd>
                            @if ($pooja['code'])<dt class="col-5 col-sm-4">Pooja code</dt><dd class="col-7 col-sm-8 mb-0">{{ $pooja['code'] }}</dd>@endif
                        </dl>
                    </div>
                </div>
            </div>

            @if ($pooja['benefits'])
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdBenefits" aria-expanded="false" aria-controls="pdBenefits">
                            <i class="bi bi-stars pd-acc-icon" aria-hidden="true"></i> Benefits
                        </button>
                    </h2>
                    <div id="pdBenefits" class="accordion-collapse collapse">
                        <div class="accordion-body">
                            <ul class="list-unstyled row row-cols-1 row-cols-sm-2 g-2 mb-0 small">
                                @foreach ($pooja['benefits'] as $benefit)
                                    <li class="col d-flex gap-2"><i class="bi bi-check-circle-fill pd-tick" aria-hidden="true"></i><span>{{ $benefit }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            @if ($pooja['procedure'])
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdProcedure" aria-expanded="false" aria-controls="pdProcedure">
                            <i class="bi bi-list-ol pd-acc-icon" aria-hidden="true"></i> Pooja Procedure
                        </button>
                    </h2>
                    <div id="pdProcedure" class="accordion-collapse collapse">
                        <div class="accordion-body">
                            <ol class="pd-steps list-unstyled mb-0 small">
                                @foreach ($pooja['procedure'] as $step)
                                    <li class="d-flex gap-3 {{ $loop->last ? '' : 'mb-2' }}">
                                        <span class="pd-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold">{{ $loop->iteration }}</span>
                                        <span class="pt-1">{{ $step }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            @endif

            @if ($pooja['samagri'] || $pooja['instructions'])
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdSamagri" aria-expanded="false" aria-controls="pdSamagri">
                            <i class="bi bi-basket pd-acc-icon" aria-hidden="true"></i> Samagri &amp; Instructions
                        </button>
                    </h2>
                    <div id="pdSamagri" class="accordion-collapse collapse">
                        <div class="accordion-body small">
                            @if ($pooja['samagri'])
                                <h3 class="h6 fw-semibold">Samagri to keep ready</h3>
                                <ul class="list-unstyled row row-cols-1 row-cols-sm-2 g-2 {{ $pooja['instructions'] ? 'mb-3' : 'mb-0' }}">
                                    @foreach ($pooja['samagri'] as $item)
                                        <li class="col d-flex gap-2">
                                            <i class="bi bi-dot pd-tick" aria-hidden="true"></i>
                                            <span>{{ $item['name'] }}@if ($item['quantity']) <span class="pd-muted">({{ $item['quantity'] }})</span>@endif @if ($item['optional'])<span class="pd-muted">· optional</span>@endif</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if (collect($tiers)->contains('includes_samagri', true))
                                    <p class="pd-muted {{ $pooja['instructions'] ? 'mb-3' : 'mb-0' }}"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Packages marked "with samagri" include these items.</p>
                                @endif
                            @endif
                            @if ($pooja['instructions'])
                                <h3 class="h6 fw-semibold">Instructions for devotees</h3>
                                <p class="mb-0">{!! nl2br(e($pooja['instructions'])) !!}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pdBooking" aria-expanded="false" aria-controls="pdBooking">
                        <i class="bi bi-calendar2-check pd-acc-icon" aria-hidden="true"></i> Booking Information
                    </button>
                </h2>
                <div id="pdBooking" class="accordion-collapse collapse">
                    <div class="accordion-body small">
                        <ol class="ps-3 mb-3">
                            <li class="mb-1">Choose a date, time slot and package.</li>
                            <li class="mb-1">Add the devotee's details and sankalpam (names, gotram, nakshatram).</li>
                            <li class="mb-1">Pick any add-ons and pay securely online (UPI, cards, net banking).</li>
                            <li>You get a booking confirmation, and the pooja is performed on the chosen date.</li>
                        </ol>
                        <p class="pd-muted mb-0">Need to change plans? See our <a href="{{ route('refund') }}" class="pd-link">cancellation &amp; refund policy</a> or <a href="{{ route('support.contact') }}" class="pd-link">contact us</a>.</p>
                    </div>
                </div>
            </div>

            {{-- Reviews --}}
            <div class="accordion-item" id="reviews">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ $openReviews ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#pdReviews" aria-expanded="{{ $openReviews ? 'true' : 'false' }}" aria-controls="pdReviews">
                        <i class="bi bi-star pd-acc-icon" aria-hidden="true"></i>
                        <span class="flex-grow-1">Customer Reviews @if ($hasReviews)({{ number_format($pooja['rating'], 1) }} <i class="bi bi-star-fill pd-star" aria-hidden="true"></i><span class="visually-hidden"> out of 5</span>)@endif</span>
                        <span class="pd-muted small fw-normal me-2">{{ $pooja['reviews'] }} {{ Str::plural('review', $pooja['reviews']) }}</span>
                    </button>
                </h2>
                <div id="pdReviews" class="accordion-collapse collapse {{ $openReviews ? 'show' : '' }}">
                    <div class="accordion-body">

                        @if (session('review_success'))
                            <div class="alert alert-success small rounded-3" role="status">{{ session('review_success') }}</div>
                        @endif
                        @if (session('review_error'))
                            <div class="alert alert-warning small rounded-3" role="alert">{{ session('review_error') }}</div>
                        @endif

                        <div class="row g-4">
                            {{-- Summary --}}
                            <div class="col-12 col-lg-4">
                                <div class="pd-review-summary rounded-4 p-3 text-center text-lg-start">
                                    <div class="d-flex align-items-center justify-content-center justify-content-lg-start gap-3">
                                        <span class="pd-score font-serif fw-bold">{{ $hasReviews ? number_format($pooja['rating'], 1) : '–' }}</span>
                                        <div>
                                            <div class="pd-stars" aria-hidden="true">
                                                @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass((float) $pooja['rating'], $i) }}"></i>@endfor
                                            </div>
                                            <span class="pd-muted small">{{ $hasReviews ? 'Based on ' . $pooja['reviews'] . ' ' . Str::plural('review', $pooja['reviews']) : 'No reviews yet' }}</span>
                                        </div>
                                    </div>
                                    @if ($hasReviews)
                                        <ul class="list-unstyled small mt-3 mb-0">
                                            @for ($s = 5; $s >= 1; $s--)
                                                @php $n = (int) ($ratingCounts[$s] ?? 0); $pct = $pooja['reviews'] ? (int) round($n / $pooja['reviews'] * 100) : 0; @endphp
                                                <li class="d-flex align-items-center gap-2 mb-1">
                                                    <span class="pd-bar-label">{{ $s }} <i class="bi bi-star-fill pd-star" aria-hidden="true"></i></span>
                                                    <div class="progress flex-grow-1 pd-progress" role="progressbar" aria-label="{{ $s }} star reviews" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                                        <div class="progress-bar pd-progress-bar pd-w-{{ (int) (round($pct / 5) * 5) }}"></div>
                                                    </div>
                                                    <span class="pd-bar-count pd-muted text-end">{{ $n }}</span>
                                                </li>
                                            @endfor
                                        </ul>
                                    @endif
                                </div>
                            </div>

                            {{-- List --}}
                            <div class="col-12 col-lg-8">
                                @forelse ($reviews as $review)
                                    <article class="pd-review {{ $loop->last ? '' : 'pb-3 mb-3' }} {{ $loop->index >= 4 ? 'd-none' : '' }}" data-pd-review-more="{{ $loop->index >= 4 ? '1' : '0' }}">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="pd-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $review['initial'] }}</span>
                                            <div class="flex-grow-1 lh-sm">
                                                <strong class="small">{{ $review['name'] }}</strong>
                                                @if ($review['verified'])<span class="pd-verified small ms-1"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified booking</span>@endif
                                                <div class="pd-muted small">{{ $review['date'] }}</div>
                                            </div>
                                            <span class="pd-stars small flex-shrink-0" aria-label="Rated {{ $review['rating'] }} out of 5">
                                                @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $review['rating'] >= $i ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                                            </span>
                                        </div>
                                        @if ($review['title'])<h3 class="h6 fw-semibold mb-1 mt-2">{{ $review['title'] }}</h3>@endif
                                        @if ($review['text'])<p class="small mb-0 pd-review-text">{!! nl2br(e($review['text'])) !!}</p>@endif
                                    </article>
                                @empty
                                    <p class="pd-muted small mb-0">No reviews yet. Booked this pooja? Share your experience and help other devotees.</p>
                                @endforelse

                                @if (count($reviews) > 4)
                                    <button type="button" class="btn btn-link pd-link p-0 small mt-2" data-pd-more-reviews>Show all {{ count($reviews) }} reviews</button>
                                @endif

                                {{-- Write a review --}}
                                <div class="pd-review-form rounded-4 p-3 mt-4">
                                    @auth
                                        @if ($alreadyReviewed)
                                            <p class="small mb-0"><i class="bi bi-check2-circle pd-tick me-1" aria-hidden="true"></i>Thank you, you have already reviewed this pooja. Reviews appear here once approved.</p>
                                        @elseif (! $hasCustomerProfile)
                                            <p class="small mb-0">Please complete your profile to write a review.</p>
                                        @else
                                            <form action="{{ route('pooja.reviews.store', ['slug' => $pooja['slug']]) }}" method="POST" novalidate data-pd-review-form>
                                                @csrf
                                                <h3 class="h6 fw-bold mb-2">Write a review</h3>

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
                                                <button type="submit" class="btn btn-pn px-4">Submit Review</button>
                                                <p class="pd-muted small mt-2 mb-0">Reviews are checked by our team before they appear.</p>
                                            </form>
                                        @endif
                                    @else
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <p class="small mb-0">Booked this pooja? Log in to share your experience.</p>
                                            <a href="{{ route('login') }}" class="btn btn-pn-outline btn-sm px-3" rel="nofollow">Log in to review</a>
                                        </div>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================ You May Also Like ============================ --}}
        @if ($relatedPoojas)
            <section class="mt-5" aria-labelledby="pdRelatedTitle">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <h2 id="pdRelatedTitle" class="pd-section-title font-serif fw-bold mb-0 d-flex align-items-center gap-3">
                        You May Also Like <span class="pd-ornament d-none d-sm-inline-block" aria-hidden="true"></span>
                    </h2>
                    <a href="{{ route('pooja.index') }}" class="btn btn-pn-outline btn-sm rounded-pill px-3 flex-shrink-0">View All<span class="d-none d-sm-inline"> Poojas</span> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>

                <div class="row flex-nowrap flex-md-wrap overflow-x-auto pd-related g-3 pb-2" role="list">
                    @foreach ($relatedPoojas as $related)
                        @php $relUrl = route('pooja.show', ['slug' => $related['slug']]); $relImage = $imageUrl($related['image']); @endphp
                        <div class="col-6 col-sm-5 col-md-3 pd-related-col" role="listitem">
                            <article class="pd-card h-100 bg-white rounded-4 overflow-hidden position-relative">
                                <a href="{{ $relUrl }}" class="ratio ratio-4x3 d-block pd-card-media" tabindex="-1" aria-hidden="true">
                                    @if ($relImage)
                                        <img src="{{ $relImage }}" class="w-100 h-100 object-fit-cover" alt="" loading="lazy" width="400" height="300">
                                    @else
                                        <span class="pd-placeholder d-flex align-items-center justify-content-center"><i class="bi bi-flower1"></i></span>
                                    @endif
                                </a>
                                @auth
                                    <button type="button" class="pd-card-heart position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $related['saved'] ? 'is-active' : '' }}"
                                            data-pd-wish="{{ route('pooja.wishlist.toggle', $related['id']) }}"
                                            aria-pressed="{{ $related['saved'] ? 'true' : 'false' }}"
                                            aria-label="{{ $related['saved'] ? 'Remove ' . $related['name'] . ' from wishlist' : 'Save ' . $related['name'] . ' to wishlist' }}">
                                        <i class="bi {{ $related['saved'] ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <a href="{{ route('pooja.wishlist.save', $related['id']) }}" class="pd-card-heart position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center text-decoration-none"
                                       aria-label="Log in to save {{ $related['name'] }} to your wishlist" rel="nofollow"><i class="bi bi-heart" aria-hidden="true"></i></a>
                                @endauth
                                <div class="p-2 p-sm-3">
                                    <h3 class="pd-card-name font-serif fw-semibold mb-1 text-truncate"><a href="{{ $relUrl }}" class="stretched-link text-decoration-none">{{ $related['name'] }}</a></h3>
                                    <div class="small mb-1">
                                        @if ((int) $related['reviews'] > 0)
                                            <i class="bi bi-star-fill pd-star" aria-hidden="true"></i> <span class="fw-semibold">{{ $related['rating'] }}</span> <span class="pd-muted">({{ $related['reviews'] }})</span>
                                        @else
                                            <span class="pd-muted">{{ $related['duration'] }}</span>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap align-items-baseline column-gap-2">
                                        @if ($related['has_discount'])
                                            <strong class="pd-card-price">{{ $related['currency_symbol'] }}{{ number_format($related['discount_price'], 0) }}</strong>
                                            <span class="pd-was small text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $related['currency_symbol'] }}{{ number_format($related['price'], 0) }}</span>
                                        @elseif ($related['price'] !== null)
                                            <strong class="pd-card-price">{{ $related['currency_symbol'] }}{{ number_format($related['price'], 0) }}</strong>
                                        @else
                                            <span class="small pd-muted">Contact for price</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

{{-- ============================ Sticky booking bar ============================ --}}
<div class="pd-bar fixed-bottom bg-white" data-pd-bar aria-hidden="true">
    <div class="container d-flex align-items-center gap-2 gap-sm-3 py-2">
        @if ($mainImage)
            <img src="{{ $mainImage }}" class="pd-bar-thumb rounded-3 object-fit-cover flex-shrink-0 d-none d-sm-block" alt="" width="52" height="52" loading="lazy">
        @endif
        <div class="flex-grow-1 pd-minw-0 lh-sm">
            <div class="pd-bar-name fw-semibold text-truncate">{{ $pooja['name'] }}</div>
            @if ($tier)
                <div class="d-flex align-items-center flex-wrap column-gap-2">
                    <strong class="pd-bar-price" data-pd-price>{{ $money($tier['final']) }}</strong>
                    <span class="pd-was small text-decoration-line-through {{ $tier['has_discount'] ? '' : 'd-none' }}" data-pd-was>{{ $money($tier['amount']) }}</span>
                    <span class="pd-off badge rounded-pill d-none d-sm-inline-block {{ $tier['has_discount'] ? '' : 'invisible' }}" data-pd-off>{{ $tier['percent'] }}% OFF</span>
                </div>
            @endif
        </div>
        <a href="#availability" class="btn btn-pn-outline pd-bar-btn d-none d-md-inline-flex align-items-center gap-2 flex-shrink-0" tabindex="-1" data-pd-check-dates>
            <i class="bi bi-calendar3" aria-hidden="true"></i> Check Dates
        </a>
        <a href="{{ $bookUrl }}" class="btn btn-pn pd-bar-btn flex-shrink-0 px-3 px-sm-4" tabindex="-1" data-pd-book rel="nofollow">Book Now</a>
    </div>
</div>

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

        // Package choice -> price, discount and the Book Now links.
        var pkg = document.querySelector('[data-pd-package]');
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
        if (pkg && pkg.tagName === 'SELECT') {
            pkg.addEventListener('change', function () {
                var opt = pkg.options[pkg.selectedIndex];
                var save = opt.getAttribute('data-save');
                document.querySelectorAll('[data-pd-price]').forEach(function (el) { el.textContent = opt.getAttribute('data-price'); });
                document.querySelectorAll('[data-pd-was]').forEach(function (el) { el.lastChild.textContent = opt.getAttribute('data-was'); el.classList.toggle('d-none', !save); });
                document.querySelectorAll('[data-pd-save]').forEach(function (el) { el.textContent = save; el.classList.toggle('d-none', !save); });
                document.querySelectorAll('[data-pd-off]').forEach(function (el) {
                    var m = save.match(/\((\d+)% OFF\)/);
                    el.textContent = m ? m[1] + '% OFF' : '';
                    el.classList.toggle('invisible', !m);
                });
                setBookLinks(pkg.value, null);
            });
        }

        // Wishlist hearts (main photo, next to the package, related cards).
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
                        b.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                        var label = b.getAttribute('aria-label') || '';
                        b.setAttribute('aria-label', data.saved ? label.replace(/^Save (.*) to wishlist$/, 'Remove $1 from wishlist').replace(/^Save to wishlist$/, 'Remove from wishlist')
                                                               : label.replace(/^Remove (.*) from wishlist$/, 'Save $1 to wishlist').replace(/^Remove from wishlist$/, 'Save to wishlist'));
                        b.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    });
                }).catch(function (e) {
                    if (e.message !== 'session') twins.forEach(function (b) { b.classList.add('is-error'); setTimeout(function () { b.classList.remove('is-error'); }, 1200); });
                }).finally(function () { twins.forEach(function (b) { b.disabled = false; }); });
            });
        });

        // Availability: show the free slots of the chosen date without leaving the page.
        var form = document.querySelector('[data-pd-avail-form]');
        var result = document.querySelector('[data-pd-avail-result]');
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var bookHref = function (base) {
            var url = new URL(base, window.location.origin);
            if (pkg && pkg.tagName === 'SELECT') url.searchParams.set('pricing', pkg.value);
            else { var h = document.querySelector('[data-pd-pricing-input]'); if (h) url.searchParams.set('pricing', h.value); }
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
                            return '<span class="pd-slot badge rounded-pill fw-semibold">' + esc(s.time) + (s.left <= 3 ? ' <span class="pd-slot-left">· ' + esc(s.left) + ' left</span>' : '') + '</span>';
                        }).join('');
                        result.innerHTML = '<p class="small fw-semibold mb-2"><i class="bi bi-check-circle-fill pd-tick me-1" aria-hidden="true"></i>' + data.slots.length + ' slot' + (data.slots.length > 1 ? 's' : '') + ' open on ' + esc(data.date_label) + '</p>'
                            + '<div class="d-flex flex-wrap gap-2 mb-3">' + pills + '</div>'
                            + '<a class="btn btn-pn btn-sm px-3" rel="nofollow" href="' + esc(bookHref(data.book_url)) + '">Book for ' + esc(data.date_label) + ' <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>';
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
                box.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
                var input = box.querySelector('input[type="date"]');
                if (input) setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
            });
        });

        // Rating link / #reviews -> open the reviews panel.
        var openReviews = function () {
            var panel = document.getElementById('pdReviews');
            // Bootstrap is bundled by Vite (no window.bootstrap), so use its own toggle button.
            var toggle = document.querySelector('[data-bs-target="#pdReviews"]');
            if (panel && toggle && !panel.classList.contains('show') && !panel.classList.contains('collapsing')) toggle.click();
        };
        document.querySelectorAll('[data-pd-open-reviews]').forEach(function (a) { a.addEventListener('click', openReviews); });
        if (window.location.hash === '#reviews') openReviews();

        var more = document.querySelector('[data-pd-more-reviews]');
        if (more) more.addEventListener('click', function () {
            document.querySelectorAll('[data-pd-review-more="1"]').forEach(function (r) { r.classList.remove('d-none'); });
            more.remove();
        });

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
