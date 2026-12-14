@extends('layouts.app')

{{--
    Shared layout for the policy pages (Terms, Privacy, Refund, Shipping, Disclaimer).
    Each page sets $legal (route, title, seo, summary, highlights, sections) in a php block
    and writes its numbered sections into the legal_body section with the legal.section component.
    Business details come from config/legal.php; support phone/email/hours/address
    from the admin "contact" settings (same source as the footer and Contact page).
--}}

@php
    $legalConfig = \App\Support\LegalDetails::all();
    $legalUpdated = \Illuminate\Support\Carbon::parse($legalConfig['last_updated']);
    $legalUrl = route($legal['route']);

    $legalContact = \Illuminate\Support\Facades\Cache::remember('legal.contact', 600, function () {
        try {
            return \App\Models\SystemSetting::query()
                ->where('group', 'contact')
                ->where('is_public', true)
                ->where('is_active', true)
                ->pluck('value', 'key')
                ->only(['phone', 'email', 'hours', 'address'])
                ->filter()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    });

    $legalPolicies = [
        'terms' => ['Terms & Conditions', 'bi-file-earmark-text', 'The rules for using Pooja Go, booking services and buying from the store.'],
        'privacy' => ['Privacy Policy', 'bi-shield-lock', 'What personal data we collect, why, who we share it with and your rights.'],
        'refund' => ['Cancellation & Refund Policy', 'bi-arrow-counterclockwise', 'How to cancel or reschedule, refund amounts and how long refunds take.'],
        'shipping' => ['Shipping Policy', 'bi-truck', 'Where we deliver, dispatch and delivery times, charges, tracking and failed deliveries.'],
        'disclaimer' => ['Disclaimer', 'bi-info-circle', 'The limits of our spiritual, astrology and product information, and of our liability.'],
    ];

    $legalStructured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $legalUrl . '#webpage',
                'url' => $legalUrl,
                'name' => $legal['title'],
                'description' => $legal['description'],
                'inLanguage' => 'en-IN',
                'dateModified' => $legalUpdated->toDateString(),
                'isPartOf' => ['@type' => 'WebSite', 'name' => $legalConfig['brand'], 'url' => route('home')],
                'publisher' => ['@type' => 'Organization', 'name' => $legalConfig['brand'], 'url' => route('home'), 'logo' => asset('images/favicon.png')],
                'breadcrumb' => ['@id' => $legalUrl . '#breadcrumb'],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $legalUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $legal['title'], 'item' => $legalUrl],
                ],
            ],
        ],
    ];

    $legalFirst = array_key_first($legal['sections']);
@endphp

@section('title', $legal['seo_title'])

@section('meta_description', $legal['description'])

