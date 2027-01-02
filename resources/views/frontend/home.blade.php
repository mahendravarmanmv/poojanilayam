@extends('layouts.app')

@section('title', 'Pooja Go | Book Poojas, Verified Priests & Pooja Samagri')

@section(
    'meta_description',
    'Book poojas and homams with verified priests at home or online, shop pooja samagri, read your daily horoscope and donate, all in one place with Pooja Go.'
)

@push('head')
    {{-- Phones: fetch the banner photo early, it is the first thing a visitor sees --}}
    <link rel="preload" as="image" href="/images/home/hero-phone.webp" media="(max-width: 575.98px)" fetchpriority="high">
    @php
        $homeStructured = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'Organization', '@id' => route('home') . '#organization', 'name' => 'Pooja Go', 'url' => route('home'), 'logo' => asset('images/favicon-512.png')],
                ['@type' => 'WebSite', '@id' => route('home') . '#website', 'name' => 'Pooja Go', 'alternateName' => 'PoojaGo', 'url' => route('home'), 'inLanguage' => 'en-IN', 'publisher' => ['@id' => route('home') . '#organization']],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

@php

    // TEMP-HIDDEN: astrology-unfinished : the six-tile list is kept below. To restore, swap the lists back, then follow the
    // matching note in the Explore Astrology section.
    // $astrologyServices = [
    //     'Horoscope',
    //     'Kundli',
    //     'Match Making',
    //     'Numerology',
    //     'Palm Reading',
    //     'Vastu'
    // ];
    $astrologyTiles = [
        ["Today's Horoscope", 'bi-moon-stars', route('astrology.index') . '#todays-horoscope'],
        ['Choose Your Day', 'bi-calendar2-heart', route('astrology.index') . '#select-date'],
    ];

    $testimonials = [
        [
            'name' => 'Anita Rao',
            'city' => 'Hyderabad',
            'text' => 'The entire booking experience was simple and peaceful. The pooja was performed beautifully.'
        ],
        [
            'name' => 'Ramesh Kumar',
            'city' => 'Bengaluru',
            'text' => 'Very professional service. The priest was experienced and the prasadam arrived safely.'
        ],
        [
            'name' => 'Priya Sharma',
            'city' => 'Chennai',
            'text' => 'I loved the convenience of booking the pooja online and receiving updates throughout.'
        ]
    ];

    $blogs = [
        [
            'image' => 'from-our-blog/ganapathi-homam.webp',
            'title' => 'Why Ganapathi Homam Is Performed',
            'category' => 'Pooja Knowledge'
        ],
        [
            'image' => 'from-our-blog/ekadashi.webp',
            'title' => 'Understanding the Importance of Ekadashi',
            'category' => 'Festivals'
        ],
        [
            'image' => 'from-our-blog/traditional-pooja-preparation.webp',
            'title' => 'How to Prepare for a Traditional Pooja',
            'category' => 'Devotional Guide'
        ]
    ];

    $faqs = [
        [
            'question' => 'How can I book a pooja online?',
            'answer' => 'Choose your preferred pooja, select the available date and time, provide the required devotee details and complete the payment.'
        ],
        [
            'question' => 'Can I receive prasadam after the pooja?',
            'answer' => 'Prasadam availability depends on the selected pooja or temple service. Available delivery options will be shown during booking.'
        ],
        [
            'question' => 'Can I attend a pooja digitally?',
            'answer' => 'Yes. Digital Pooja services allow devotees to participate remotely and access available live or recorded experiences.'
        ],
        [
            'question' => 'Can I book a specific priest?',
            'answer' => 'Where priest selection is supported, available priests can be selected during the booking process.'
        ]
    ];
@endphp


@php
    // Plain Bootstrap container, same as every internal page, so the edges line up with the header logo.
    $edge = 'container';

    $quickLinks = [
        ['label' => 'Pooja', 'icon' => 'pooja', 'url' => route('pooja.index')],
        ['label' => 'Priest', 'icon' => 'priest', 'url' => route('priest.index')],
        ['label' => 'Astrology', 'icon' => 'astrology', 'url' => route('astrology.index')],
        ['label' => 'Store', 'icon' => 'store', 'url' => route('store.index')],
    ];

    $astrologyIcons = [
        'horoscope' => 'bi-moon-stars',
        'kundli' => 'bi-grid-3x3-gap',
        'match-making' => 'bi-heart',
        'numerology' => 'bi-123',
        'palm-reading' => 'bi-hand-index-thumb',
        'vastu' => 'bi-house-heart',
    ];
