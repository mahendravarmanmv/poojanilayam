@extends('layouts.app')

{{--
    A priest's personal page at their own short address (poojago.com/karthiksharma).
    It carries the priest's name instead of the PoojaGo menu, shows no other priests,
    and shares its sections, wording and SEO with the directory profile (show.blade.php).
--}}

@php
    $money = \App\Services\Priests\PriestProfilePage::money(...);
    $starClass = \App\Services\Priests\PriestProfilePage::starClass(...);

    $hasReviews = $priest['reviews'] > 0;
    $rating = $priest['rating_value'];
    $bioParagraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $priest['bio']))));
    $hasServices = $services->isNotEmpty();

    $shareText = 'Namaste! See the services and open dates of ' . $priest['name'] . ' and book online: ' . $personalUrl;
    $whatsappUrl = 'https://wa.me/?text=' . rawurlencode($shareText);
    $shortAddress = preg_replace('#^https?://(www\.)?#', '', $personalUrl);

    $menu = array_filter([
        'ppAbout' => 'About',
        'ppServices' => 'Services',
        'availability' => $hasServices ? 'Open dates' : null,
        'reviews' => $hasReviews ? 'Reviews' : null,
    ]);
@endphp

@section('standalone', '1')
@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    @include('frontend.priests._seo')
@endpush

