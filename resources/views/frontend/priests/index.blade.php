@extends('layouts.app')

@section('title', 'Priests | Pooja Go')

@section(
    'meta_description',
    'Find trusted priests for poojas, rituals and devotional services through Pooja Go.'
)

@php
    $edge = 'container';
    $total = $priests instanceof \Illuminate\Pagination\LengthAwarePaginator ? $priests->total() : count($priests);
    $hasFilters = filled(request('search')) || ($locationFilter && filled(request('location'))) || filled(request('specialization')) || filled(request('language'));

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

@section('content')

{{-- ============================================================
     PAGE HEADER + FILTERS
============================================================ --}}
<section class="pr-top">
    <div class="{{ $edge }}">

        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-3 mb-md-4">
            <div>
                <span class="pg-kicker">{{ $content->get('list_eyebrow') }}</span>
                <h1 class="pr-page-title font-serif mb-0">{{ $content->get('list_title') }}</h1>
                <div class="pg-rule mt-3"></div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="pr-count rounded-pill">
                    Showing <strong>{{ $total }}</strong> {{ \Illuminate\Support\Str::plural('priest', $total) }}
                </span>
                @auth
                    @if ($showSaved)
                        <a href="{{ route('priest.index') }}" class="pr-saved-link is-active rounded-pill d-inline-flex align-items-center fw-semibold">
                            <i class="bi bi-heart-fill"></i> Saved <span data-pr-saved-count>{{ count($savedIds) }}</span>
                            <i class="bi bi-x-lg ms-1 small"></i>
                        </a>
                    @else
                        <a href="{{ route('priest.index', ['saved' => 1]) }}" class="pr-saved-link rounded-pill d-inline-flex align-items-center fw-semibold">
                            <i class="bi bi-heart"></i> Saved <span data-pr-saved-count>{{ count($savedIds) }}</span>
                        </a>
                    @endif
                @endauth
                @if ($hasFilters)
                    <a href="{{ route('priest.index') }}" class="pr-reset small fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="pr-flash fw-medium rounded-pill d-inline-flex align-items-center gap-2 mb-3" role="status">
                <i class="bi bi-heart-fill"></i> {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('priest.index') }}" method="GET" class="pr-filter rounded-4 p-3 p-md-4" role="search" aria-label="Find a priest">
            @if ($showSaved)<input type="hidden" name="saved" value="1">@endif
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="pr-label d-flex align-items-center fw-semibold text-uppercase"><i class="bi bi-search"></i> Name or ritual</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}"
                           class="form-control pr-control rounded-pill bg-white" placeholder="Search priest or pooja" autocomplete="off">
                </div>

                {{-- Location filter: hidden for now, switch on with PriestController::LOCATION_FILTER_ENABLED. --}}
                @if ($locationFilter)
                <div class="col-6 col-md-4 col-lg">
                    <label for="location" class="pr-label d-flex align-items-center fw-semibold text-uppercase"><i class="bi bi-geo-alt"></i> Location</label>
                    <select id="location" name="location" class="form-select pr-control rounded-pill bg-white">
                        <option value="">All locations</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(request('location') === $location)>{{ $location }}</option>
                        @endforeach
                    </select>
                </div>

                @endif

                <div class="col-6 col-md-4 col-lg">
                    <label for="specialization" class="pr-label d-flex align-items-center fw-semibold text-uppercase"><i class="bi bi-flower1"></i> Specialization</label>
                    <select id="specialization" name="specialization" class="form-select pr-control rounded-pill bg-white">
                        <option value="">All specializations</option>
                        @foreach ($specializations as $specialization)
                            <option value="{{ $specialization }}" @selected(request('specialization') === $specialization)>{{ $specialization }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg">
                    <label for="language" class="pr-label d-flex align-items-center fw-semibold text-uppercase"><i class="bi bi-translate"></i> Language</label>
                    <select id="language" name="language" class="form-select pr-control rounded-pill bg-white">
                        <option value="">All languages</option>
                        @foreach ($languages as $language)
                            <option value="{{ $language }}" @selected(request('language') === $language)>{{ $language }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4 col-lg-auto">
                    <button type="submit" class="btn pr-search-btn fw-semibold text-nowrap w-100 rounded-pill position-relative overflow-hidden">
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
        <div class="row g-3 g-lg-4" id="priests">
            @forelse($priests as $priest)
                @php
                    // Real published review average only; new priests show a "New" badge.
                    $hasReviews = (int) $priest['reviews'] > 0 && $priest['rating'] !== '—';
                    $ratingValue = $hasReviews ? (float) $priest['rating'] : 0.0;
                    $isSaved = in_array($priest['id'], $savedIds, true);
                    $profileUrl = route('priest.show', ['slug' => $priest['slug']]);
                    $hasLocation = filled($priest['location']) && $priest['location'] !== 'Location not specified';
                @endphp

                <div class="col-6 col-md-4 col-xl-3 pr-col" id="priest-{{ $priest['id'] }}">

                    <article class="pr-card position-relative bg-white h-100 rounded-4 overflow-hidden d-flex flex-column pg-reveal">

                        {{-- Photo --}}
                        <div class="pr-media position-relative overflow-hidden">
                            <div class="ratio ratio-4x3">
                                @if (!empty($priest['image']))
                                    <img src="{{ filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image']) }}"
                                         class="object-fit-cover w-100 h-100"
                                         alt="{{ $priest['name'] }}"
                                         loading="lazy">
                                @else
                                    <div class="pr-placeholder d-flex flex-column align-items-center justify-content-center" role="img" aria-label="{{ $priest['name'] }}">
                                        <span class="pr-monogram position-relative z-1 font-serif rounded-circle d-flex align-items-center justify-content-center">{{ $initials($priest['name']) }}</span>
                                        <span class="pr-placeholder-om position-absolute lh-1 d-none d-sm-block" aria-hidden="true">ॐ</span>
                                    </div>
                                @endif
                            </div>

                            <div class="pr-media-shade position-absolute top-0 start-0 end-0 bottom-0 pe-none" aria-hidden="true"></div>

                            @if($priest['verified'])
                                <span class="pr-chip pr-chip-gold z-2 d-inline-flex align-items-center rounded-pill fw-semibold position-absolute top-0 start-0 m-2">
                                    <i class="bi bi-patch-check-fill me-1 d-none d-sm-inline"></i> Verified
                                </span>
                            @endif

                            <div class="pr-tools z-2 position-absolute top-0 end-0 m-2 d-flex flex-column gap-1">
                                @auth
                                    <button type="button" class="pr-icon-btn pr-wish z-2 text-decoration-none rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                            data-pr-wish="{{ route('priest.wishlist.toggle', $priest['id']) }}"
                                            aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                            aria-label="{{ $isSaved ? 'Remove ' . $priest['name'] . ' from wishlist' : 'Save ' . $priest['name'] . ' to wishlist' }}"
                                            title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                                        <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                                    </button>
                                @else
                                    <a href="{{ route('priest.wishlist.save', $priest['id']) }}" class="pr-icon-btn pr-wish z-2 text-decoration-none rounded-circle d-inline-flex align-items-center justify-content-center"
                                       aria-label="Log in to save {{ $priest['name'] }} to your wishlist" title="Log in to save">
                                        <i class="bi bi-heart"></i>
                                    </a>
                                @endauth
                                <button type="button" class="pr-icon-btn pr-share z-2 rounded-circle d-inline-flex align-items-center justify-content-center"
                                        data-pr-share="{{ $profileUrl }}" data-pr-title="{{ $priest['name'] }}"
                                        aria-label="Share {{ $priest['name'] }}'s profile" title="Share profile">
                                    <i class="bi bi-share"></i>
                                </button>
                            </div>

                            <span class="pr-chip pr-status z-2 d-inline-flex align-items-center rounded-pill fw-semibold position-absolute bottom-0 start-0 m-2 {{ $priest['available'] ? 'is-on' : 'is-off' }}">
                                <span class="pr-dot rounded-circle"></span>
                                {{ $priest['available'] ? 'Available' : 'Currently Unavailable' }}
                            </span>
                        </div>

                        {{-- Details --}}
                        <div class="pr-body d-flex flex-column flex-grow-1">
                            <span class="pr-speciality fw-bold text-uppercase text-truncate mb-1">{{ $priest['title'] ?? 'Pujari' }}</span>

                            <h3 class="pr-name lh-sm font-serif mb-1">{{ $priest['name'] }}</h3>

                            {{-- Average of published reviews (moderated in admin > Reviews) --}}
                            <div class="pr-stars lh-1 d-flex align-items-center gap-1 mb-2"
                                 aria-label="{{ $hasReviews ? 'Rated ' . $priest['rating'] . ' out of 5 from ' . $priest['reviews'] . ' ' . \Illuminate\Support\Str::plural('review', $priest['reviews']) : 'No reviews yet' }}">
                                <span class="pr-star-row d-inline-flex {{ $hasReviews ? '' : 'is-empty' }}" aria-hidden="true">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $ratingValue >= $i ? 'bi-star-fill' : ($ratingValue >= $i - .5 ? 'bi-star-half' : 'bi-star') }}"></i>
                                    @endfor
                                </span>
                                @if ($hasReviews)
                                    <strong class="pr-rating-value">{{ $priest['rating'] }}</strong>
                                    <span class="pr-rating-count fw-normal d-none d-sm-inline">({{ $priest['reviews'] }})</span>
                                @else
                                    <span class="pr-new fw-bold rounded-pill">New</span>
                                @endif
                            </div>

                            <div class="pr-meta d-flex flex-wrap gap-1 mb-2">
                                @if (filled($priest['experience']))
                                    <span class="d-inline-flex align-items-center"><i class="bi bi-award"></i> {{ $priest['experience'] }}</span>
                                @endif
                                @if ($hasLocation)
                                    <span class="d-none d-sm-inline-flex align-items-center"><i class="bi bi-geo-alt"></i> {{ $priest['location'] }}</span>
                                @endif
                            </div>

                            @if(!empty($priest['specializations']))
                                <div class="pr-tags d-none d-sm-flex flex-wrap gap-1 mb-2">
                                    @foreach($priest['specializations'] as $specialization)
                                        <span class="pr-tag fw-semibold rounded-pill">{{ $specialization }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if(!empty($priest['languages']))
                                <p class="pr-langs d-none d-sm-block mb-3">
                                    <i class="bi bi-translate"></i>
                                    {{ implode(' · ', $priest['languages']) }}
                                </p>
                            @endif

                            <div class="mt-auto pr-actions d-flex flex-column flex-sm-row gap-2">
                                <a href="{{ $profileUrl }}" class="btn pg-btn-outline rounded-pill flex-fill d-inline-flex align-items-center justify-content-center">
                                    View Profile
                                </a>

                                @if($priest['available'])
                                    <a href="{{ route('priest.book', ['slug' => $priest['slug']]) }}" class="btn pg-btn-maroon rounded-pill flex-fill d-inline-flex align-items-center justify-content-center">
                                        Book Priest <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @else
                                    <button type="button" class="btn pr-btn-off rounded-pill flex-fill d-inline-flex align-items-center justify-content-center" disabled>
                                        Unavailable
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="pr-empty bg-white text-center rounded-4 p-5">
                        <span class="pr-empty-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-search"></i>
                        </span>
                        @if ($showSaved && ! $hasFilters)
                            <h3 class="h4 font-serif pg-card-title">No saved priests yet</h3>
                            <p class="text-secondary mb-4 mx-auto pr-empty-text">Tap the heart on any priest to save them here for later.</p>
                        @else
                            <h3 class="h4 font-serif pg-card-title">No priests found</h3>
                            <p class="text-secondary mb-4 mx-auto pr-empty-text">{{ $content->get('empty_message') }}</p>
                        @endif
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
     INVITATION FOR PRIESTS (registration page: /join-as-priest)
============================================================ --}}
<section class="pb-5">
    <div class="{{ $edge }}">
        <div class="pj-invite position-relative overflow-hidden rounded-4 px-3 px-sm-4 px-lg-5 pt-4 pb-0 pb-md-0">
            <div class="row align-items-center g-3">
                <div class="col-md-8 pb-md-4">
                    <span class="pg-kicker">For priests</span>
                    <h2 class="font-serif h2 mb-2 pj-ink">Are you a priest? Join Pooja Go</h2>
                    <p class="pj-ink opacity-75 mb-3">Register free and let devotees find and book you for their poojas.</p>
                    <a href="{{ route('priest.join') }}" class="btn pg-btn-maroon rounded-pill px-4">
                        Register as a priest <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="col-md-4 text-center">
                    <img src="{{ asset('images/menu/priests-havan.webp') }}" width="300" height="261" class="pj-invite-art img-fluid" alt="" loading="lazy">
                </div>
            </div>
        </div>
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
                <div class="col-12 col-md-4 pg-reveal pg-stagger-{{ $i }}">
                    <div class="pr-step position-relative overflow-hidden bg-white h-100 rounded-4 p-4">
                        <span class="pr-step-num position-absolute lh-1 font-serif" aria-hidden="true">0{{ $i + 1 }}</span>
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

        // Wishlist heart: saved to the customer's account without leaving the page.
        var token = document.querySelector('meta[name="csrf-token"]');
        var counters = document.querySelectorAll('[data-pr-saved-count]');
        document.querySelectorAll('[data-pr-wish]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                btn.disabled = true;
                fetch(btn.getAttribute('data-pr-wish'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!res.ok) throw new Error('failed');
                    return res.json();
                }).then(function (data) {
                    var name = btn.getAttribute('aria-label').replace(/^(Remove|Save) /, '').replace(/ (from|to) wishlist$/, '');
                    btn.classList.toggle('is-active', data.saved);
                    btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    btn.setAttribute('aria-label', (data.saved ? 'Remove ' : 'Save ') + name + (data.saved ? ' from wishlist' : ' to wishlist'));
                    btn.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                    btn.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    counters.forEach(function (el) { el.textContent = data.count; });
                }).catch(function (e) {
                    if (e.message !== 'session') { btn.classList.add('is-error'); setTimeout(function () { btn.classList.remove('is-error'); }, 1200); }
                }).finally(function () { btn.disabled = false; });
            });
        });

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
