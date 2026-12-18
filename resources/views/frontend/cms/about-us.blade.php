@extends('layouts.app')

{{--
    About Us (/pages/about-us). Static, honest copy: no invented history, numbers, people or awards.
    Styles: resources/css/about.css (ab-*), reusing .pp-hero/.pp-hero-glow/.pp-lead/.pp-soft/.pp-gold
    (priest-profile.css), .pd-page/.pd-muted (pooja-detail.css), .lg-eyebrow/.lg-meta/.lg-glass/.lg-kicker/
    .lg-contact (legal.css), .pg-kicker/.pg-title/.pg-btn-* (home.css) and the .pg-tint-* colours (header.css).
--}}

@php
    $abUrl = route('about');
    $abSupport = \App\Support\SupportContact::details();
    // TEMP-HIDDEN: astrology/donations : original line kept below
    // $abTitle = 'About Pooja Go | Pooja Booking, Verified Priests, Astrology & Pooja Store';
    $abTitle = 'About Pooja Go | Pooja Booking, Verified Priests & Pooja Store';
    // TEMP-HIDDEN: astrology/donations : original line kept below
    // $abDescription = 'Pooja Go helps devotees book poojas, find verified priests, consult astrology, buy pooja samagri and make donations online, with clear prices and real support.';
    $abDescription = 'Pooja Go helps devotees book poojas, find verified priests and buy pooja samagri online, with clear prices and real support.';

    // What we offer: one card per service, with the same art and tint as the header menu.
    $abServices = [
        [
            'title' => 'Pooja booking',
            'text' => 'Choose from poojas, homams and other rituals, see what each one includes and its price up front, then pick a date that suits your family.',
            'route' => 'pooja.index',
            'cta' => 'Explore poojas',
            'img' => 'images/menu/poojas-temple.webp',
            'size' => [269, 300],
            'tint' => 'rose',
        ],
        [
            'title' => 'Verified priests',
            'text' => 'Browse priest profiles with their languages, services and reviews, and book one for a ceremony at your home. Only approved profiles are listed.',
            'route' => 'priest.index',
            'cta' => 'Find a priest',
            'img' => 'images/menu/priests-havan.webp',
            'size' => [300, 261],
            'tint' => 'peach',
        ],
        // TEMP-HIDDEN: astrology/donations
        // [
        //     'title' => 'Astrology',
        //     'text' => 'Read your daily horoscope and ask for guidance on kundli, match-making, numerology, palm reading and vastu.',
        //     'route' => 'astrology.index',
        //     'cta' => 'Visit astrology',
        //     'img' => 'images/menu/astrology-zodiac.webp',
        //     'size' => [299, 300],
        //     'tint' => 'lilac',
        // ],
        [
            'title' => 'Pooja store',
            'text' => 'Order pooja samagri, idols and essentials for your rituals and festivals at home, with online payment or cash on delivery.',
            'route' => 'store.index',
            'cta' => 'Shop the store',
            'img' => 'images/menu/store-gift-bag.webp',
            'size' => [295, 300],
            'tint' => 'cream',
        ],
        // TEMP-HIDDEN: astrology/donations
        // [
        //     'title' => 'Donations',
        //     'text' => 'Offer a donation for a birthday, an anniversary, in someone\'s memory or for annadanam, and get a receipt in your account.',
        //     'route' => 'donation.index',
        //     'cta' => 'Make a donation',
        //     'img' => 'images/menu/donations-hand.webp',
        //     'size' => [300, 209],
        //     'tint' => 'blush',
        // ],
    ];

    // How it works: four plain steps that hold for every service.
    $abSteps = [
        // TEMP-HIDDEN: astrology/donations : original line kept below
        // ['bi-search-heart', 'Choose', 'Pick a pooja, a priest, an astrology service, a store item or a donation.'],
        ['bi-search-heart', 'Choose', 'Pick a pooja, a priest or a store item.'],
        ['bi-calendar2-check', 'Plan', 'Select the date, time, package or quantity, and add your family details for the sankalpam.'],
        ['bi-shield-lock', 'Pay securely', 'Pay online through a secure payment gateway. Store orders can also be paid on delivery.'],
        ['bi-bell', 'Stay updated', 'Find every booking, order and donation in your account, with help a message away.'],
    ];

    // Our promises: only what the site actually does.
    $abValues = [
        ['bi-flower1', 'Rooted in tradition', 'We respect the vidhi of every ritual and the customs of each family, and we keep the experience simple without cutting corners.'],
        ['bi-patch-check', 'Verified priests', 'Every priest profile is reviewed and approved by our team before it can be booked on Pooja Go.'],
        ['bi-tag', 'Clear prices', 'You see what a pooja or product costs, and what it includes, before you pay. No surprises at the end.'],
        ['bi-shield-check', 'Safe and private', 'Payments go through a secure gateway, and your details are used only to serve you, as our Privacy Policy explains.'],
        ['bi-arrow-counterclockwise', 'Fair policies', 'Cancellation, refund and shipping rules are written down plainly, so you know where you stand.'],
        ['bi-headset', 'Real people to help', 'Call, email or raise a ticket, and a member of our team will reply and stay with you until it is sorted.'],
    ];

    $abStructured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'AboutPage',
                '@id' => $abUrl . '#webpage',
                'url' => $abUrl,
                'name' => 'About Pooja Go',
                'description' => $abDescription,
                'inLanguage' => 'en-IN',
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'Pooja Go', 'url' => route('home')],
                'about' => ['@id' => route('home') . '#organization'],
                'mainEntity' => ['@id' => route('home') . '#organization'],
            ],
            [
                '@type' => 'Organization',
                '@id' => route('home') . '#organization',
                'name' => 'Pooja Go',
                'url' => route('home'),
                'logo' => asset('images/favicon.png'),
                'description' => $abDescription,
                'areaServed' => 'IN',
                // TEMP-HIDDEN: astrology/donations : original line kept below
                // 'knowsAbout' => ['Pooja booking', 'Hindu priests', 'Astrology', 'Pooja samagri', 'Donations'],
                'knowsAbout' => ['Pooja booking', 'Hindu priests', 'Pooja samagri'],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'url' => route('support.contact'),
                    'email' => $abSupport['email'],
                    'telephone' => $abSupport['phone'],
                    'areaServed' => 'IN',
                    'availableLanguage' => ['English'],
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Us', 'item' => $abUrl],
                ],
            ],
        ],
    ];