@endphp


{{-- HERO --}}

<section class="pg-hero d-flex align-items-center position-relative overflow-hidden">
    <div class="{{ $edge }} w-100 position-relative py-5">
        <div class="row align-items-center py-lg-4">
            <div class="col-12 col-lg-7 col-xl-6">

                <span class="pg-eyebrow d-inline-flex align-items-center gap-2 small fw-semibold text-uppercase pg-fade-up">
                    <span class="pg-eyebrow-line"></span>
                    Bringing divinity closer to you
                </span>

                <h1 class="pg-hero-title font-serif fw-normal text-white mt-3 mb-3 pg-fade-up pg-d-1">
                    Your sacred journey,
                    <span class="d-block pg-gold-text fw-semibold">beautifully connected.</span>
                </h1>

                <p class="pg-hero-lead mb-4 pg-fade-up pg-d-2">
                    Discover authentic poojas, trusted priests,<br class="d-none d-xl-block">
                    sacred temples and meaningful digital experiences, all in one place.
                </p>

                <div class="pg-hero-cta d-flex flex-nowrap flex-md-wrap gap-2 gap-sm-3 mb-4 pg-fade-up pg-d-3">
                    <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold btn-lg rounded-pill px-3 px-md-4 flex-fill flex-md-grow-0 text-nowrap position-relative overflow-hidden">
                        Book a Pooja <i class="bi bi-arrow-right ms-1"></i>
                    </a>
					<a href="{{ route('priest.index') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-3 px-md-4 flex-fill flex-md-grow-0 text-nowrap">
					Find a Priest <i class="bi bi-arrow-right ms-1"></i>
					</a>
                </div>

                {{-- Benefits --}}
                <ul class="list-unstyled row row-cols-2 row-cols-sm-4 g-3 mb-4 pg-fade-up pg-d-4">
                    @foreach ([['bi-shield-fill-check', 'Authentic'], ['bi-people-fill', 'Trusted Priests'], ['bi-flower1', 'Safe & Secure'], ['bi-headset', '24/7 Support']] as [$icon, $label])
                        <li class="col d-flex align-items-center gap-2">
                            <span class="pg-trust-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="bi {{ $icon }}"></i>
                            </span>
                            <small class="pg-trust-label fw-medium lh-sm">{{ $label }}</small>
                        </li>
                    @endforeach
                </ul>

                {{-- Quick Navigation --}}
                <nav class="pg-quick rounded-4 p-2 pg-fade-up pg-d-5" aria-label="Quick links">
                    {{-- Column count follows the number of links, so the bar stays even. --}}
                    <div class="row row-cols-{{ count($quickLinks) }} g-1 g-sm-2">
                        @foreach ($quickLinks as $link)
                            {{-- divider line between items so each reads as its own button --}}
                            <div class="col {{ $loop->first ? '' : 'border-start pg-quick-divider' }}">
                                <a href="{{ $link['url'] }}" class="pg-quick-link d-block text-center rounded-3 py-2 px-1 text-decoration-none">
                                    <img src="{{ asset('images/icons/' . $link['icon'] . '.webp') }}" alt="" width="44" height="44" class="img-fluid">
                                    <span class="d-block small fw-semibold mt-1">{{ $link['label'] }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </nav>

            </div>
        </div>
    </div>
</section>


{{-- POPULAR POOJAS --}}

<section class="py-5 pg-section">
    <div class="{{ $edge }} py-lg-3">

        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 pg-reveal">
            <div>
                <span class="pg-kicker">Sacred Rituals</span>
                <h2 class="pg-title font-serif mb-0">Popular Poojas</h2>
                <div class="pg-rule mt-3"></div>
            </div>
            <a href="{{ route('pooja.index') }}" class="btn pg-btn-maroon rounded-pill px-4 align-self-start align-self-md-auto">
                View All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4 pg-scroll-row pg-reveal">
            @forelse($featuredPoojas as $pooja)
                <div class="col-9 col-sm-6 col-lg-3">
                    <article class="card pg-card pg-card-compact pg-card-gold h-100 border-0 rounded-4 overflow-hidden position-relative">

                        {{-- Photo inset with white space around it, same as the Poojas page --}}
                        <div class="pj-media position-relative overflow-hidden">
                            <div class="pg-card-media ratio ratio-4x3 overflow-hidden">
                                <img
                                    src="{{ $pooja['image'] ?: asset('images/home/ganapathi.webp') }}"
                                    alt="{{ $pooja['name'] }}"
                                    class="object-fit-cover"
                                    loading="lazy"
                                    {{ \App\Support\SmallPhoto::attributes($pooja['image'], '(max-width: 767.98px) 50vw, 400px') }}
                                    onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/home/ganapathi.webp') }}'"
                                >
                            </div>

                            <span class="pg-chip fw-semibold z-2 position-absolute top-0 start-0 m-2 badge rounded-pill">{{ $pooja['category'] }}</span>

                            {{-- Wishlist Icon --}}
                            <span class="position-absolute top-0 end-0 m-2 rounded-circle pg-heart z-2 d-inline-flex align-items-center justify-content-center">
                                <i class="bi bi-heart"></i>
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4 d-flex flex-column">
                            <div class="d-flex flex-wrap gap-3 small text-secondary mb-1 mb-md-2">
                                @if ($pooja['duration'])<span><i class="bi bi-clock me-1 pg-gold-icon"></i>{{ $pooja['duration'] }}</span>@endif
                                @if ($pooja['reviews'] > 0)
                                    <span><i class="bi bi-star-fill me-1 text-warning"></i>{{ $pooja['rating'] }} ({{ $pooja['reviews'] }})</span>
                                @else
                                    <span>No reviews yet</span>
                                @endif
                            </div>

                            <h3 class="h5 font-serif pg-card-title mb-1 mb-md-2">{{ $pooja['name'] }}</h3>

                            <p class="text-secondary small mb-3 mb-md-4 pg-clamp-3 overflow-hidden">{{ $pooja['description'] }}</p>

                            <div class="d-flex justify-content-between align-items-end mt-auto pt-2 pt-md-3 border-top pg-hairline">
                                <div>
                                    <small class="d-block text-secondary text-uppercase pg-tiny">Starting from</small>
                                    <strong class="pg-price fs-5">{{ $pooja['price'] }}</strong>
                                </div>
                                <a
                                    href="{{ route('pooja.show', ['slug' => $pooja['slug']]) }}"
                                    class="btn pg-arrow-btn border-0 rounded-circle d-inline-flex align-items-center justify-content-center stretched-link"
                                    aria-label="View {{ $pooja['name'] }} details"
                                >
                                    <i class="bi bi-arrow-right fs-5"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Popular poojas will be displayed here soon.
                    </div>
                </div>
            @endforelse
            @if (count($featuredPoojas))
                {{-- Phone only: end-of-row arrow to the full list --}}
                <div class="col-5 d-sm-none">
                    <a href="{{ route('pooja.index') }}" class="card pg-card pg-card-gold h-100 border-0 rounded-4 d-flex flex-column align-items-center justify-content-center gap-3 text-center text-decoration-none p-3">
                        <span class="pg-arrow-btn rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                            <i class="bi bi-chevron-right fs-5"></i>
                        </span>
                        <span class="fw-semibold small pg-card-title">View all poojas</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>


{{-- ============================================================
     POPULAR TEMPLES
============================================================ --}}

{{-- <section class="bg-pn-cream py-5">

    <div class="container py-lg-4">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
            <div>
                <span class="pn-section-label text-uppercase text-pn-gold small fw-semibold">
                    Sacred Destinations
                </span>

                <h2 class="font-serif display-6 text-pn-brown my-2">
                    Popular Temples
                </h2>

                <div class="pn-divider"></div>
            </div>

            <a href="{{ route('temple.index') }}" class="btn btn-pn-outline">
                Explore Temples

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            @foreach($temples as $temple)

                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="card border-0 rounded-4 overflow-hidden bg-white h-100">
                        <img
                            src="{{ asset('images/home/' . $temple['image']) }}"
                            class="pn-temple-image card-img-top"
                            alt="{{ $temple['name'] }}"
                            loading="lazy"
                        >

                        <div class="card-body p-4">
                            <h5 class="font-serif text-pn-brown mb-2">
                                {{ $temple['name'] }}
                            </h5>

                            <p class="small text-secondary mb-3">
                                <i class="bi bi-geo-alt text-pn-primary me-1"></i>

                                {{ $temple['location'] }}
                            </p>

                            <a
                                href="{{ route('temple.index', ['search' => $temple['name']]) }}"
                                class="small fw-semibold text-pn-primary"
                            >
                                Find Temple
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>  --}}


{{-- ============================================================
     POPULAR PRIESTS
============================================================ --}}

<section class="py-5 pg-section-cream">
    @include('frontend.priests._mandala')
    <div class="{{ $edge }} py-lg-3">

        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 pg-reveal">
            <div>
                <span class="pg-kicker">Verified &amp; Experienced</span>
                <h2 class="pg-title font-serif mb-0">Our Trusted Priests</h2>
                <div class="pg-rule mt-3"></div>
            </div>
            <a href="{{ route('priest.index') }}" class="btn pg-btn-maroon rounded-pill px-4 align-self-start align-self-md-auto">
                View All Priests <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row row-cols-sm-2 row-cols-lg-4 g-4 pg-scroll-row pg-reveal">
            @forelse($priests as $priest)
                <div class="col-9 col-sm">
                    <article class="card pg-card pg-card-compact pg-priest h-100 border-0 rounded-4 overflow-hidden text-center">
                        <div class="pg-priest-band"></div>

                        <div class="card-body px-3 pb-3 px-md-4 pb-md-4 pt-0 d-flex flex-column">
                            {{-- Round photo in the golden lotus, as on the priests' personal pages --}}
                            <div class="pg-priest-photo position-relative mx-auto">
                                <div class="pp-lotus position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
                                <div class="pp-lotus pp-lotus-front position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
                                <div class="pp-medal position-relative overflow-hidden rounded-circle mx-auto">
                                    <div class="ratio ratio-1x1 rounded-circle overflow-hidden bg-pn-cream">
                                        @if (!empty($priest['image']))
                                            <img
                                                src="{{ filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image']) }}"
                                                class="object-fit-cover"
                                                alt="{{ $priest['name'] }}"
                                                loading="lazy"
                                                {{ \App\Support\SmallPhoto::attributes($priest['image'], '(max-width: 767.98px) 50vw, 400px') }}
                                            >
                                        @else
                                            @include('frontend.priests._no-photo', ['name' => $priest['name']])
                                        @endif
                                    </div>
                                </div>

                                {{-- Verified tick --}}
                                <span class="position-absolute bottom-0 end-0 me-2 badge rounded-circle bg-success border border-3 border-white p-2 lh-1" title="Verified">
                                    <i class="bi bi-check-lg"></i>
                                    <span class="visually-hidden">Verified</span>
                                </span>
                            </div>

                            {{-- Name & Speciality --}}
                            <h3 class="font-serif h5 pg-card-title mb-1">{{ $priest['name'] }}</h3>

                            <p class="small pg-speciality fw-semibold text-uppercase mb-2 mb-md-3">{{ $priest['speciality'] }}</p>

                            {{-- Experience & Rating --}}
                            <div class="d-flex justify-content-center align-items-center flex-wrap gap-2 mb-2 mb-md-3">
                                <span class="badge rounded-pill pg-pill px-3 py-1 py-md-2">
                                    <i class="bi bi-award me-1"></i> {{ $priest['experience'] }}
                                </span>

                                <span class="badge rounded-pill bg-white text-secondary border px-3 py-1 py-md-2">
                                    @if ($priest['reviews'] > 0)
                                        <i class="bi bi-star-fill text-warning me-1"></i>
                                        {{ $priest['rating'] }} ({{ $priest['reviews'] }})
                                    @else
                                        No reviews yet
                                    @endif
                                </span>
                            </div>

                            {{-- Languages --}}
                            @if (!empty($priest['languages']))
                                <p class="small text-secondary mb-2 mb-md-4">
                                    <i class="bi bi-translate pg-gold-icon me-1"></i>
                                    {{ implode(' · ', $priest['languages']) }}
                                </p>
                            @endif

                            {{-- Action --}}
                            <a href="{{ route('priest.show', ['slug' => $priest['slug']]) }}" class="btn pg-btn-outline rounded-pill btn-sm w-100 mt-auto py-2">
                                View Profile <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Trusted priest profiles will be displayed here soon.
                    </div>
                </div>
            @endforelse
            @if (count($priests))
                {{-- Phone only: end-of-row arrow to the full list --}}
                <div class="col-5 d-sm-none">
                    <a href="{{ route('priest.index') }}" class="card pg-card h-100 border-0 rounded-4 d-flex flex-column align-items-center justify-content-center gap-3 text-center text-decoration-none p-3">
                        <span class="pg-arrow-btn rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                            <i class="bi bi-chevron-right fs-5"></i>
                        </span>
                        <span class="fw-semibold small pg-card-title">View all priests</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>


{{-- INVITATION FOR PRIESTS (registration page: /join-as-priest) --}}

<section class="py-5">
    <div class="{{ $edge }}">
        @include('frontend.priests._invite')
    </div>
</section>


{{-- HOW IT WORKS --}}

<section class="py-5">
    <div class="{{ $edge }} py-lg-3">
        <div class="text-center mb-5 pg-reveal">
            <span class="pg-kicker">Simple &amp; Sacred</span>
            <h2 class="pg-title font-serif mb-0">How Pooja Go Works</h2>
            <div class="pg-rule mx-auto mt-3"></div>
        </div>

        <div class="row g-2 g-md-4 pg-steps">
            @foreach ([
                ['bi-search-heart', 'Choose your pooja', 'Browse authentic rituals and pick the one that fits your occasion.'],
                ['bi-calendar2-check', 'Pick a date & priest', 'Select a convenient slot and share the devotee details.'],
                ['bi-flower2', 'Receive the blessings', 'The pooja is performed with care, with updates along the way.'],
            ] as $i => [$icon, $heading, $text])
                <div class="col-4 position-relative pg-reveal">
                    <div class="pg-step text-center h-100 px-1 px-md-3">
                        <span class="pg-step-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3 position-relative">
                            <i class="bi {{ $icon }}"></i>
                            <span class="pg-step-num fw-bold rounded-circle position-absolute">{{ $i + 1 }}</span>
                        </span>
                        <h3 class="h5 font-serif pg-card-title mb-2">{{ $heading }}</h3>
                        <p class="text-secondary small mb-0 mx-auto pg-step-text">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     DIGITAL POOJA
============================================================ --}}

{{-- <section class="py-5">

    <div class="container py-lg-4">
        <div class="pn-digital rounded-5 overflow-hidden text-white">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="p-4 p-md-5">
                        <span class="small text-warning fw-semibold text-uppercase">
                            Digital Pooja
                        </span>

                        <h2 class="font-serif display-6 fw-normal mt-3 mb-3">
                            Devotion,
                            wherever you are.
                        </h2>

                        <p class="text-white-50 mb-4">
                            Participate in sacred rituals,
                            receive blessings and stay connected
                            to your spiritual journey.
                        </p>

                        <a
                            href="{{ route('digital-pooja.index') }}"
                            class="btn btn-warning text-dark fw-semibold px-4"
                        >

                            Explore Digital Pooja

                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="w-100 h-100">
                        <img
                            src="{{ asset('images/home/hero2.webp') }}"
                            class="w-100 h-100 digital-pooja-image"
                            alt="Digital Pooja"
                            loading="lazy"
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</section> --}}


{{-- ============================================================
     ASTROLOGY
============================================================ --}}

<section class="py-5 pg-section-maroon position-relative overflow-hidden">
    <div class="{{ $edge }} py-lg-4 position-relative">
        <div class="text-center mb-5 pg-reveal">
            <span class="pg-kicker pg-kicker-light">Divine Guidance</span>
            <h2 class="pg-title font-serif text-white mb-0">Explore Astrology</h2>
            <div class="pg-rule mx-auto mt-3"></div>
            <p class="text-white-50 col-lg-6 mx-auto mt-3 mb-0">
                {{-- TEMP-HIDDEN: astrology-unfinished : was "Discover traditional astrology services for guidance, clarity and meaningful decisions." --}}
                Read today's Vedic horoscope for your rashi:
                love, career, finance and health.
            </p>
        </div>

        {{-- TEMP-HIDDEN: astrology-unfinished : original six-tile layout. To restore, remove this wrapper and delete the two-tile row below.
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
            @foreach($astrologyServices as $service)
                <div class="col pg-reveal">
                    <a
                        href="{{ match (Str::slug($service)) { 'horoscope' => route('astrology.horoscope'), 'kundli' => route('astrology.kundli'), 'match-making' => route('astrology.match-making'), 'numerology' => route('astrology.numerology'), 'palm-reading' => route('astrology.palm-reading'), 'vastu' => route('astrology.vastu'), default => route('astrology.index') } }}"
                        class="pg-astro d-flex flex-column align-items-center justify-content-center text-center rounded-4 h-100 p-4 text-decoration-none"
                    >
                        <span class="pg-astro-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi {{ $astrologyIcons[Str::slug($service)] ?? 'bi-stars' }}"></i>
                        </span>
                        <span class="fw-semibold">{{ $service }}</span>
                    </a>
                </div>
            @endforeach
        </div>
        --}}
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 justify-content-center">
            @foreach ($astrologyTiles as [$label, $icon, $url])
                <div class="col pg-reveal">
                    <a href="{{ $url }}" class="pg-astro d-flex flex-column align-items-center justify-content-center text-center rounded-4 h-100 p-4 text-decoration-none">
                        <span class="pg-astro-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi {{ $icon }}" aria-hidden="true"></i>
                        </span>
                        <span class="fw-semibold">{{ $label }}</span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     ONLINE STORE
============================================================ --}}

