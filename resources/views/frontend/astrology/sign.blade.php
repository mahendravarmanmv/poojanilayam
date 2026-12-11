@extends('layouts.app')

@section('header_container', 'container-fluid px-3 px-md-4 px-lg-5')

@section('title', $sign->english_name . ' (' . $sign->name . ') Horoscope ' . $selected->format('d M Y') . ' | Pooja Go')

@section(
    'meta_description',
    $horoscope?->summary
        ? $sign->english_name . ' horoscope for ' . $selected->format('d F Y') . ': ' . $horoscope->summary
        : 'Daily ' . $sign->english_name . ' (' . $sign->name . ') horoscope based on Vedic astrology: love, career, finance, health and family.'
)

@section('content')

@php
    $edge = 'container-fluid px-3 px-md-4 px-lg-5';
    $signLink = fn ($slug, $date) => route('astrology.horoscope', ['sign' => $slug, 'date' => $date->toDateString()]);
    $prevDay = $selected->copy()->subDay();
    $nextDay = $selected->copy()->addDay();
    $canGoPrev = $prevDay->gte(today());
    $dayLabel = $selected->isToday() ? 'Today' : ($selected->isTomorrow() ? 'Tomorrow' : $selected->format('l'));
    $filledAreas = $horoscope ? collect($areas)->filter(fn ($meta, $field) => filled($horoscope->{$field})) : collect();
    $lucky = $horoscope ? array_filter([
        ['bi-123', 'Lucky number', $horoscope->lucky_number],
        ['bi-palette', 'Lucky colour', $horoscope->lucky_color],
        ['bi-clock', 'Lucky time', $horoscope->lucky_time],
    ], fn ($item) => filled($item[2])) : [];
@endphp


{{-- ============================================================
     SIGN HEADER
============================================================ --}}

<section class="as-sign-hero position-relative overflow-hidden">
    <div class="as-hero-wheel position-absolute rounded-circle pe-none" aria-hidden="true"></div>
    <div class="{{ $edge }} position-relative py-4 py-lg-5">
        <nav aria-label="breadcrumb" class="mb-3 pg-fade-up">
            <ol class="breadcrumb as-crumbs small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('astrology.index', ['date' => $selected->toDateString()]) }}#todays-horoscope" class="text-decoration-none">Daily Horoscope</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $sign->english_name }}</li>
            </ol>
        </nav>

        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
            <span class="as-medal as-medal-xl rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 pg-fade-up" aria-hidden="true">{{ $sign->glyph() }}</span>
            <div class="flex-grow-1 pg-fade-up pg-d-1">
                <span class="pg-eyebrow d-inline-flex align-items-center gap-2 small fw-semibold text-uppercase">
                    <span class="pg-eyebrow-line"></span>{{ $dayLabel }} · {{ $selected->format('d F Y') }}
                </span>
                <h1 class="as-hero-title font-serif fw-normal text-white mt-2 mb-2">
                    {{ $sign->name }} <span class="pg-gold-text">{{ $sign->english_name }}</span>
                </h1>
                <div class="d-flex flex-wrap gap-2">
                    @foreach (array_filter([$sign->date_range, $sign->element ? $sign->element . ' sign' : null, $sign->ruling_planet ? 'Ruled by ' . $sign->ruling_planet : null]) as $fact)
                        <span class="as-cta-pill rounded-pill px-3 py-1 small">{{ $fact }}</span>
                    @endforeach
                </div>
            </div>
            @if ($horoscope?->rating !== null && $horoscope)
                <div class="as-rating-box text-center rounded-4 px-4 py-3 pg-fade-up pg-d-2">
                    <div class="font-serif as-rating-num">{{ rtrim(rtrim(number_format($horoscope->rating, 1), '0'), '.') }}<small>/5</small></div>
                    <div class="as-stars">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $horoscope->rating >= $i ? 'bi-star-fill' : ($horoscope->rating >= $i - 0.5 ? 'bi-star-half' : 'bi-star') }}"></i>
                        @endfor
                    </div>
                    <small class="pg-trust-label">Day rating</small>
                </div>
            @endif
        </div>
    </div>
</section>


{{-- ============================================================
     SIGN SWITCHER + DAY NAV
============================================================ --}}