@section('content')
<div class="pd-page pp-page pp-site" data-pd-page>

    {{-- ============================ The priest's own header ============================ --}}
    <header class="pp-site-bar sticky-top">
        <div class="container d-flex align-items-center gap-2 gap-sm-3 py-2">
            <a href="{{ $personalUrl }}" class="d-flex align-items-center gap-2 text-decoration-none me-auto pd-minw-0">
                @if ($photo)
                    <img src="{{ $photo }}" class="pp-site-face rounded-circle object-fit-cover flex-shrink-0" alt="" width="44" height="44">
                @else
                    <span class="pp-site-face pp-site-initials rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $initials }}</span>
                @endif
                <span class="lh-sm pd-minw-0">
                    <strong class="font-serif text-white d-block text-truncate">{{ $priest['name'] }}</strong>
                    <span class="pp-soft small d-block text-truncate">{{ $priest['title'] }}</span>
                </span>
            </a>

            <nav class="d-none d-lg-block flex-shrink-0" aria-label="On this page">
                <ul class="nav flex-nowrap">
                    @foreach ($menu as $anchor => $label)
                        <li class="nav-item"><a class="nav-link pp-site-link px-3" href="#{{ $anchor }}" data-pd-jump>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <button type="button" class="btn pg-btn-ghost rounded-circle p-0 pp-site-share d-inline-flex align-items-center justify-content-center flex-shrink-0"
                    data-pd-share data-title="{{ $priest['name'] }}" data-url="{{ $personalUrl }}" aria-label="Share this page" title="Share">
                <i class="bi bi-share" aria-hidden="true"></i>
            </button>
            @if ($hasServices)
                <a href="{{ $bookUrl }}" class="btn pg-btn-gold rounded-pill px-3 px-sm-4 flex-shrink-0 position-relative overflow-hidden" rel="nofollow">Book<span class="d-none d-sm-inline"> Now</span></a>
            @endif
        </div>
    </header>

    @include('frontend.priests._mandala')

    {{-- ============================ Hero ============================ --}}
    <section class="pp-hero position-relative overflow-hidden">
        <div class="pp-toran position-absolute top-0 start-0 w-100 pe-none" aria-hidden="true"></div>
        <div class="pp-oms position-absolute top-0 start-0 w-100 h-100 overflow-hidden pe-none user-select-none" aria-hidden="true" lang="sa">
            @for ($i = 0; $i < 7; $i++)
                <span class="position-absolute top-100 lh-1">ॐ</span>
            @endfor
        </div>
        <div class="container position-relative pp-site-hero">
            <div class="row g-4 g-lg-5 align-items-center flex-md-row-reverse">
                <div class="col-12 col-md-5">
                    <div class="pp-portrait-wrap position-relative mx-auto">
                        <div class="pp-site-mandala position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
                        <div class="pp-lotus position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
                        <div class="pp-lotus pp-lotus-front position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
                        <div class="pp-medal position-relative overflow-hidden rounded-circle mx-auto">
                            <div class="ratio ratio-1x1 rounded-circle overflow-hidden">
                                @if ($photo)
                                    <img src="{{ $photo }}" class="pp-rel-img w-100 h-100 object-fit-cover" alt="{{ $priest['name'] }}" width="480" height="480" fetchpriority="high">
                                @else
                                    <div class="pp-monogram-box d-flex align-items-center justify-content-center" role="img" aria-label="{{ $priest['name'] }}">
                                        <svg class="pp-site-seal position-absolute pe-none" aria-hidden="true"><use href="#ppMandala"/></svg>
                                        <span class="pp-site-om position-relative text-center lh-1"><span class="d-block" lang="sa">ॐ</span><span class="pp-site-mono font-serif d-block mt-2">{{ $initials }}</span></span>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <span class="pp-seal position-absolute start-50 translate-middle-x d-inline-flex align-items-center gap-2 rounded-pill fw-semibold text-nowrap">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified by PoojaGo
                        </span>
                    </div>
                </div>

                <div class="col-12 col-md-7 pe-md-5 text-center text-md-start">
                    <p class="pp-shloka pp-gold mb-3" lang="sa">॥ श्री गणेशाय नमः ॥</p>
                    <h1 class="pp-name pp-site-name font-serif fw-bold mb-3">{{ $priest['name'] }}</h1>

                    <ul class="list-unstyled d-flex flex-wrap justify-content-center justify-content-md-start column-gap-3 row-gap-1 mb-3 pp-soft">
                        <li><i class="bi bi-flower2 me-1 pp-gold" aria-hidden="true"></i>{{ $priest['title'] }}</li>
                        @if ($priest['location'] !== '')
                            <li><i class="bi bi-geo-alt me-1 pp-gold" aria-hidden="true"></i>{{ $priest['location'] }}</li>
                        @endif
                        @if ($hasReviews)
                            <li><a href="#reviews" class="pp-rating" data-pd-jump><i class="bi bi-star-fill me-1 pp-gold" aria-hidden="true"></i><strong>{{ number_format($rating, 1) }}</strong> ({{ $priest['reviews'] }} {{ Str::plural('review', $priest['reviews']) }})</a></li>
                        @endif
                    </ul>

                    <p class="pp-lead mb-4 mx-auto mx-md-0">{{ $lead }}</p>

                    <div class="d-flex flex-column flex-sm-row flex-sm-wrap align-items-stretch align-items-sm-center justify-content-center justify-content-md-start gap-2 gap-sm-3">
                        @if ($hasServices)
                            <a href="{{ $bookUrl }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 text-nowrap flex-shrink-0 position-relative overflow-hidden" rel="nofollow">
                                <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i> Book a Pooja
                            </a>
                        @else
                            <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden">Ask to book</a>
                        @endif
                        <a href="{{ $whatsappUrl }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4 text-nowrap flex-shrink-0" target="_blank" rel="noopener nofollow">
                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Share on WhatsApp
                        </a>
                    </div>

                    @if ($fromPrice || $nextLabel)
                        <div class="d-flex flex-wrap justify-content-center justify-content-md-start column-gap-4 row-gap-2 mt-4 small">
                            @if ($fromPrice)
                                <span class="pp-soft">Services from <strong class="pp-gold">{{ $money($fromPrice) }}</strong></span>
                            @endif
                            @if ($nextLabel)
                                <span class="pp-soft"><i class="bi bi-calendar-check me-1 pp-gold" aria-hidden="true"></i>Next open: <strong class="text-white">{{ $nextLabel }}</strong></span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ Stats (overlap the hero) ============================ --}}
    <div class="container position-relative pp-stats-wrap">
        <div class="pp-stats bg-white rounded-4 px-2 py-3 py-md-4">
            <div class="row row-cols-2 row-cols-md-4 g-0 justify-content-center">
                @foreach (array_filter($stats, fn ($stat) => $stat[1] !== '0') as [$icon, $value, $label])
                    <div class="col pp-stat text-center px-2 py-2">
                        <i class="bi {{ $icon }} pp-stat-icon d-block mb-1" aria-hidden="true"></i>
                        <strong class="pp-stat-value font-serif d-block">{{ $value }}</strong>
                        <span class="pp-stat-label small">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================ About ============================ --}}
    <section id="ppAbout" class="pd-section pp-site-section" aria-labelledby="ppAboutTitle">
        <div class="container">
            @include('frontend.priests._heading', ['id' => 'ppAboutTitle', 'label' => 'About me', 'title' => 'Meet ' . $priest['name']])

            <div class="pp-site-words mx-auto text-center mb-4 mb-lg-5">
                @forelse ($bioParagraphs as $paragraph)
                    <p class="{{ $loop->first && mb_strlen($paragraph) <= 320 ? 'pp-site-quote font-serif' : '' }}">{!! nl2br(e($paragraph)) !!}</p>
                @empty
                    <p class="pp-site-quote font-serif">Every ritual is performed with the proper vidhi, and with the sankalpam in your family's name and gotram.</p>
                @endforelse
                @if ($priest['experience_details'] !== '')
                    <p class="mb-0">{!! nl2br(e($priest['experience_details'])) !!}</p>
                @endif
            </div>

            <div class="row g-3 g-lg-4 justify-content-center">
                @if ($priest['specializations'])
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="pp-tile h-100 rounded-4 p-4 text-center">
                            <span class="pp-tile-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true"><i class="bi bi-fire"></i></span>
                            <h3 class="h5 font-serif fw-bold pd-ink mb-3">Specializes in</h3>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                @foreach ($priest['specializations'] as $specialization)
                                    <span class="pd-chip rounded-pill">{{ $specialization }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                @if ($priest['languages'])
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="pp-tile h-100 rounded-4 p-4 text-center">
                            <span class="pp-tile-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true"><i class="bi bi-translate"></i></span>
                            <h3 class="h5 font-serif fw-bold pd-ink mb-3">Languages</h3>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                @foreach ($priest['languages'] as $language)
                                    <span class="pd-chip rounded-pill">{{ $language }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                @if ($weeklyHours)
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="pp-tile h-100 rounded-4 p-4 text-center">
                            <span class="pp-tile-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                            <h3 class="h5 font-serif fw-bold pd-ink mb-3">Hours</h3>
                            <dl class="mb-0 small">
                                @foreach (\App\Services\Priests\PriestProfilePage::groupHours($weeklyHours) as [$days, $hours])
                                    <dt class="pd-ink">{{ $days }}</dt>
                                    <dd class="pd-muted {{ $loop->last ? 'mb-0' : 'mb-2' }}">{!! implode('<br>', array_map('e', explode(', ', $hours))) !!}</dd>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                @endif
                @if ($priest['temple'])
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="pp-tile h-100 rounded-4 p-4 text-center">
                            <span class="pp-tile-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true"><i class="bi bi-bank"></i></span>
                            <h3 class="h5 font-serif fw-bold pd-ink mb-3">Serves at</h3>
                            <p class="mb-0">{{ $priest['temple'] }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ============================ Services ============================ --}}
    <section id="ppServices" class="pd-section pp-site-section pp-site-cream" aria-labelledby="ppServicesTitle">
        <div class="container">
            @include('frontend.priests._heading', ['id' => 'ppServicesTitle', 'label' => 'Poojas & rituals', 'title' => $hasServices ? 'Services and prices' : 'Poojas for your family'])
            @include('frontend.priests._services')
        </div>
    </section>

    {{-- ============================ How booking works ============================ --}}
    @if ($hasServices)
        <section class="pp-site-section pp-site-dark position-relative overflow-hidden" aria-labelledby="ppStepsTitle">
            <div class="pp-site-mandala pp-site-mandala-side position-absolute top-50 start-0 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
            <div class="container position-relative">
                @include('frontend.priests._heading', ['id' => 'ppStepsTitle', 'label' => 'Simple and secure', 'title' => 'How to book', 'light' => true])
                <ol class="list-unstyled row g-4 mb-0">
                    @foreach ([
                        ['bi-flower2', 'Choose your pooja', 'See what is included, how long it takes and the exact price.'],
                        ['bi-calendar2-heart', 'Pick a date and time', 'Only open times are shown, so there is no waiting for a reply.'],
                        ['bi-house-heart', 'Pooja at your home', 'Pay securely online and get an instant confirmation by email.'],
                    ] as [$icon, $step, $text])
                        <li class="col-12 col-md-4">
                            <div class="d-flex d-md-block align-items-center text-md-center gap-3">
                                <span class="pp-step-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 mb-md-3" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                                <div>
                                    <h3 class="h5 font-serif fw-bold text-white mb-1">{{ $loop->iteration }}. {{ $step }}</h3>
                                    <p class="pp-soft mb-0">{{ $text }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ============================ Open dates ============================ --}}
        <section id="availability" class="pd-section pp-site-section" aria-labelledby="ppAvailTitle">
            <div class="container">
                @include('frontend.priests._heading', ['id' => 'ppAvailTitle', 'label' => 'Plan your ritual', 'title' => 'Open dates in the next two weeks'])
                <div class="pp-site-dates mx-auto">
                    @include('frontend.priests._availability')
                </div>
            </div>
        </section>
    @endif

    {{-- ============================ Reviews ============================ --}}
    @if ($hasReviews)
        <section id="reviews" class="pd-section pp-site-section pp-site-cream" aria-labelledby="ppReviewsTitle">
            <div class="container">
                @include('frontend.priests._heading', ['id' => 'ppReviewsTitle', 'label' => 'Devotee experiences', 'title' => 'Reviews & ratings'])
                <div class="row g-4 align-items-start">
                    <div class="col-12 col-lg-4">
                        @include('frontend.priests._score')
                    </div>
                    <div class="col-12 col-lg-8 pp-site-reviews">
                        @include('frontend.priests._review-list')
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================ Closing call + footer ============================ --}}
    <footer class="pp-site-foot pp-site-dark position-relative overflow-hidden">
        <div class="pp-site-mandala pp-site-mandala-foot position-absolute start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
        <div class="container position-relative pp-site-section text-center">
            <img src="{{ asset('images/icons/diya-icon.webp') }}" class="pp-site-diya mb-3" alt="" loading="lazy" width="72" height="72">
            <h2 class="pp-site-title font-serif fw-bold text-white mb-2">Planning a pooja at home?</h2>
            <p class="pp-soft mb-4">Book {{ $priest['name'] }} online, with secure payment through PoojaGo.</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 gap-sm-3 mb-3">
                <a href="{{ $hasServices ? $bookUrl : route('support.contact') }}" class="btn pg-btn-gold rounded-pill px-4 position-relative overflow-hidden" rel="nofollow">{{ $hasServices ? 'Choose a date' : 'Ask to book' }}</a>
                <a href="{{ $whatsappUrl }}" class="btn pg-btn-ghost rounded-pill px-4" target="_blank" rel="noopener nofollow"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Share on WhatsApp</a>
            </div>
            <p class="small mb-0 text-break"><a href="{{ $personalUrl }}" class="pp-gold">{{ $shortAddress }}</a></p>
        </div>
        <div class="pp-site-foot-line position-relative">
            <div class="container py-3 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 small">
                <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none pp-soft">
                    Personal page on <img src="{{ asset('images/logo-white-small.webp') }}" alt="Pooja Go" class="pp-site-logo" width="102" height="34">
                </a>
                <nav class="d-flex flex-wrap justify-content-center column-gap-3 row-gap-2" aria-label="PoojaGo">
                    <a href="{{ route('priest.index') }}" class="pp-soft text-decoration-none">All priests</a>
                    <a href="{{ $profileUrl }}#reviews" class="pp-soft text-decoration-none">Write a review</a>
                    <a href="{{ route('support.contact') }}" class="pp-soft text-decoration-none">Contact</a>
                    <a href="{{ route('privacy') }}" class="pp-soft text-decoration-none">Privacy</a>
                    <a href="{{ route('terms') }}" class="pp-soft text-decoration-none">Terms</a>
                </nav>
            </div>
        </div>
    </footer>
</div>

<div class="pd-toast position-fixed start-50 translate-middle-x rounded-pill px-3 py-2 small" role="status" aria-live="polite" data-pd-toast></div>
@endsection

@push('scripts')
@include('frontend.priests._script')
@endpush