<section class="py-5">
    <div class="{{ $edge }} py-lg-3">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 pg-reveal">
            <div>
                <span class="pg-kicker">Online Store</span>
                <h2 class="pg-title font-serif mb-0">Pooja Samagri</h2>
                <div class="pg-rule mt-3"></div>
            </div>
            <a href="{{ route('store.index') }}" class="btn pg-btn-maroon rounded-pill px-4 align-self-start align-self-md-auto">
                Visit Store <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3 g-md-4 pg-reveal">
            @forelse($products as $product)
                <div class="col-6 col-lg-3">
                    <article class="card pg-card h-100 border-0 rounded-4 overflow-hidden">
                        <div class="pg-card-media ratio ratio-1x1 overflow-hidden bg-pn-cream">
                            @if (!empty($product['image']))
                                <img
                                    src="{{ filter_var($product['image'], FILTER_VALIDATE_URL) ? $product['image'] : asset($product['image']) }}"
                                    class="object-fit-cover"
                                    alt="{{ $product['name'] }}"
                                    loading="lazy"
                                    {{ \App\Support\SmallPhoto::attributes($product['image'], '(max-width: 767.98px) 50vw, 400px') }}
                                >
                            @else
                                <div class="d-flex align-items-center justify-content-center pg-priest-placeholder">
                                    <i class="bi bi-box-seam display-4"></i>
                                </div>
                            @endif
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <h3 class="h6 fw-semibold pg-card-title mb-1">{{ $product['name'] }}</h3>
                            <div class="small text-secondary mb-1">
                                @if ($product['reviews'] > 0)
                                    <i class="bi bi-star-fill me-1 text-warning" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ $product['rating'] }} ({{ $product['reviews'] }})
                                @else
                                    No reviews yet
                                @endif
                            </div>
                            <strong class="pg-price">{{ $product['price'] }}</strong>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Pooja samagri products will be displayed here soon.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>


