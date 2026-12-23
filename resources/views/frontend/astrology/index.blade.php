@extends('layouts.app')


@section('title', $content->get('hero_title') . ' | Astrology | Pooja Go')

{{-- TEMP-HIDDEN: astrology-unfinished : the description ended "love, career, finance and health, and consult expert astrologers with Pooja Go." --}}
@section(
    'meta_description',
    'Read your daily horoscope based on Vedic astrology for all 12 rashis: love, career, finance and health, updated every day by Pooja Go.'
)

@section('content')

@php
    // Same edge as the header so logo, hero and sections line up.
    $edge = 'container';

    /*
    | Date strip: ?date=YYYY-MM-DD is the selected day, ?from=YYYY-MM-DD the first day shown.
    */
    $prevFrom = $from->copy()->subDays(7)->max($today);
    $nextFrom = $from->copy()->addDays(7);
    $canGoPrev = $from->gt($today);

    $dateLink = fn ($date, $start) => request()->fullUrlWithQuery([
        'date' => $date->toDateString(),
        'from' => $start->toDateString(),
    ]) . '#select-date';

    $tomorrow = $today->copy()->addDay();
    $isToday = $selected->isSameDay($today);
    $sectionTitle = $isToday
        ? $content->get('section_title')
        : 'Horoscope for ' . ($selected->isSameDay($tomorrow) ? 'Tomorrow' : $selected->format('d F'));

    $heroImage = asset(ltrim($content->get('hero_image') ?: 'images/astrology-hero.webp', '/'));
    $hasAny = $horoscopes->isNotEmpty();

    $stars = function (?float $rating) {
        if ($rating === null) return '';
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $icon = $rating >= $i ? 'bi-star-fill' : ($rating >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
            $html .= '<i class="bi ' . $icon . '"></i>';
        }
        return $html;
    };
@endphp


{{-- ============================================================
     HERO
============================================================ --}}

<section class="as-hero d-flex align-items-center position-relative overflow-hidden">
    <img src="{{ $heroImage }}" alt="" class="as-hero-img position-absolute top-0 start-0 w-100 h-100 object-fit-cover pe-none" fetchpriority="high" aria-hidden="true">
    <div class="as-hero-shade position-absolute top-0 start-0 w-100 h-100 pe-none" aria-hidden="true"></div>
    <div class="as-hero-wheel position-absolute rounded-circle pe-none d-none d-lg-block" aria-hidden="true"></div>

    <div class="{{ $edge }} w-100 position-relative py-5">
        <div class="row align-items-center py-lg-4">
            <div class="col-12 col-lg-7 col-xl-6">

                <span class="pg-eyebrow d-inline-flex align-items-center gap-2 small fw-semibold text-uppercase pg-fade-up">
                    <span class="pg-eyebrow-line"></span>
                    {{ $content->get('hero_eyebrow') }}
                </span>

                <h1 class="as-hero-title font-serif fw-normal text-white mt-3 mb-3 pg-fade-up pg-d-1">
                    {{ $content->get('hero_title') }}
                </h1>

                <p class="pg-hero-lead mb-4 pg-fade-up pg-d-2">
                    {{ $content->get('hero_subtitle') }}
                </p>

                <div class="d-flex flex-wrap gap-2 gap-sm-3 mb-4 pg-fade-up pg-d-3">
                    <a href="#todays-horoscope" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden">
                        {{ $content->get('hero_button_text') }} <i class="bi bi-arrow-down-short ms-1"></i>
                    </a>
                    {{-- TEMP-HIDDEN: astrology-unfinished
                    <a href="{{ route('astrology.booking') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4">
                        Talk to an Astrologer
                    </a>
                    --}}
                </div>

                <ul class="list-unstyled d-flex flex-wrap gap-3 gap-sm-4 mb-0 pg-fade-up pg-d-4">
                    @foreach ([['bi-moon-stars-fill', '12 Rashis'], ['bi-calendar2-heart-fill', 'Updated daily'], ['bi-flower1', 'Vedic insights']] as [$icon, $label])
                        <li class="d-flex align-items-center gap-2">
                            <span class="pg-trust-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="bi {{ $icon }}"></i>
                            </span>
                            <small class="pg-trust-label fw-medium">{{ $label }}</small>
                        </li>
                    @endforeach
                </ul>

            </div>
        </div>
    </div>
</section>


{{-- ============================================================
     SELECT DATE
============================================================ --}}