@push('head')
    <link rel="canonical" href="{{ $legalUrl }}">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $legalConfig['brand'] }}">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $legal['seo_title'] }}">
    <meta property="og:description" content="{{ $legal['description'] }}">
    <meta property="og:url" content="{{ $legalUrl }}">
    <meta property="og:image" content="{{ asset('images/favicon.png') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $legal['seo_title'] }}">
    <meta name="twitter:description" content="{{ $legal['description'] }}">
    <script type="application/ld+json">{!! json_encode($legalStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page lg-page" data-lg-page>

    {{-- ============================ HERO ============================ --}}
    <section class="pp-hero lg-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none d-print-none" aria-hidden="true"></div>
        <div class="container position-relative pt-3 pb-4 pb-lg-5">
            <nav aria-label="breadcrumb" class="mb-4 d-print-none">
                <ol class="breadcrumb bk-crumbs small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $legal['title'] }}</li>
                </ol>
            </nav>

            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <span class="lg-eyebrow d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold text-uppercase mb-3">
                        <i class="bi {{ $legalPolicies[$legal['route']][1] }}" aria-hidden="true"></i> {{ $legal['eyebrow'] }}
                    </span>
                    <h1 class="font-serif lg-title mb-3">{{ $legal['title'] }}</h1>
                    <p class="pp-lead mb-4">{{ $legal['summary'] }}</p>
                    <ul class="list-unstyled d-flex flex-wrap gap-2 gap-sm-3 small mb-0">
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-calendar-check pp-gold" aria-hidden="true"></i>
                            Last updated <time datetime="{{ $legalUpdated->toDateString() }}" class="fw-semibold">{{ $legalUpdated->format('j F Y') }}</time>
                        </li>
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-clock pp-gold" aria-hidden="true"></i> {{ $legal['read_time'] }} min read
                        </li>
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-geo-alt pp-gold" aria-hidden="true"></i> Applies in India
                        </li>
                    </ul>
                </div>

                <div class="col-lg-4 d-none d-lg-block d-print-none">
                    <div class="lg-glass rounded-4 p-4">
                        <p class="lg-kicker small fw-semibold text-uppercase mb-3">Our policies</p>
                        <nav class="d-grid gap-2" aria-label="Policies">
                            @foreach ($legalPolicies as $key => [$name, $icon])
                                <a href="{{ route($key) }}" @class(['lg-policy-link d-flex align-items-center gap-3 rounded-3 px-3 py-2 text-decoration-none', 'is-active' => $key === $legal['route']]) @if ($key === $legal['route']) aria-current="page" @endif>
                                    <i class="bi {{ $icon }}" aria-hidden="true"></i>
                                    <span class="fw-semibold">{{ $name }}</span>
                                    <i class="bi bi-chevron-right ms-auto small" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </div>
            </div>

            {{-- Policy switcher on phones and tablets --}}
            <nav class="lg-switch d-flex d-lg-none gap-2 overflow-auto mt-4 pb-1 d-print-none" aria-label="Policies">
                @foreach ($legalPolicies as $key => [$name, $icon])
                    <a href="{{ route($key) }}" @class(['lg-pill d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 small fw-semibold text-nowrap text-decoration-none flex-shrink-0', 'is-active' => $key === $legal['route']]) @if ($key === $legal['route']) aria-current="page" @endif>
                        <i class="bi {{ $icon }}" aria-hidden="true"></i> {{ ['terms' => 'Terms', 'privacy' => 'Privacy', 'refund' => 'Refunds', 'shipping' => 'Shipping', 'disclaimer' => 'Disclaimer'][$key] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    {{-- ===================== PHONE / TABLET "ON THIS PAGE" BAR ===================== --}}
    <div class="lg-tocbar sticky-top d-lg-none bg-white border-bottom d-print-none">
        <div class="container d-flex align-items-center gap-3 py-2">
            <button type="button" class="btn btn-sm lg-toc-btn rounded-pill d-inline-flex align-items-center gap-2 flex-shrink-0" data-bs-toggle="offcanvas" data-bs-target="#lgTocPanel" aria-controls="lgTocPanel">
                <i class="bi bi-list-ul" aria-hidden="true"></i> Contents
            </button>
            <span class="small fw-semibold text-truncate lg-current" data-lg-current>{{ $legal['sections'][$legalFirst] }}</span>
        </div>
    </div>

    {{-- ============================ BODY ============================ --}}
    <section class="lg-body py-4 py-lg-5">
        <div class="container">
            <div class="row g-4 g-xl-5">

                <aside class="col-lg-4 col-xl-3 d-print-none">
                    <div class="lg-aside">
                        <div class="offcanvas-lg offcanvas-bottom lg-offcanvas" tabindex="-1" id="lgTocPanel" aria-labelledby="lgTocTitle">
                            <div class="offcanvas-header border-bottom">
                                <h2 class="offcanvas-title h6 fw-semibold mb-0" id="lgTocTitle">Contents</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#lgTocPanel" aria-label="Close"></button>
                            </div>
                            <div class="offcanvas-body d-block p-3 p-lg-0">
                                <div class="lg-toc-card rounded-4 p-lg-3">
                                    <p class="lg-kicker small fw-semibold text-uppercase px-2 mb-2 d-none d-lg-block">On this page</p>
                                    <nav id="lgToc" class="nav flex-column flex-nowrap lg-toc" aria-label="Sections">
                                        @foreach ($legal['sections'] as $id => $title)
                                            <a class="nav-link lg-toc-link d-flex gap-2 rounded-3" href="#{{ $id }}" data-lg-link>
                                                <span class="lg-toc-num flex-shrink-0">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                                <span>{{ $title }}</span>
                                            </a>
                                        @endforeach
                                    </nav>
                                </div>
                                <button type="button" class="btn lg-print-btn rounded-pill w-100 d-none d-lg-inline-flex align-items-center justify-content-center gap-2 mt-3" data-lg-print>
                                    <i class="bi bi-printer" aria-hidden="true"></i> Print or save as PDF
                                </button>
                            </div>
                        </div>
                    </div>
                </aside>

                <div class="col-lg-8 col-xl-9" data-bs-spy="scroll" data-bs-target="#lgToc" data-bs-root-margin="0px 0px -65%">

                    {{-- At a glance --}}
                    <div class="lg-glance rounded-4 p-3 p-sm-4 p-lg-5 mb-3 mb-lg-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-stars lg-glance-icon" aria-hidden="true"></i>
                            <h2 class="font-serif h4 mb-0 lg-h2">At a glance</h2>
                        </div>
                        <p class="pd-muted mb-4">{{ $legal['glance_intro'] }}</p>
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            @foreach ($legal['highlights'] as [$icon, $heading, $text])
                                <div class="col">
                                    <div class="d-flex gap-3 h-100 bg-white rounded-3 p-3 lg-glance-item">
                                        <span class="lg-glance-badge rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                                        <div>
                                            <h3 class="h6 fw-semibold mb-1 lg-ink">{{ $heading }}</h3>
                                            <p class="small pd-muted mb-0">{{ $text }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p class="small pd-muted mt-4 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>This summary is for convenience. The full text below is what applies.</p>
                    </div>

                    @yield('legal_body')

                    {{-- Contact and grievance --}}
                    <div class="lg-contact rounded-4 p-3 p-sm-4 p-lg-5 mt-4 position-relative overflow-hidden">
                        <div class="row g-4 position-relative">
                            <div class="col-md-6">
                                <p class="lg-kicker small fw-semibold text-uppercase mb-2">Grievance Officer</p>
                                <h2 class="font-serif h4 text-white mb-3">Questions or a complaint?</h2>
                                <ul class="list-unstyled small d-grid gap-2 mb-0 pp-soft">
                                    <li><i class="bi bi-person-badge pp-gold me-2" aria-hidden="true"></i>{{ $legalConfig['grievance_officer']['name'] }}, {{ $legalConfig['grievance_officer']['designation'] }}</li>
                                    <li class="text-break"><i class="bi bi-envelope pp-gold me-2" aria-hidden="true"></i>{{ $legalConfig['grievance_officer']['email'] }}</li>
                                    <li><i class="bi bi-telephone pp-gold me-2" aria-hidden="true"></i>{{ $legalConfig['grievance_officer']['phone'] }}</li>
                                    <li><i class="bi bi-building pp-gold me-2" aria-hidden="true"></i>{{ $legalConfig['entity_name'] }}, {{ $legalConfig['registered_address'] }}</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <div class="lg-glass rounded-4 p-3 p-sm-4 h-100">
                                    <p class="lg-kicker small fw-semibold text-uppercase mb-2">Customer support</p>
                                    <ul class="list-unstyled small d-grid gap-2 mb-4 pp-soft">
                                        @isset($legalContact['phone'])
                                            <li><i class="bi bi-telephone pp-gold me-2" aria-hidden="true"></i><a class="lg-contact-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $legalContact['phone']) }}">{{ $legalContact['phone'] }}</a></li>
                                        @endisset
                                        @isset($legalContact['email'])
                                            <li class="text-break"><i class="bi bi-envelope pp-gold me-2" aria-hidden="true"></i><a class="lg-contact-link" href="mailto:{{ $legalContact['email'] }}">{{ $legalContact['email'] }}</a></li>
                                        @endisset
                                        @isset($legalContact['hours'])
                                            <li><i class="bi bi-clock pp-gold me-2" aria-hidden="true"></i>{{ $legalContact['hours'] }}</li>
                                        @endisset
                                        <li><i class="bi bi-reply pp-gold me-2" aria-hidden="true"></i>We acknowledge complaints within 24 hours and aim to resolve them within 15 days.</li>
                                    </ul>
                                    <a href="{{ route('support.contact') }}" class="btn pg-btn-gold rounded-pill px-4 d-inline-flex align-items-center gap-2 d-print-none">
                                        Contact us <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Related policies --}}
                    <div class="mt-4 pt-2 d-print-none">
                        <h2 class="font-serif h5 lg-h2 mb-3">Related policies</h2>
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            @foreach ($legalPolicies as $key => [$name, $icon, $blurb])
                                @continue($key === $legal['route'])
                                <div class="col">
                                    <a href="{{ route($key) }}" class="lg-related d-flex gap-3 h-100 rounded-4 bg-white p-3 p-lg-4 text-decoration-none">
                                        <span class="lg-glance-badge rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                                        <span>
                                            <span class="d-block fw-semibold lg-ink mb-1">{{ $name }}</span>
                                            <span class="d-block small pd-muted">{{ $blurb }}</span>
                                        </span>
                                        <i class="bi bi-arrow-right ms-auto lg-related-arrow" aria-hidden="true"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
</div>
@endsection
