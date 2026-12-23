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

    {{-- ============================ Hero ============================ --}}
    <section class="pp-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
        <div class="container position-relative pt-4 pt-lg-5 pb-5">
            <div class="row g-4 g-lg-5 align-items-center flex-md-row-reverse">
                <div class="col-12 col-md-5">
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
                        <span class="pp-seal position-absolute start-50 translate-middle-x d-inline-flex align-items-center gap-2 rounded-pill fw-semibold text-nowrap">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified by PoojaGo
                        </span>
                    </div>
                </div>

                <div class="col-12 col-md-7 text-center text-md-start">
                    <span class="pp-gold font-serif fst-italic d-block mb-2">Namaste, welcome</span>
                    <h1 class="pp-name font-serif fw-bold mb-2">{{ $priest['name'] }}</h1>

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

    <div class="container py-5">

        {{-- About --}}
        <section id="ppAbout" class="pd-section mb-5" aria-labelledby="ppAboutTitle">
            <div class="row g-4 g-lg-5">
                <div class="col-12 col-lg-7">
                    <span class="pg-kicker">About me</span>
                    <h2 id="ppAboutTitle" class="pd-h2 font-serif fw-bold mb-2">Meet {{ $priest['name'] }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>
                    <div class="pd-prose">
                        @forelse ($bioParagraphs as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @empty
                            <p>{{ $priest['name'] }} is a verified Vedic priest on Pooja Go{{ $priest['experience'] ? ' with ' . $priest['experience'] . ' of practice' : '' }}. Every ritual is performed with the proper vidhi and the sankalpam in your family's name and gotram.</p>
                        @endforelse
                        @if ($priest['experience_details'] !== '')
                            <p>{!! nl2br(e($priest['experience_details'])) !!}</p>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="pd-card-box rounded-4 p-3 p-sm-4 vstack gap-4">
                        @if ($priest['specializations'])
                            <div>
                                <h3 class="h6 fw-bold pd-ink mb-2"><i class="bi bi-fire pd-gold me-2" aria-hidden="true"></i>Specializes in</h3>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($priest['specializations'] as $specialization)
                                        <span class="pd-chip rounded-pill">{{ $specialization }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($priest['languages'])
                            <div>
                                <h3 class="h6 fw-bold pd-ink mb-2"><i class="bi bi-translate pd-gold me-2" aria-hidden="true"></i>Languages</h3>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($priest['languages'] as $language)
                                        <span class="pd-chip rounded-pill">{{ $language }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($priest['temple'])
                            <div>
                                <h3 class="h6 fw-bold pd-ink mb-1"><i class="bi bi-bank pd-gold me-2" aria-hidden="true"></i>Serves at</h3>
                                <p class="mb-0">{{ $priest['temple'] }}</p>
                            </div>
                        @endif
                        @if ($weeklyHours)
                            <div>
                                <h3 class="h6 fw-bold pd-ink mb-2"><i class="bi bi-clock-history pd-gold me-2" aria-hidden="true"></i>Weekly hours <span class="pd-muted fw-normal small">(IST)</span></h3>
                                <ul class="list-unstyled small mb-0 vstack gap-2">
                                    @foreach ($weeklyHours as [$day, $hours])
                                        <li class="d-flex justify-content-between gap-3">
                                            <span class="fw-semibold pd-ink">{{ $day }}</span>
                                            <span class="pd-muted text-end">{{ $hours }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (! $priest['specializations'] && ! $priest['languages'] && ! $priest['temple'] && ! $weeklyHours)
                            <p class="mb-0"><i class="bi bi-patch-check pd-gold me-2" aria-hidden="true"></i>Verified by PoojaGo{{ $priest['member_since'] ? ', member since ' . $priest['member_since'] : '' }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Services --}}
        <section id="ppServices" class="pd-section mb-5" aria-labelledby="ppServicesTitle">
            <span class="pg-kicker">Poojas &amp; rituals</span>
            <h2 id="ppServicesTitle" class="pd-h2 font-serif fw-bold mb-2">Services and prices</h2>
            <div class="pg-rule mb-4" aria-hidden="true"></div>
            @include('frontend.priests._services')
        </section>

        {{-- Open dates --}}
        @if ($hasServices)
            <section id="availability" class="pd-section {{ $hasReviews ? 'mb-5' : '' }}" aria-labelledby="ppAvailTitle">
                <span class="pg-kicker">Plan your ritual</span>
                <h2 id="ppAvailTitle" class="pd-h2 font-serif fw-bold mb-2">Open dates in the next two weeks</h2>
                <div class="pg-rule mb-4" aria-hidden="true"></div>
                @include('frontend.priests._availability')
            </section>
        @endif

        {{-- Reviews --}}
        @if ($hasReviews)
            <section id="reviews" class="pd-section" aria-labelledby="ppReviewsTitle">
                <span class="pg-kicker">Devotee experiences</span>
                <h2 id="ppReviewsTitle" class="pd-h2 font-serif fw-bold mb-2">Reviews &amp; ratings</h2>
                <div class="pg-rule mb-4" aria-hidden="true"></div>
                <div class="row g-4 align-items-start">
                    <div class="col-12 col-lg-4">
                        @include('frontend.priests._score')
                    </div>
                    <div class="col-12 col-lg-8">
                        @include('frontend.priests._review-list')
                    </div>
                </div>
            </section>
        @endif
    </div>

    {{-- ============================ Closing call + footer ============================ --}}
    <footer class="pp-site-foot">
        <div class="container py-5 text-center">
            <h2 class="font-serif fw-bold text-white mb-2">Planning a pooja at home?</h2>
            <p class="pp-soft mb-4">Book {{ $priest['name'] }} online, with secure payment through PoojaGo.</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 gap-sm-3 mb-3">
                <a href="{{ $hasServices ? $bookUrl : route('support.contact') }}" class="btn pg-btn-gold rounded-pill px-4 position-relative overflow-hidden" rel="nofollow">{{ $hasServices ? 'Choose a date' : 'Ask to book' }}</a>
                <a href="{{ $whatsappUrl }}" class="btn pg-btn-ghost rounded-pill px-4" target="_blank" rel="noopener nofollow"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Share on WhatsApp</a>
            </div>
            <p class="small mb-0 text-break"><a href="{{ $personalUrl }}" class="pp-gold">{{ $shortAddress }}</a></p>
        </div>
        <div class="pp-site-foot-line">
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