<section class="as-date-wrap position-relative z-2">
    <div class="{{ $edge }}">
        <div id="select-date" class="as-date-card rounded-4 p-3 p-md-4">

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <span class="pg-kicker mb-1">Choose your day</span>
                    <h2 class="font-serif fs-3 fw-normal pg-title mb-0">Select Date</h2>
                </div>

                <div class="dropdown">
                    <button type="button" class="btn as-pick-btn fw-semibold rounded-pill d-inline-flex align-items-center gap-2 px-3" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-calendar3"></i>
                        <span>Pick a Date</span>
                    </button>

                    <form method="GET" action="{{ request()->url() }}#select-date" class="dropdown-menu dropdown-menu-end as-pick-menu p-3">
                        <label for="pickDate" class="form-label small fw-semibold mb-1">Choose a date</label>
                        <input type="date" id="pickDate" name="date" value="{{ $selected->toDateString() }}" min="{{ $today->toDateString() }}" class="form-control form-control-sm mb-2" required>
                        <button type="submit" class="btn pg-btn-maroon btn-sm rounded-pill w-100">View Horoscope</button>
                    </form>
                </div>
            </div>

            {{-- 7-day strip --}}
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <a href="{{ $canGoPrev ? $dateLink($prevFrom, $prevFrom) : '#select-date' }}"
                   class="as-nav-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $canGoPrev ? '' : 'disabled' }}"
                   aria-label="Previous days" @if (! $canGoPrev) aria-disabled="true" tabindex="-1" @endif>
                    <i class="bi bi-chevron-left"></i>
                </a>

                <div class="as-days d-flex gap-2 gap-md-3 flex-grow-1 overflow-x-auto py-2">
                    @foreach ($days as $day)
                        @php
                            $isSel = $day->isSameDay($selected);
                            $label = $day->isSameDay($today) ? 'Today' : ($day->isSameDay($tomorrow) ? 'Tomorrow' : $day->format('D'));
                            $hasData = in_array($day->toDateString(), $publishedDays, true);
                        @endphp
                        <a href="{{ $dateLink($day, $from) }}"
                           class="as-day position-relative flex-fill text-center rounded-4 px-3 py-3 text-decoration-none {{ $isSel ? 'is-active' : '' }}"
                           @if ($isSel) aria-current="date" @endif>
                            <span class="d-block small as-day-label fw-medium">{{ $label }}</span>
                            <span class="d-block font-serif as-day-num my-1">{{ $day->format('d') }}</span>
                            <span class="d-block small as-day-month text-uppercase">{{ $day->format('M') }}</span>
                            <span class="as-day-dot position-absolute rounded-circle {{ $hasData ? '' : 'invisible' }}" title="{{ $hasData ? 'Horoscope available' : '' }}"></span>
                        </a>
                    @endforeach
                </div>

                <a href="{{ $dateLink($nextFrom, $nextFrom) }}" class="as-nav-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-label="Next days">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>


{{-- ============================================================
     HOROSCOPE CARDS
============================================================ --}}

