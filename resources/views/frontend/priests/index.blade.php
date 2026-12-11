@extends('layouts.app')

@section('title', 'Priests | Pooja Go')

@section(
    'meta_description',
    'Find trusted priests for poojas, rituals and devotional services through Pooja Go.'
)

@php
    $edge = 'container-fluid px-3 px-md-4 px-lg-5';
    $total = $priests instanceof \Illuminate\Pagination\LengthAwarePaginator ? $priests->total() : count($priests);
    $heroImage = asset(ltrim($content->get('hero_image'), '/'));
    $hasFilters = filled(request('search')) || filled(request('location')) || filled(request('specialization')) || filled(request('language'));

    // "Sri Narasimha Shastry" -> "NS": initials for priests without a photo.
    $initials = function (string $name): string {
        $words = array_values(array_filter(
            preg_split('/\s+/', trim($name)),
            fn ($w) => $w !== '' && ! in_array(mb_strtolower(rtrim($w, '.')), ['sri', 'shri', 'sree', 'pandit', 'pt', 'acharya'], true)
        ));
        $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2));

        return implode('', $letters) ?: mb_strtoupper(mb_substr($name, 0, 1));
    };
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ $heroImage }}" fetchpriority="high">
@endpush

@section('content')

{{-- ============================================================
     HERO
============================================================ --}}
<section class="pr-hero position-relative overflow-hidden" style="--pr-hero-img: url('{{ $heroImage }}')">
    <div class="pr-hero-ring d-none d-lg-block" aria-hidden="true"></div>

    <div class="{{ $edge }} position-relative">
        <div class="row">
            <div class="col-12 col-lg-7 col-xl-6">
                <span class="pg-eyebrow d-inline-flex align-items-center gap-2 small fw-semibold text-uppercase pg-fade-up">
                    <span class="pg-eyebrow-line"></span>
                    {{ $content->get('hero_eyebrow') }}
                </span>

                <h1 class="pr-hero-title font-serif fw-normal text-white mt-3 mb-3 pg-fade-up" style="--d: .1s">
                    {{ $content->get('hero_title') }}
                    @if ($content->get('hero_highlight') !== '')
                        <span class="pg-gold-text">{{ $content->get('hero_highlight') }}</span>
                    @endif
                </h1>

                <p class="pg-hero-lead mb-4 pg-fade-up" style="--d: .2s">
                    {{ $content->get('hero_subtitle') }}
                </p>

                <ul class="list-unstyled d-flex flex-wrap gap-3 gap-sm-4 mb-0 pg-fade-up" style="--d: .3s">
                    @foreach ([['bi-patch-check-fill', $content->get('trust_1')], ['bi-translate', $content->get('trust_2')], ['bi-shield-lock-fill', $content->get('trust_3')]] as [$icon, $label])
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
     FILTERS (float over the hero edge)