@endphp

@section('title', $abTitle)

@section('meta_description', $abDescription)

@push('head')
    <link rel="canonical" href="{{ $abUrl }}">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $abTitle }}">
    <meta property="og:description" content="{{ $abDescription }}">
    <meta property="og:url" content="{{ $abUrl }}">
    <meta property="og:image" content="{{ asset('images/favicon.png') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $abTitle }}">
    <meta name="twitter:description" content="{{ $abDescription }}">
    <script type="application/ld+json">{!! json_encode($abStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page ab-page">

    {{-- ============================ HERO ============================ --}}
    <section class="pp-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
        <div class="container position-relative py-4 py-md-5">
            <nav aria-label="breadcrumb" class="mb-3 mb-md-4">
                <ol class="breadcrumb ab-crumbs small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">About Us</li>
                </ol>
            </nav>
            <div class="row g-4 g-xl-5 align-items-center">

                <div class="col-lg-7">
                    <span class="lg-eyebrow d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold text-uppercase mb-3">
                        <i class="bi bi-flower2" aria-hidden="true"></i> About Pooja Go
                    </span>
                    <h1 class="font-serif ab-title mb-3">Devotion, made <span class="ab-title-accent">simple</span></h1>
                    <p class="pp-lead mb-4">
                        Pooja Go brings the poojas, priests and sacred essentials your family relies on into one
                        trusted place. Book a ritual, consult an astrologer, order samagri or offer a donation,
                        all with clear prices and people ready to help.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-3 mb-4">
                        <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold btn-lg position-relative overflow-hidden rounded-pill px-4 d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-flower1" aria-hidden="true"></i> Explore poojas
                        </a>
                        <a href="{{ route('support.contact') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4 d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-chat-heart" aria-hidden="true"></i> Talk to us
                        </a>
                    </div>
                    <ul class="list-unstyled d-flex flex-wrap gap-2 small mb-0">
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-patch-check pp-gold" aria-hidden="true"></i> Verified priests
                        </li>
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-shield-lock pp-gold" aria-hidden="true"></i> Secure payments
                        </li>
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-headset pp-gold" aria-hidden="true"></i> Real support
                        </li>
                    </ul>
                </div>

                {{-- Purpose card --}}
                <div class="col-lg-5">
                    <div class="lg-glass ab-purpose rounded-4 p-3 p-sm-4">
                        <p class="lg-kicker small fw-semibold text-uppercase mb-3">Why we exist</p>
                        <div class="d-grid gap-3">
                            <div class="d-flex gap-3">
                                <span class="ab-medal rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-bullseye" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="h6 fw-semibold text-white mb-1">Our mission</h2>
                                    <p class="small pp-soft mb-0">To make authentic Hindu rituals and spiritual services easy to arrange for every devotee, wherever they live.</p>
                                </div>
                            </div>
                            <div class="d-flex gap-3">
                                <span class="ab-medal rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-eye" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="h6 fw-semibold text-white mb-1">Our vision</h2>
                                    <p class="small pp-soft mb-0">A home where tradition is never skipped for lack of time, a priest or the right samagri.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ============================ OUR STORY ============================ --}}
    <section class="py-5">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-6">
                    <span class="pg-kicker">Our story</span>
                    <h2 class="pg-title font-serif mb-3">Keeping family traditions within reach</h2>
                    <p class="pd-muted mb-3">
                        Every family has its rituals: a Satyanarayana pooja for a new home, a homam for good health,
                        prayers on a birthday or in memory of someone dear. Yet arranging them has become harder.
                        Finding a priest who knows the right vidhi, gathering every item of samagri and fitting it all
                        around work and travel can turn a sacred moment into a stressful one.
                    </p>
                    <p class="pd-muted mb-0">
                        Pooja Go was started to take that weight off. We bring the pieces together in one place, so you
                        can spend less time arranging and more time praying with the people you love.
                    </p>
                </div>
                <div class="col-lg-6">
                    <div class="ab-quote rounded-4 position-relative overflow-hidden p-4 p-md-5">
                        <i class="bi bi-quote ab-quote-mark position-absolute top-0 end-0 me-3" aria-hidden="true"></i>
                        <p class="font-serif ab-quote-text pe-4 pe-md-5 mb-4">
                            We believe devotion should never wait for convenience. When the arrangements are easy,
                            the prayer gets the attention it deserves.
                        </p>
                        <div class="row row-cols-1 row-cols-sm-3 g-3">
                            @foreach ([['bi-house-heart', 'For every home'], ['bi-translate', 'Many traditions'], ['bi-people', 'Built for families']] as [$abIcon, $abLabel])
                                <div class="col">
                                    <div class="d-flex flex-sm-column align-items-center align-items-sm-start gap-2">
                                        <i class="bi {{ $abIcon }} ab-quote-icon" aria-hidden="true"></i>
                                        <span class="small fw-semibold text-white">{{ $abLabel }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ WHAT WE OFFER ============================ --}}
    <section class="ab-offer py-5" aria-labelledby="ab-offer-title">
        <div class="container">
            <div class="text-center mx-auto mb-4 mb-md-5 ab-intro">
                <span class="pg-kicker">What we offer</span>
                <h2 id="ab-offer-title" class="pg-title font-serif mb-2">Everything for your pooja, in one place</h2>
                {{-- TEMP-HIDDEN: astrology/donations : was "Five services, one account, and the same care behind each of them." --}}
                <p class="pd-muted mb-0">Three services, one account, and the same care behind each of them.</p>
            </div>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-lg-4 justify-content-center">
                @foreach ($abServices as $abService)
                    <div class="col">
                        <a href="{{ route($abService['route']) }}" class="ab-service pg-tint-{{ $abService['tint'] }} d-flex flex-column h-100 rounded-4 position-relative overflow-hidden p-4 text-decoration-none">
                            <img src="{{ asset($abService['img']) }}" alt="" width="{{ $abService['size'][0] }}" height="{{ $abService['size'][1] }}" loading="lazy" decoding="async" class="ab-service-art position-absolute end-0 bottom-0 pe-none">
                            <h3 class="font-serif h4 ab-service-title mb-2">{{ $abService['title'] }}</h3>
                            <p class="ab-service-text small mb-4">{{ $abService['text'] }}</p>
                            <span class="ab-service-cta mt-auto d-inline-flex align-items-center gap-2 small fw-semibold">
                                {{ $abService['cta'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================ HOW IT WORKS ============================ --}}
    <section class="py-5" aria-labelledby="ab-steps-title">
        <div class="container">
            <div class="text-center mx-auto mb-4 mb-md-5 ab-intro">
                <span class="pg-kicker">How it works</span>
                <h2 id="ab-steps-title" class="pg-title font-serif mb-2">From intention to blessing in four steps</h2>
                <p class="pd-muted mb-0">The same simple flow, whether you are booking a homam or ordering diya wicks.</p>
            </div>
            <ol class="list-unstyled row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4 mb-0">
                @foreach ($abSteps as $abIndex => [$abIcon, $abStepTitle, $abStepText])
                    <li class="col">
                        <div class="ab-step bg-white h-100 rounded-4 position-relative p-4">
                            <span class="ab-step-num position-absolute top-0 end-0 m-3 font-serif" aria-hidden="true">{{ str_pad($abIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="ab-step-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3"><i class="bi {{ $abIcon }}" aria-hidden="true"></i></span>
                            <h3 class="h5 fw-semibold ab-ink mb-2"><span class="visually-hidden">Step {{ $abIndex + 1 }}: </span>{{ $abStepTitle }}</h3>
                            <p class="small pd-muted mb-0">{{ $abStepText }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ============================ OUR PROMISE ============================ --}}
    <section class="ab-values py-5" aria-labelledby="ab-values-title">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4">
                    <div class="ab-values-intro">
                        <span class="pg-kicker">Our promise</span>
                        <h2 id="ab-values-title" class="pg-title font-serif mb-3">What you can count on</h2>
                        <p class="pd-muted mb-4">These are the standards we hold ourselves to on every booking, order and donation.</p>
                        <a href="{{ route('refund') }}" class="btn pg-btn-outline rounded-pill px-4 d-inline-flex align-items-center gap-2">
                            Read our policies <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="row row-cols-1 row-cols-sm-2 g-3">
                        @foreach ($abValues as [$abIcon, $abValueTitle, $abValueText])
                            <div class="col">
                                <div class="ab-value bg-white d-flex gap-3 h-100 rounded-4 p-3 p-sm-4">
                                    <span class="ab-value-icon rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $abIcon }}" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="h6 fw-semibold ab-ink mb-1">{{ $abValueTitle }}</h3>
                                        <p class="small pd-muted mb-0">{{ $abValueText }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ CALL TO ACTION ============================ --}}
    <section class="pb-5">
        <div class="container">
            <div class="lg-contact rounded-4 position-relative overflow-hidden p-4 p-md-5">
                <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
                <div class="row g-4 align-items-center position-relative">
                    <div class="col-lg-7">
                        <p class="lg-kicker small fw-semibold text-uppercase mb-2">Begin with Pooja Go</p>
                        <h2 class="font-serif ab-cta-title text-white mb-2">Planning a pooja for your family?</h2>
                        <p class="pp-soft mb-0">Book it today, or tell us what you need and we will help you choose the right ritual and priest.</p>
                    </div>
                    <div class="col-lg-5">
                        <div class="d-flex flex-column flex-sm-row justify-content-lg-end gap-2 gap-sm-3">
                            <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold btn-lg position-relative overflow-hidden rounded-pill px-4 d-inline-flex align-items-center justify-content-center gap-2">
                                Book a pooja <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                            <a href="{{ route('support.contact') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4 d-inline-flex align-items-center justify-content-center gap-2">
                                Contact us
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