<section class="py-5 as-section">
    <div class="{{ $edge }}">
        <div id="todays-horoscope" class="as-anchor position-relative"></div>

        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 pg-reveal">
            <div>
                <span class="pg-kicker">Vedic Rashiphal</span>
                <h2 class="font-serif fw-normal pg-title mb-2">{{ $sectionTitle }}</h2>
                <div class="pg-rule"></div>
            </div>
            <div class="as-date-chip fw-medium rounded-pill px-3 py-2 align-self-start align-self-md-end">
                <i class="bi bi-calendar-event me-2"></i>{{ $selected->format('l, d F Y') }}
            </div>
        </div>

        @if ($signs->isEmpty() || ! $hasAny)
            {{-- Empty state --}}
            <div class="as-empty text-center rounded-4 px-3 py-5 pg-reveal">
                <div class="as-empty-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="bi bi-moon-stars"></i>
                </div>
                <h3 class="font-serif fw-normal pg-title fs-3 mb-2">Coming soon for {{ $selected->format('d F') }}</h3>
                <p class="as-muted as-narrow mx-auto mb-4">{{ $content->get('empty_message') }}</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @unless ($isToday)
                        <a href="{{ route('astrology.index') }}#select-date" class="btn pg-btn-maroon rounded-pill px-4">See today's horoscope <i class="bi bi-arrow-right ms-1"></i></a>
                    @endunless
                    {{-- TEMP-HIDDEN: astrology-unfinished
                    <a href="{{ route('astrology.booking') }}" class="btn pg-btn-outline rounded-pill px-4">Consult an Astrologer</a>
                    --}}
                </div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-4 g-3 g-lg-4">
                @foreach ($signs as $sign)
                    @php $h = $horoscopes[$sign->id] ?? null; @endphp
                    <div class="col pg-reveal as-stagger-{{ $loop->index % 4 }}">
                        <article class="as-sign-card h-100 rounded-4 p-3 p-xl-4 position-relative {{ $h ? '' : 'is-pending' }}">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="as-medal rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">{{ $sign->glyph() }}</span>
                                <div class="lh-sm min-w-0">
                                    <h3 class="font-serif fs-5 fw-semibold as-sign-name mb-1">{{ $sign->name }}</h3>
                                    <small class="as-muted">{{ $sign->english_name }}@if ($sign->date_range) · {{ $sign->date_range }}@endif</small>
                                </div>
                            </div>

                            @if ($h)
                                @if ($h->rating !== null)
                                    <div class="as-stars small mb-2" role="img" aria-label="Rated {{ $h->rating }} out of 5">{!! $stars($h->rating) !!}</div>
                                @endif
                                <p class="as-summary mb-3">{{ $h->summary }}</p>
                                <a href="{{ route('astrology.horoscope', ['sign' => $sign->slug, 'date' => $selected->toDateString()]) }}" class="as-read stretched-link text-decoration-none fw-semibold small">
                                    Read full horoscope <i class="bi bi-arrow-right ms-1 d-inline-block"></i>
                                </a>
                            @else
                                <p class="as-muted small fst-italic mb-0">This sign's reading will be published soon.</p>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
            <p class="as-muted small text-center mb-0 mt-4">
                <i class="bi bi-info-circle me-1"></i>Horoscopes are traditional Vedic guidance for reflection, not a prediction or professional advice.
            </p>
        @endif
    </div>
</section>


{{-- ============================================================
     LIFE AREAS
============================================================ --}}

<section class="pb-5">
    <div class="{{ $edge }}">
        {{-- Family is left out: the daily readings cover these four areas. --}}
        <div class="row row-cols-2 row-cols-md-4 g-3 pg-reveal">
            @foreach (\Illuminate\Support\Arr::except(\App\Models\DailyHoroscope::AREAS, ['family']) as $area => [$label, $icon])
                <div class="col">
                    <div class="as-area text-center rounded-4 p-3 h-100">
                        <span class="as-area-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-2"><i class="bi {{ $icon }}"></i></span>
                        <div class="fw-semibold as-sign-name small">{{ $label }}</div>
                        <small class="as-muted d-none d-sm-block">Inside every reading</small>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     EXPERT ASTROLOGERS CTA
============================================================ --}}

{{-- TEMP-HIDDEN: astrology-unfinished : remove this wrapper to restore the section.
<section class="pb-5">
    <div class="{{ $edge }}">
        <div class="as-cta rounded-4 overflow-hidden position-relative pg-reveal">
            <div class="row g-0 align-items-stretch">
                <div class="col-12 col-lg-7 p-4 p-md-5 position-relative z-1">
                    <span class="pg-kicker pg-kicker-light">{{ $content->get('cta_eyebrow') }}</span>
                    <h2 class="font-serif fw-normal text-white mb-3 as-cta-title">{{ $content->get('cta_title') }}</h2>
                    <p class="pg-hero-lead mb-4">{{ $content->get('cta_text') }}</p>
                    <div class="d-flex flex-wrap gap-2 gap-sm-3 mb-4">
                        <a href="{{ route('astrology.booking') }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden">
                            {{ $content->get('cta_button_text') }} <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <ul class="list-unstyled d-flex flex-wrap gap-3 mb-0">
                        @foreach ([['bi-camera-video', 'Video'], ['bi-telephone', 'Audio'], ['bi-chat-dots', 'Chat']] as [$icon, $label])
                            <li class="as-cta-pill rounded-pill px-3 py-1 small"><i class="bi {{ $icon }} me-1"></i>{{ $label }} consultation</li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-lg-5 d-none d-lg-block as-cta-photo" role="img" aria-label="Astrologer reading a birth chart"></div>
            </div>
        </div>
    </div>
</section>
--}}

@endsection

@push('scripts')
<script>
    // Gentle reveal on scroll. Content stays visible without JS or with reduced motion.
    (function () {
        // Keep the chosen day in view inside the scrolling strip on phones.
        var active = document.querySelector(".as-day.is-active");
        if (active) {
            var strip = active.parentElement;
            strip.scrollLeft = active.offsetLeft - strip.offsetLeft - (strip.clientWidth - active.clientWidth) / 2;
        }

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