{{-- ============================================================
     FAQ
============================================================ --}}

<section class="py-5 pg-section-cream">
    <div class="{{ $edge }} py-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4 pg-reveal">
                <span class="pg-kicker">Need Help?</span>
                <h2 class="pg-title font-serif mb-0">Frequently Asked Questions</h2>
                <div class="pg-rule mt-3 mb-3"></div>
                <p class="text-secondary mb-0">
                    Everything you need to know about booking poojas,
                    priests and prasadam with Pooja Go.
                </p>
            </div>

            <div class="col-lg-8 pg-reveal">
                <div class="accordion pg-faq" id="homeFaq">
                    @foreach($faqs as $index => $faq)
                        <div class="accordion-item bg-white border-0 rounded-4 mb-3 overflow-hidden">
                            <h2 class="accordion-header" id="faqHeading{{ $index }}">
                                <button
                                    class="accordion-button {{ $index !== 0 ? 'collapsed' : '' }} fw-semibold"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#faq{{ $index }}"
                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                    aria-controls="faq{{ $index }}"
                                >
                                    {{ $faq['question'] }}
                                </button>
                            </h2>

                            <div
                                id="faq{{ $index }}"
                                class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                data-bs-parent="#homeFaq"
                            >
                                <div class="accordion-body text-secondary pt-0">
                                    {{ $faq['answer'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>


{{-- FINAL CTA --}}

<section class="py-5">
    <div class="{{ $edge }} py-lg-3">
        <div class="pg-cta position-relative overflow-hidden rounded-5 text-center px-4 py-5 p-md-5 pg-reveal">
            <i class="bi bi-flower1 display-5 pg-gold-text position-relative"></i>

            <h2 class="font-serif display-6 text-white mt-3 position-relative">
                Make every moment meaningful.
            </h2>

            <p class="text-white-50 col-lg-6 mx-auto mb-4 position-relative">
                Discover authentic spiritual experiences
                designed around your needs.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-3 position-relative">
                <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold rounded-pill px-4 py-2 position-relative overflow-hidden">
                    Explore Poojas <i class="bi bi-arrow-right ms-1"></i>
                </a>
                <a href="{{ route('donation.index') }}" class="btn pg-btn-ghost rounded-pill px-4 py-2">
                    Make a Donation
                </a>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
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