============================================================ --}}
<section class="pr-filter-wrap position-relative">
    <div class="{{ $edge }}">
        <form action="{{ route('priest.index') }}" method="GET" class="pr-filter rounded-4 p-3 p-md-4" role="search" aria-label="Find a priest">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="search" class="pr-label"><i class="bi bi-search"></i> Name or ritual</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}"
                           class="form-control pr-control" placeholder="Search priest or pooja" autocomplete="off">
                </div>

                <div class="col-6 col-lg">
                    <label for="location" class="pr-label"><i class="bi bi-geo-alt"></i> Location</label>
                    <select id="location" name="location" class="form-select pr-control">
                        <option value="">All locations</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(request('location') === $location)>{{ $location }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg">
                    <label for="specialization" class="pr-label"><i class="bi bi-flower1"></i> Specialization</label>
                    <select id="specialization" name="specialization" class="form-select pr-control">
                        <option value="">All specializations</option>
                        @foreach ($specializations as $specialization)
                            <option value="{{ $specialization }}" @selected(request('specialization') === $specialization)>{{ $specialization }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg">
                    <label for="language" class="pr-label"><i class="bi bi-translate"></i> Language</label>
                    <select id="language" name="language" class="form-select pr-control">
                        <option value="">All languages</option>
                        @foreach ($languages as $language)
                            <option value="{{ $language }}" @selected(request('language') === $language)>{{ $language }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-auto">
                    <button type="submit" class="btn pr-search-btn w-100 rounded-pill position-relative overflow-hidden">
                        <i class="bi bi-funnel me-1"></i> Find Priests
                    </button>
                </div>
            </div>
        </form>
    </div>
</section>


{{-- ============================================================
     PRIEST CARDS
============================================================ --}}
<section class="pr-section pt-4 pb-5">
    <div class="{{ $edge }}">

        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 mb-4">
            <div>
                <span class="pg-kicker">{{ $content->get('list_eyebrow') }}</span>
                <h2 class="pg-title font-serif mb-0">{{ $content->get('list_title') }}</h2>
                <div class="pg-rule mt-3"></div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="pr-count rounded-pill">
                    Showing <strong>{{ $total }}</strong> {{ \Illuminate\Support\Str::plural('priest', $total) }}
                </span>
                @if ($hasFilters)
                    <a href="{{ route('priest.index') }}" class="pr-reset small fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                @endif
            </div>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4" id="priests">
            @forelse($priests as $priest)
                @php
                    // Real published review average only; new priests show a "New" badge.
                    $hasReviews = (int) $priest['reviews'] > 0 && $priest['rating'] !== '—';
                    $profileUrl = route('priest.show', ['slug' => $priest['slug']]);
                    $hasLocation = filled($priest['location']) && $priest['location'] !== 'Location not specified';
                @endphp

                <div class="col">

                    <article class="pr-card h-100 rounded-4 overflow-hidden d-flex flex-column pg-reveal">

                        {{-- Photo --}}
                        <div class="pr-media position-relative">
                            <div class="ratio ratio-4x3">
                                @if (!empty($priest['image']))
                                    <img src="{{ filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image']) }}"
                                         class="object-fit-cover w-100 h-100"
                                         alt="{{ $priest['name'] }}"
                                         loading="lazy">
                                @else
                                    <div class="pr-placeholder d-flex flex-column align-items-center justify-content-center" role="img" aria-label="{{ $priest['name'] }}">
                                        <span class="pr-monogram font-serif rounded-circle d-flex align-items-center justify-content-center">{{ $initials($priest['name']) }}</span>
                                        <span class="pr-placeholder-om" aria-hidden="true">ॐ</span>
                                    </div>
                                @endif
                            </div>

                            <div class="pr-media-shade" aria-hidden="true"></div>

                            @if($priest['verified'])
                                <span class="pr-chip pr-chip-gold position-absolute top-0 start-0 m-3">
                                    <i class="bi bi-patch-check-fill me-1"></i> Verified
                                </span>
                            @endif

                            <button type="button" class="pr-share rounded-circle position-absolute top-0 end-0 m-3 d-inline-flex align-items-center justify-content-center"
                                    data-pr-share="{{ $profileUrl }}" data-pr-title="{{ $priest['name'] }}"
                                    aria-label="Share {{ $priest['name'] }}'s profile" title="Share profile">
                                <i class="bi bi-share"></i>
                            </button>

                            <span class="pr-chip pr-status position-absolute bottom-0 start-0 m-3 {{ $priest['available'] ? 'is-on' : 'is-off' }}">
                                <span class="pr-dot"></span>
                                {{ $priest['available'] ? 'Available' : 'Currently Unavailable' }}
                            </span>
                        </div>

                        {{-- Details --}}
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="pr-speciality text-truncate">{{ $priest['title'] ?? 'Pujari' }}</span>
                                @if ($hasReviews)
                                    <span class="pr-rating rounded-pill flex-shrink-0" title="{{ $priest['reviews'] }} {{ \Illuminate\Support\Str::plural('review', $priest['reviews']) }}">
                                        <i class="bi bi-star-fill"></i> {{ $priest['rating'] }}
                                        <span class="pr-rating-count">({{ $priest['reviews'] }})</span>
                                    </span>
                                @else
                                    <span class="pr-rating is-new rounded-pill flex-shrink-0"><i class="bi bi-stars"></i> New</span>
                                @endif
                            </div>

                            <h3 class="pr-name font-serif h4 mb-3">{{ $priest['name'] }}</h3>

                            <div class="pr-meta d-flex flex-wrap gap-2 mb-3">
                                <span><i class="bi bi-award"></i> {{ $priest['experience'] }}</span>
                                <span class="{{ $hasLocation ? '' : 'is-muted' }}"><i class="bi bi-geo-alt"></i> {{ $priest['location'] }}</span>
                            </div>

                            @if(!empty($priest['specializations']))
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach($priest['specializations'] as $specialization)
                                        <span class="pr-tag rounded-pill">{{ $specialization }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if(!empty($priest['languages']))
                                <p class="pr-langs small mb-4">
                                    <i class="bi bi-translate"></i>
                                    {{ implode(' · ', $priest['languages']) }}
                                </p>
                            @endif

                            <div class="mt-auto pt-3 pr-actions d-flex gap-2">
                                <a href="{{ $profileUrl }}" class="btn pg-btn-outline rounded-pill flex-fill">
                                    View Profile
                                </a>

                                @if($priest['available'])
                                    <a href="{{ route('priest.book', ['slug' => $priest['slug']]) }}" class="btn pg-btn-maroon rounded-pill flex-fill">
                                        Book Priest <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @else
                                    <button type="button" class="btn pr-btn-off rounded-pill flex-fill" disabled>
                                        Unavailable
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="pr-empty text-center rounded-4 p-5">
                        <span class="pr-empty-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-search"></i>
                        </span>
                        <h3 class="h4 font-serif pg-card-title">No priests found</h3>
                        <p class="text-secondary mb-4 mx-auto pr-empty-text">{{ $content->get('empty_message') }}</p>
                        <a href="{{ route('priest.index') }}" class="btn pg-btn-maroon rounded-pill px-4">Show all priests</a>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($priests instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="pr-pages d-flex justify-content-center mt-5">
                {{ $priests->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</section>


{{-- ============================================================
     HOW IT WORKS
============================================================ --}}
<section class="pr-how py-5">
    <div class="{{ $edge }} py-lg-3">
        <div class="mb-5 pg-reveal">
            <span class="pg-kicker">{{ $content->get('steps_eyebrow') }}</span>
            <h2 class="pg-title font-serif mb-0">{{ $content->get('steps_title') }}</h2>
            <div class="pg-rule mt-3"></div>
        </div>

        <div class="row g-4">
            @foreach ([
                ['bi-search-heart', $content->get('step_1_title'), $content->get('step_1_text')],
                ['bi-calendar2-check', $content->get('step_2_title'), $content->get('step_2_text')],
                ['bi-flower2', $content->get('step_3_title'), $content->get('step_3_text')],
            ] as $i => [$icon, $heading, $text])
                <div class="col-12 col-md-4 pg-reveal" style="transition-delay: {{ $i * .1 }}s">
                    <div class="pr-step h-100 rounded-4 p-4">
                        <span class="pr-step-num font-serif" aria-hidden="true">0{{ $i + 1 }}</span>
                        <span class="pr-step-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                        <h3 class="h5 font-serif pg-card-title mb-2">{{ $heading }}</h3>
                        <p class="text-secondary small mb-0">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     HELP CTA
============================================================ --}}
<section class="pb-5">
    <div class="{{ $edge }}">
        <div class="pg-cta position-relative overflow-hidden rounded-4 px-4 py-5 p-md-5 pg-reveal">
            <div class="position-relative d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <span class="pg-kicker pg-kicker-light">{{ $content->get('cta_eyebrow') }}</span>
                    <h2 class="font-serif text-white h2 mb-2">{{ $content->get('cta_title') }}</h2>
                    <p class="pg-hero-lead mb-0">{{ $content->get('cta_text') }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2 gap-sm-3 flex-shrink-0">
                    <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden">
                        {{ $content->get('cta_button_text') }} <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('pooja.index') }}" class="btn pg-btn-ghost btn-lg rounded-pill px-4">
                        Browse Poojas
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    (function () {
        // Filters apply as soon as a dropdown changes; the search box applies on Enter or the button.
        var form = document.querySelector('.pr-filter');
        if (form) {
            form.querySelectorAll('select').forEach(function (select) {
                select.addEventListener('change', function () {
                    if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
                });
            });
            form.addEventListener('submit', function () {
                // Keep the address tidy: drop empty filters.
                form.querySelectorAll('input[name], select[name]').forEach(function (field) {
                    if (!field.value) { field.disabled = true; }
                });
                form.classList.add('is-loading');
            });
            // Coming back with the browser's Back button: make the form usable again.
            window.addEventListener('pageshow', function () {
                form.classList.remove('is-loading');
                form.querySelectorAll('[disabled]').forEach(function (field) { field.disabled = false; });
            });
        }

        // Share a priest's profile: the phone's share sheet, else copy the link.
        document.querySelectorAll('[data-pr-share]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = btn.getAttribute('data-pr-share');
                var title = btn.getAttribute('data-pr-title');
                var done = function () {
                    btn.classList.add('is-done');
                    btn.querySelector('i').className = 'bi bi-check2';
                    setTimeout(function () { btn.classList.remove('is-done'); btn.querySelector('i').className = 'bi bi-share'; }, 1800);
                };
                if (navigator.share) {
                    navigator.share({ title: title + ' | Pooja Go', url: url }).catch(function () {});
                } else if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copy this link', url); });
                } else {
                    window.prompt('Copy this link', url);
                }
            });
        });
    })();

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