<section class="as-date-wrap position-relative z-2">
    <div class="{{ $edge }}">
        <div class="as-date-card rounded-4 p-2 p-md-3">
            <div class="d-flex flex-column flex-xl-row align-items-xl-center gap-3">
                <div class="as-switcher d-flex gap-1 overflow-x-auto flex-grow-1 py-1" aria-label="Choose a sign">
                    @foreach ($signs as $item)
                        <a href="{{ $signLink($item->slug, $selected) }}"
                           class="as-switch text-center rounded-3 px-2 py-1 text-decoration-none flex-fill {{ $item->is($sign) ? 'is-active' : '' }}"
                           title="{{ $item->english_name }} ({{ $item->name }})"
                           @if ($item->is($sign)) aria-current="page" @endif>
                            <span class="d-block fs-5 lh-1">{{ $item->glyph() }}</span>
                            <span class="d-block as-switch-name fw-medium">{{ $item->english_name }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="d-flex align-items-center justify-content-center gap-2 flex-shrink-0">
                    <a href="{{ $canGoPrev ? $signLink($sign->slug, $prevDay) : '#' }}" class="as-nav-btn rounded-circle d-inline-flex align-items-center justify-content-center {{ $canGoPrev ? '' : 'disabled' }}" aria-label="Previous day" @if (! $canGoPrev) aria-disabled="true" tabindex="-1" @endif>
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <span class="as-date-chip fw-medium rounded-pill px-3 py-2 text-nowrap"><i class="bi bi-calendar-event me-2"></i>{{ $selected->format('D, d M Y') }}</span>
                    <a href="{{ $signLink($sign->slug, $nextDay) }}" class="as-nav-btn rounded-circle d-inline-flex align-items-center justify-content-center" aria-label="Next day">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- ============================================================
     READING
============================================================ --}}

<section class="py-5 as-section">
    <div class="{{ $edge }}">
        @if (! $horoscope)
            <div class="as-empty text-center rounded-4 px-3 py-5">
                <div class="as-empty-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                    <span class="font-serif">{{ $sign->glyph() }}</span>
                </div>
                <h2 class="font-serif fw-normal pg-title fs-3 mb-2">{{ $sign->english_name }} reading coming soon</h2>
                <p class="as-muted as-narrow mx-auto mb-4">{{ $content->get('empty_message') }}</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @unless ($selected->isToday())
                        <a href="{{ $signLink($sign->slug, today()) }}" class="btn pg-btn-maroon rounded-pill px-4">See today's {{ $sign->english_name }} reading <i class="bi bi-arrow-right ms-1"></i></a>
                    @endunless
                    <a href="{{ route('astrology.index') }}#todays-horoscope" class="btn pg-btn-outline rounded-pill px-4">All signs</a>
                </div>
            </div>
        @else
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <article class="as-reading bg-white rounded-4 p-4 p-md-5 h-100">
                        <span class="pg-kicker">{{ $dayLabel }}'s reading</span>
                        <h2 class="font-serif fw-normal pg-title mb-2">{{ $horoscope->summary }}</h2>
                        <div class="pg-rule mb-4"></div>
                        @if ($horoscope->overview)
                            <p class="as-lead mb-0">{!! nl2br(e($horoscope->overview)) !!}</p>
                        @endif

                        @if ($filledAreas->isNotEmpty())
                            <div class="row row-cols-1 row-cols-md-2 g-3 mt-2">
                                @foreach ($filledAreas as $field => [$label, $icon])
                                    <div class="col">
                                        <div class="as-area-card rounded-4 p-3 h-100">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="as-area-icon as-area-icon-sm rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi {{ $icon }}"></i></span>
                                                <h3 class="h6 fw-semibold as-sign-name mb-0">{{ $label }}</h3>
                                            </div>
                                            <p class="small as-muted mb-0">{!! nl2br(e($horoscope->{$field})) !!}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>
                </div>

                <aside class="col-12 col-lg-4 d-flex flex-column gap-4">
                    @if (count($lucky))
                        <div class="as-lucky rounded-4 p-4">
                            <span class="pg-kicker pg-kicker-light">Auspicious today</span>
                            <ul class="list-unstyled mb-0 mt-2">
                                @foreach ($lucky as [$icon, $label, $value])
                                    <li class="d-flex align-items-center gap-3 py-2 {{ $loop->last ? '' : 'as-lucky-line' }}">
                                        <span class="pg-trust-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $icon }}"></i></span>
                                        <span>
                                            <small class="d-block pg-trust-label">{{ $label }}</small>
                                            <span class="text-white fw-semibold">{{ $value }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="as-reading bg-white rounded-4 p-4">
                        <span class="pg-kicker">About {{ $sign->name }}</span>
                        <p class="small as-muted mb-0 mt-1">
                            {{ $sign->description ?: $sign->english_name . ' (' . $sign->name . ' rashi) is a ' . strtolower($sign->element ?: 'zodiac') . ' sign' . ($sign->ruling_planet ? ' ruled by ' . $sign->ruling_planet : '') . '.' }}
                        </p>
                    </div>

                    <div class="as-cta rounded-4 p-4 position-relative overflow-hidden">
                        <span class="pg-kicker pg-kicker-light">Need personal guidance?</span>
                        <p class="pg-hero-lead small mb-3 mt-1">Speak with an expert astrologer about your own birth chart.</p>
                        <a href="{{ route('astrology.booking') }}" class="btn pg-btn-gold rounded-pill px-4 position-relative overflow-hidden">{{ $content->get('cta_button_text') }} <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</section>

@endsection
