@extends('layouts.app')

@php
    $money = fn ($value) => '₹' . number_format((float) $value, (float) $value == floor((float) $value) ? 0 : 2);
    $imageUrl = fn ($path) => $path ? (filter_var($path, FILTER_VALIDATE_URL) ? $path : asset($path)) : null;
    $starClass = fn (float $value, int $i) => $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');

    $photo = $imageUrl($priest['image']);
    $hasReviews = $priest['reviews'] > 0;
    $rating = $priest['rating_value'];
    $bookUrl = route('priest.book', ['slug' => $priest['slug']]);
    $profileUrl = route('priest.show', ['slug' => $priest['slug']]);
    $firstName = trim(preg_replace('/^(sri|shri|sree|pandit|pt\.?|acharya)\s+/i', '', $priest['name'])) ?: $priest['name'];

    // Initials for priests without a photo ("Sri Narasimha Shastry" -> "NS"), same rule as the listing.
    $words = array_values(array_filter(preg_split('/\s+/', trim($priest['name'])), fn ($w) => $w !== '' && ! in_array(mb_strtolower(rtrim($w, '.')), ['sri', 'shri', 'sree', 'pandit', 'pt', 'acharya'], true)));
    $initials = implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2))) ?: mb_strtoupper(mb_substr($priest['name'], 0, 1));

    $nextSlotDate = $nextSlot ? \Carbon\Carbon::parse($nextSlot['date_value']) : null;
    $nextLabel = $nextSlotDate
        ? ($nextSlotDate->isSameDay(\App\Services\Priests\PriestSlotService::today()) ? 'Today' : ($nextSlotDate->isSameDay(\App\Services\Priests\PriestSlotService::today()->addDay()) ? 'Tomorrow' : $nextSlotDate->format('D, d M'))) . ' · ' . $nextSlot['start_label']
        : null;

    $bioParagraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $priest['bio']))));
    $lead = $priest['bio'] !== ''
        ? Str::limit(preg_replace('/\s+/', ' ', $priest['bio']), 170)
        : 'A verified Vedic priest on Pooja Go' . ($priest['specializations'] ? ', performing ' . implode(', ', array_slice($priest['specializations'], 0, 2)) : '') . ' with the full sankalpam in your name and gotram.';

    $stats = array_values(array_filter([
        $priest['experience_years'] !== null ? ['bi-award', $priest['experience_years'] . '+', 'Years of practice'] : null,
        ['bi-flower1', (string) $services->count(), Str::plural('Service', $services->count()) . ' offered'],
        $priest['languages'] ? ['bi-translate', (string) count($priest['languages']), Str::plural('Language', count($priest['languages']))] : null,
        $hasReviews ? ['bi-star-fill', number_format($rating, 1), $priest['reviews'] . ' ' . Str::plural('review', $priest['reviews'])] : ['bi-patch-check', 'Verified', 'Background checked'],
    ]));

    $sections = array_values(array_filter([
        ['ppAbout', 'About'],
        ['ppServices', 'Services'],
        ['availability', 'Availability'],
        ['reviews', 'Reviews'],
    ]));

    // SEO: unique title and description, canonical slug address, social cards, ProfilePage JSON-LD.
    $seoLocation = $priest['location'] !== '' ? $priest['location'] : null;
    $seoTitle = $priest['name'] . ($priest['specializations'] ? ' – ' . $priest['specializations'][0] . ' Priest' : ' – Vedic Priest') . ($seoLocation ? ' in ' . $seoLocation : '') . ' | Pooja Go';
    $seoDescription = Str::limit(trim(implode(' ', array_filter([
        'Book ' . $priest['name'] . ', a verified Vedic priest on Pooja Go.',
        $priest['experience'] ? $priest['experience'] . ' of experience.' : null,
        $priest['specializations'] ? 'Performs ' . implode(', ', array_slice($priest['specializations'], 0, 3)) . '.' : null,
        $priest['languages'] ? 'Speaks ' . implode(', ', array_slice($priest['languages'], 0, 4)) . '.' : null,
        $fromPrice ? 'Services from ' . $money($fromPrice) . '.' : null,
        'See reviews and open dates.',
    ]))), 158, '…');
    $seoImage = $photo ?: asset('images/logo.png');

    $person = array_filter([
        '@type' => 'Person',
        '@id' => $profileUrl . '#priest',
        'name' => $priest['name'],
        'url' => $profileUrl,
        'image' => $photo,
        'description' => $priest['bio'] !== '' ? Str::limit(strip_tags($priest['bio']), 500) : $seoDescription,
        'jobTitle' => 'Hindu Priest',
        'knowsAbout' => $priest['specializations'] ?: null,
        'knowsLanguage' => $priest['languages'] ?: null,
        'homeLocation' => $seoLocation ? ['@type' => 'Place', 'name' => $seoLocation] : null,
        'makesOffer' => $services->isNotEmpty() ? $services->map(fn ($s) => [
            '@type' => 'Offer',
            'name' => $s['name'],
            'price' => number_format($s['price'], 2, '.', ''),
            'priceCurrency' => 'INR',
            'url' => route('priest.book', ['slug' => $priest['slug'], 'service' => $s['id']]),
        ])->all() : null,
        'aggregateRating' => $hasReviews ? [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($rating, 1),
            'reviewCount' => $priest['reviews'],
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null,
    ]);
    $structured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'ProfilePage',
                '@id' => $profileUrl,
                'url' => $profileUrl,
                'name' => $seoTitle,
                'description' => $seoDescription,
                'mainEntity' => $person,
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Priests', 'item' => route('priest.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $priest['name'], 'item' => $profileUrl],
                ],
            ],
        ],
    ];
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    <link rel="canonical" href="{{ $profileUrl }}">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $profileUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $priest['name'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @if ($photo)
        <link rel="preload" as="image" href="{{ $photo }}" fetchpriority="high">
    @endif
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page pp-page" data-pd-page>

    {{-- ============================ HERO ============================ --}}
    <section class="pp-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
        <div class="container position-relative pt-3 pb-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb bk-crumbs small mb-0 flex-nowrap">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('priest.index') }}">Priests</a></li>
                    <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $priest['name'] }}</li>
                </ol>
            </nav>

            @if (session('success'))
                <div class="alert pd-flash d-flex align-items-center gap-2 rounded-pill py-2 px-3 small mb-4" role="status">
                    <i class="bi bi-heart-fill" aria-hidden="true"></i> {{ session('success') }}
                </div>
            @endif

            <div class="row g-4 g-lg-5 align-items-center">
                {{-- Portrait in a gold temple-arch frame --}}
                <div class="col-12 col-md-5 col-lg-4">
                    <div class="pp-portrait-wrap position-relative mx-auto">
                        <div class="pp-arch position-relative overflow-hidden">
                            <div class="ratio pp-ratio-portrait">
                                @if ($photo)
                                    <img src="{{ $photo }}" class="w-100 h-100 object-fit-cover" alt="{{ $priest['name'] }}" width="480" height="600" fetchpriority="high">
                                @else
                                    <div class="pp-monogram-box d-flex align-items-center justify-content-center" role="img" aria-label="{{ $priest['name'] }}">
                                        <span class="pp-monogram font-serif rounded-circle d-flex align-items-center justify-content-center">{{ $initials }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="position-absolute top-0 end-0 d-flex flex-column gap-2 pp-tools">
                            @auth
                                <button type="button"
                                        class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                        data-pd-wish="{{ route('priest.wishlist.toggle', $priest['id']) }}"
                                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                        aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                        title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                                    <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                </button>
                            @else
                                <a href="{{ route('priest.wishlist.save', ['priest' => $priest['id'], 'from' => 'profile']) }}"
                                   class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                   aria-label="Log in to save {{ $priest['name'] }} to your wishlist" title="Log in to save" rel="nofollow">
                                    <i class="bi bi-heart" aria-hidden="true"></i>
                                </a>
                            @endauth
                            <button type="button" class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                    data-pd-share data-title="{{ $priest['name'] }}" data-url="{{ $profileUrl }}" aria-label="Share this profile" title="Share">
                                <i class="bi bi-share" aria-hidden="true"></i>
                            </button>
                        </div>

                        <span class="pp-seal position-absolute start-50 translate-middle-x d-inline-flex align-items-center gap-2 rounded-pill fw-semibold text-nowrap">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified Priest
                        </span>
                    </div>
                </div>

                {{-- Summary --}}
                <div class="col-12 col-md-7 col-lg-8 text-center text-md-start">
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-3">
                        <span class="bk-badge badge rounded-pill text-uppercase">{{ $priest['title'] }}</span>
                        @if ($nextSlot)
                            <span class="pp-live small fw-semibold d-inline-flex align-items-center gap-2"><span class="pd-live-dot rounded-circle" aria-hidden="true"></span>Taking bookings</span>
                        @endif
                    </div>

                    <h1 class="pp-name font-serif fw-bold mb-2">{{ $priest['name'] }}</h1>

                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start column-gap-3 row-gap-1 mb-3">
                        @if ($hasReviews)
                            <a href="#reviews" class="pp-rating d-inline-flex align-items-center gap-1">
                                <span class="pp-stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass($rating, $i) }}"></i>@endfor</span>
                                <strong>{{ number_format($rating, 1) }}</strong>
                                <span class="pp-soft">({{ $priest['reviews'] }} {{ Str::plural('review', $priest['reviews']) }})</span>
                            </a>
                        @else
                            <span class="pp-new rounded-pill small fw-semibold"><i class="bi bi-stars me-1" aria-hidden="true"></i>New on Pooja Go</span>
                        @endif
                        @if ($priest['experience'])
                            <span class="pp-soft small"><i class="bi bi-award me-1" aria-hidden="true"></i>{{ $priest['experience'] }} experience</span>
                        @endif
                    </div>

                    <p class="pp-lead mb-4 mx-auto mx-md-0">{{ $lead }}</p>

                    @if ($priest['languages'])
                        <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-4">
                            <span class="pp-soft small me-1"><i class="bi bi-translate me-1" aria-hidden="true"></i>Speaks</span>
                            @foreach ($priest['languages'] as $language)
                                <span class="pp-chip rounded-pill">{{ $language }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center justify-content-md-start gap-2 gap-sm-3" data-pd-cta>
                        <a href="{{ $bookUrl }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden d-inline-flex align-items-center gap-2" rel="nofollow">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i> Book {{ $firstName }}
                        </a>
                        <a href="#ppServices" class="btn pg-btn-ghost btn-lg rounded-pill px-4" data-pd-jump>View Services</a>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center justify-content-md-start column-gap-4 row-gap-2 mt-4 small">
                        @if ($fromPrice)
                            <span class="pp-soft">Services from <strong class="pp-gold">{{ $money($fromPrice) }}</strong></span>
                        @endif
                        @if ($nextLabel)
                            <span class="pp-soft"><i class="bi bi-calendar-check me-1 pp-gold" aria-hidden="true"></i>Next open: <strong class="text-white">{{ $nextLabel }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ Stats (overlap the hero) ============================ --}}
    <div class="container position-relative pp-stats-wrap">
        <div class="pp-stats bg-white rounded-4 px-2 py-3 py-md-4">
            <div class="row row-cols-2 row-cols-md-4 g-0">
                @foreach ($stats as [$icon, $value, $label])
                    <div class="col pp-stat text-center px-2 py-2">
                        <i class="bi {{ $icon }} pp-stat-icon d-block mb-1" aria-hidden="true"></i>
                        <strong class="pp-stat-value font-serif d-block">{{ $value }}</strong>
                        <span class="pp-stat-label small">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================ Details + sidebar ============================ --}}
    <div class="container py-4 py-lg-5">
        <div class="row g-4 g-xl-5">

            {{-- Sidebar (after the content on phones; the sticky bar carries the Book button there) --}}
            <aside class="col-12 col-lg-4 order-2">
                <div class="pd-side vstack gap-3">
                    <section class="pd-buy rounded-4 p-3 p-sm-4" aria-labelledby="ppBookTitle">
                        <h2 id="ppBookTitle" class="h6 fw-bold pd-ink mb-3"><i class="bi bi-calendar2-heart pd-gold me-2" aria-hidden="true"></i>Book {{ $firstName }}</h2>
                        @if ($fromPrice)
                            <span class="pd-label text-uppercase fw-semibold d-block mb-1">Services from</span>
                            <span class="pd-price font-serif fw-bold d-block">{{ $money($fromPrice) }}</span>
                            <span class="pd-muted small d-block mb-3">{{ $taxNote }}</span>
                        @endif
                        <ul class="list-unstyled small vstack gap-2 mb-4">
                            <li class="d-flex gap-2"><i class="bi bi-calendar-check pd-gold" aria-hidden="true"></i><span>{!! $nextLabel ? 'Next open slot <strong class="pd-ink">' . e($nextLabel) . '</strong>' : 'No open slots in the next 30 days' !!}</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-house-heart pd-gold" aria-hidden="true"></i><span>Performed at your home, as per your tradition</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-shield-lock pd-gold" aria-hidden="true"></i><span>Secure online payment, instant confirmation</span></li>
                        </ul>
                        @if ($services->isNotEmpty())
                            <a href="{{ $bookUrl }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill d-inline-flex align-items-center justify-content-center gap-2" rel="nofollow">
                                Choose a Slot <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <a href="{{ route('support.contact') }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill">Ask us to arrange</a>
                        @endif
                    </section>

                    @if ($weeklyHours)
                        <section class="pd-card-box rounded-4 p-3 p-sm-4" aria-labelledby="ppHoursTitle">
                            <h2 id="ppHoursTitle" class="h6 fw-bold pd-ink mb-3"><i class="bi bi-clock-history pd-gold me-2" aria-hidden="true"></i>Weekly hours <span class="pd-muted fw-normal small">(IST)</span></h2>
                            <ul class="list-unstyled small mb-0 vstack gap-2">
                                @foreach ($weeklyHours as [$day, $hours])
                                    <li class="d-flex justify-content-between gap-3 {{ $loop->last ? '' : 'pb-2 border-bottom pp-line' }}">
                                        <span class="fw-semibold pd-ink">{{ $day }}</span>
                                        <span class="pd-muted text-end">{{ $hours }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <section class="pd-help rounded-4 p-3 p-sm-4">
                        <h2 class="h6 fw-bold mb-1">Not sure which service?</h2>
                        <p class="small mb-3">Tell us the occasion and we will suggest the right ritual, muhurtham and priest.</p>
                        <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-sm rounded-pill px-3 position-relative overflow-hidden">Talk to us <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    </section>
                </div>
            </aside>

            {{-- Content --}}
            <div class="col-12 col-lg-8 order-1">
                <nav class="pd-tabs sticky-top mb-2" aria-label="On this page">
                    <ul class="nav flex-nowrap overflow-x-auto gap-1 p-1 rounded-pill">
                        @foreach ($sections as [$anchor, $label])
                            <li class="nav-item flex-shrink-0"><a class="nav-link rounded-pill {{ $loop->first ? 'active' : '' }}" href="#{{ $anchor }}" data-pd-tab>{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                {{-- About --}}
                <section id="ppAbout" class="pd-section mb-5" aria-labelledby="ppAboutTitle">
                    <span class="pg-kicker">Meet your priest</span>
                    <h2 id="ppAboutTitle" class="pd-h2 font-serif fw-bold mb-2">About {{ $priest['name'] }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>
                    <div class="pd-prose mb-4">
                        @forelse ($bioParagraphs as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @empty
                            <p>{{ $priest['name'] }} is a verified Vedic priest on Pooja Go{{ $priest['experience'] ? ' with ' . $priest['experience'] . ' of practice' : '' }}. Every ritual is performed with the proper vidhi and the sankalpam in your family's name and gotram.</p>
                        @endforelse
                        @if ($priest['experience_details'] !== '')
                            <p>{!! nl2br(e($priest['experience_details'])) !!}</p>
                        @endif
                    </div>

                    <div class="row row-cols-1 row-cols-sm-2 g-3">
                        @if ($priest['specializations'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-fire"></i></span>
                                        <h3 class="h6 fw-bold pd-ink mb-0">Specializes in</h3>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($priest['specializations'] as $specialization)
                                            <span class="pd-chip rounded-pill">{{ $specialization }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if ($priest['languages'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-translate"></i></span>
                                        <h3 class="h6 fw-bold pd-ink mb-0">Chants &amp; speaks</h3>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($priest['languages'] as $language)
                                            <span class="pd-chip rounded-pill">{{ $language }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if ($priest['temple'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3 d-flex align-items-center gap-3">
                                    <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-bank"></i></span>
                                    <span class="lh-sm"><span class="pd-muted small d-block">Serves at</span><strong class="pd-ink">{{ $priest['temple'] }}</strong></span>
                                </div>
                            </div>
                        @endif
                        @if ($priest['member_since'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3 d-flex align-items-center gap-3">
                                    <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-patch-check"></i></span>
                                    <span class="lh-sm"><span class="pd-muted small d-block">Verified by Pooja Go</span><strong class="pd-ink">Member since {{ $priest['member_since'] }}</strong></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Services --}}
                <section id="ppServices" class="pd-section mb-5" aria-labelledby="ppServicesTitle">
                    <span class="pg-kicker">Rituals &amp; ceremonies</span>
                    <h2 id="ppServicesTitle" class="pd-h2 font-serif fw-bold mb-2">Services by {{ $firstName }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @if ($services->isNotEmpty())
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            @foreach ($services as $service)
                                <div class="col">
                                    <article class="pp-service h-100 rounded-4 p-3 p-sm-4 d-flex flex-column position-relative">
                                        <div class="d-flex align-items-start gap-3 mb-2">
                                            <span class="pp-service-icon rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-flower2"></i></span>
                                            <div class="flex-grow-1 pd-minw-0">
                                                <h3 class="h6 fw-bold pd-ink mb-1">{{ $service['name'] }}</h3>
                                                <span class="pd-muted small"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service['duration_label'] }}</span>
                                            </div>
                                        </div>
                                        @if ($service['description'] !== '')
                                            <p class="small pd-muted mb-3">{{ Str::limit($service['description'], 160) }}</p>
                                        @endif
                                        <div class="d-flex align-items-center justify-content-between gap-2 mt-auto pt-3 border-top pp-line">
                                            <strong class="pp-service-price font-serif">{{ $money($service['price']) }}</strong>
                                            <a href="{{ route('priest.book', ['slug' => $priest['slug'], 'service' => $service['id']]) }}" class="btn pg-btn-maroon btn-sm rounded-pill px-3 stretched-link" rel="nofollow"
                                               aria-label="Book {{ $service['name'] }} with {{ $priest['name'] }}">Book <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                        <p class="small pd-muted mt-3 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ $taxNote }}. Pooja samagri is not included unless the service says so.</p>
                    @else
                        <div class="bk-empty rounded-4 p-4 text-center">
                            <i class="bi bi-calendar-heart fs-2 d-block mb-2" aria-hidden="true"></i>
                            <h3 class="h6 fw-bold pd-ink mb-1">Online booking opens soon</h3>
                            <p class="small mb-3">{{ $firstName }}'s services are being set up. Our team can arrange a booking for you today.</p>
                            <a href="{{ route('support.contact') }}" class="btn pd-btn-soft rounded-pill px-4">Contact us to book</a>
                        </div>
                    @endif
                </section>

                {{-- Availability --}}
                <section id="availability" class="pd-section mb-5" aria-labelledby="ppAvailTitle">
                    <span class="pg-kicker">Plan your ritual</span>
                    <h2 id="ppAvailTitle" class="pd-h2 font-serif fw-bold mb-2">Open dates in the next two weeks</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @if ($services->isNotEmpty() && $upcoming->sum('slots') > 0)
                        <div class="bk-dates d-flex gap-2 overflow-x-auto pb-2 mb-3" role="list">
                            @foreach ($upcoming as $day)
                                <div role="listitem">
                                    @if ($day['slots'] > 0)
                                        <a href="{{ route('priest.book', ['slug' => $priest['slug'], 'date' => $day['date']]) }}" rel="nofollow"
                                           class="bk-date is-open flex-shrink-0 rounded-4 d-flex flex-column align-items-center text-decoration-none"
                                           aria-label="{{ $day['label'] }}: {{ $day['slots'] }} open {{ Str::plural('slot', $day['slots']) }}">
                                            <span class="bk-date-dow small">{{ $day['dow'] }}</span>
                                            <span class="bk-date-day font-serif fw-bold">{{ $day['day'] }}</span>
                                            <span class="bk-date-mon small">{{ $day['month'] }}</span>
                                            <span class="bk-date-dot rounded-circle" aria-hidden="true"></span>
                                        </a>
                                    @else
                                        <span class="bk-date is-closed flex-shrink-0 rounded-4 d-flex flex-column align-items-center" aria-label="{{ $day['label'] }}: no open slots">
                                            <span class="bk-date-dow small">{{ $day['dow'] }}</span>
                                            <span class="bk-date-day font-serif fw-bold">{{ $day['day'] }}</span>
                                            <span class="bk-date-mon small">{{ $day['month'] }}</span>
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="small pd-muted mb-0"><span class="pp-dot-key rounded-circle d-inline-block me-1" aria-hidden="true"></span>Dates with a dot have open slots. Tap one to pick a time. All times are India time (IST).</p>
                    @else
                        <div class="bk-empty rounded-4 p-4 text-center">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2" aria-hidden="true"></i>
                            <p class="small mb-3">No open slots in the next two weeks. Ask us and we will check with {{ $firstName }} for your date.</p>
                            <a href="{{ route('support.contact') }}" class="btn pd-btn-soft rounded-pill px-4">Ask for a date</a>
                        </div>
                    @endif
                </section>

                {{-- Reviews --}}
                <section id="reviews" class="pd-section" aria-labelledby="ppReviewsTitle">
                    <span class="pg-kicker">Devotee experiences</span>
                    <h2 id="ppReviewsTitle" class="pd-h2 font-serif fw-bold mb-2">Reviews &amp; ratings</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @if (session('review_success'))
                        <div class="alert alert-success small rounded-4" role="status">{{ session('review_success') }}</div>
                    @endif
                    @if (session('review_error'))
                        <div class="alert alert-warning small rounded-4" role="alert">{{ session('review_error') }}</div>
                    @endif

                    <div class="row g-4">
                        <div class="col-12 col-md-5">
                            <div class="pd-score-box rounded-4 p-4 text-center h-100">
                                <span class="pd-score font-serif fw-bold d-block">{{ $hasReviews ? number_format($rating, 1) : '–' }}</span>
                                <span class="pd-stars d-block mb-1" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass($rating, $i) }}"></i>@endfor</span>
                                <span class="small">{{ $hasReviews ? 'Based on ' . $priest['reviews'] . ' ' . Str::plural('review', $priest['reviews']) : 'No reviews yet' }}</span>
                                @if ($hasReviews)
                                    <ul class="list-unstyled small mt-3 mb-0 text-start">
                                        @for ($s = 5; $s >= 1; $s--)
                                            @php $n = (int) ($ratingCounts[$s] ?? 0); $pct = $priest['reviews'] ? (int) round($n / $priest['reviews'] * 100) : 0; @endphp
                                            <li class="d-flex align-items-center gap-2 mb-1">
                                                <span class="pd-bar-label">{{ $s }} <i class="bi bi-star-fill" aria-hidden="true"></i></span>
                                                <div class="progress flex-grow-1 pd-progress" role="progressbar" aria-label="{{ $s }} star reviews" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar pd-progress-bar pd-w-{{ (int) (round($pct / 5) * 5) }}"></div>
                                                </div>
                                                <span class="pd-bar-count text-end">{{ $n }}</span>
                                            </li>
                                        @endfor
                                    </ul>
                                @else
                                    <p class="small mt-3 mb-0 opacity-75">Be the first to share your experience with {{ $firstName }}.</p>
                                @endif
                            </div>
                        </div>

                        <div class="col-12 col-md-7">
                            <div class="pd-review-form rounded-4 p-3 p-sm-4 h-100">
                                @auth
                                    @if ($alreadyReviewed)
                                        <p class="small mb-0"><i class="bi bi-check2-circle pd-gold me-1" aria-hidden="true"></i>Thank you, you have already reviewed {{ $firstName }}. Reviews appear here once approved.</p>
                                    @elseif (! $hasCustomerProfile)
                                        <p class="small mb-0">Please complete your profile to write a review.</p>
                                    @else
                                        <form action="{{ route('priest.reviews.store', ['slug' => $priest['slug']]) }}" method="POST" novalidate>
                                            @csrf
                                            <h3 class="h6 fw-bold pd-ink mb-2">Share your experience</h3>
                                            <fieldset class="mb-2">
                                                <legend class="form-label small fw-semibold mb-1">Your rating <span class="text-danger">*</span></legend>
                                                <div class="pd-star-input d-inline-flex flex-row-reverse">
                                                    @for ($star = 5; $star >= 1; $star--)
                                                        <input type="radio" class="visually-hidden" name="rating" id="ppRate{{ $star }}" value="{{ $star }}" @checked((string) old('rating') === (string) $star) required>
                                                        <label for="ppRate{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">{{ $star }} {{ Str::plural('star', $star) }}</span></label>
                                                    @endfor
                                                </div>
                                                @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                            </fieldset>
                                            <div class="mb-2">
                                                <label for="ppReviewTitle" class="form-label small fw-semibold mb-1">Title <span class="pd-muted fw-normal">(optional)</span></label>
                                                <input type="text" id="ppReviewTitle" name="title" maxlength="150" value="{{ old('title') }}" class="form-control pd-input @error('title') is-invalid @enderror" placeholder="Sum up your experience">
                                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="mb-3">
                                                <label for="ppReviewText" class="form-label small fw-semibold mb-1">Your review <span class="pd-muted fw-normal">(optional)</span></label>
                                                <textarea id="ppReviewText" name="review_text" rows="3" maxlength="2000" class="form-control pd-input @error('review_text') is-invalid @enderror" placeholder="How were the rituals, the chanting and the guidance?">{{ old('review_text') }}</textarea>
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
                                        <h3 class="h6 fw-bold pd-ink mb-1">Had a ritual with {{ $firstName }}?</h3>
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

    {{-- ============================ More priests ============================ --}}
    @if ($related)
        <section class="pd-related-band py-5" aria-labelledby="ppRelatedTitle">
            <div class="container">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                    <div>
                        <span class="pg-kicker">Explore more</span>
                        <h2 id="ppRelatedTitle" class="pd-h2 font-serif fw-bold mb-0">Other trusted priests</h2>
                    </div>
                    <a href="{{ route('priest.index') }}" class="btn pd-btn-soft btn-sm rounded-pill px-3 flex-shrink-0">View all<span class="d-none d-sm-inline"> priests</span> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>

                <div class="row flex-nowrap flex-md-wrap overflow-x-auto pd-related g-3 pb-2" role="list">
                    @foreach ($related as $other)
                        @php $otherPhoto = $imageUrl($other['image']); @endphp
                        <div class="col-8 col-sm-5 col-md-6 col-lg-3" role="listitem">
                            <article class="pd-rel-card h-100 bg-white rounded-4 overflow-hidden position-relative">
                                <div class="ratio ratio-4x3 pd-rel-media">
                                    @if ($otherPhoto)
                                        <img src="{{ $otherPhoto }}" class="w-100 h-100 object-fit-cover pp-rel-img" alt="" loading="lazy" width="400" height="300">
                                    @else
                                        <span class="pd-placeholder d-flex align-items-center justify-content-center"><i class="bi bi-person"></i></span>
                                    @endif
                                </div>
                                @auth
                                    <button type="button" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $other['saved'] ? 'is-active' : '' }}"
                                            data-pd-wish="{{ route('priest.wishlist.toggle', $other['id']) }}"
                                            aria-pressed="{{ $other['saved'] ? 'true' : 'false' }}"
                                            aria-label="{{ $other['saved'] ? 'Remove ' . $other['name'] . ' from wishlist' : 'Save ' . $other['name'] . ' to wishlist' }}">
                                        <i class="bi {{ $other['saved'] ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <a href="{{ route('priest.wishlist.save', $other['id']) }}" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center"
                                       aria-label="Log in to save {{ $other['name'] }} to your wishlist" rel="nofollow"><i class="bi bi-heart" aria-hidden="true"></i></a>
                                @endauth
                                <div class="p-3">
                                    <span class="pd-rel-cat small d-block mb-1 text-truncate">{{ $other['title'] }}</span>
                                    <h3 class="pd-rel-name font-serif fw-bold mb-1 text-truncate"><a href="{{ route('priest.show', ['slug' => $other['slug']]) }}" class="stretched-link">{{ $other['name'] }}</a></h3>
                                    <div class="d-flex align-items-center justify-content-between gap-2 small">
                                        <span class="pd-muted text-truncate">{{ $other['experience'] ?: 'Verified priest' }}</span>
                                        @if ($other['reviews'] > 0)
                                            <span class="text-nowrap"><i class="bi bi-star-fill pd-star" aria-hidden="true"></i> {{ $other['rating'] }}</span>
                                        @else
                                            <span class="pd-tag rounded-pill text-nowrap">New</span>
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
        @if ($photo)
            <img src="{{ $photo }}" class="pd-bar-thumb rounded-circle object-fit-cover flex-shrink-0 d-none d-sm-block" alt="" width="48" height="48" loading="lazy">
        @endif
        <div class="flex-grow-1 pd-minw-0 lh-sm">
            <div class="pd-bar-name fw-semibold text-truncate">{{ $priest['name'] }}</div>
            @if ($fromPrice)
                <div class="small pd-bar-was text-decoration-none">From <strong class="pd-bar-price">{{ $money($fromPrice) }}</strong></div>
            @endif
        </div>
        <a href="#ppServices" class="btn pg-btn-ghost rounded-pill d-none d-md-inline-flex align-items-center gap-2 flex-shrink-0" tabindex="-1" data-pd-jump>
            <i class="bi bi-list-check" aria-hidden="true"></i> Services
        </a>
        <a href="{{ $bookUrl }}" class="btn pg-btn-gold rounded-pill flex-shrink-0 px-3 px-sm-4 position-relative overflow-hidden" tabindex="-1" rel="nofollow">Book Now</a>
    </div>
</div>

<div class="pd-toast position-fixed start-50 translate-middle-x rounded-pill px-3 py-2 small" role="status" aria-live="polite" data-pd-toast></div>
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

        // Wishlist hearts (portrait and the other priests).
        document.querySelectorAll('[data-pd-wish]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                var url = btn.getAttribute('data-pd-wish');
                btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!res.ok) throw new Error('failed');
                    return res.json();
                }).then(function (data) {
                    btn.classList.toggle('is-active', data.saved);
                    btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    var label = btn.getAttribute('aria-label') || '';
                    btn.setAttribute('aria-label', data.saved ? label.replace(/^Save (.*)to wishlist$/, 'Remove $1from wishlist') : label.replace(/^Remove (.*)from wishlist$/, 'Save $1to wishlist'));
                    if (btn.hasAttribute('title')) btn.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                    btn.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    toast(data.saved ? 'Saved to your wishlist' : 'Removed from your wishlist');
                }).catch(function (e) {
                    if (e.message !== 'session') { btn.classList.add('is-error'); setTimeout(function () { btn.classList.remove('is-error'); }, 1200); }
                }).finally(function () { btn.disabled = false; });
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

        // In-page jumps respect reduced motion.
        document.querySelectorAll('[data-pd-jump]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                var target = document.querySelector(link.getAttribute('href'));
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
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

        // Sticky booking bar: shown once the hero buttons scroll out of view.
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
