@extends('layouts.app')

@section('title', 'Priests | Pooja Go')

@section(
    'meta_description',
    'Find trusted priests for poojas, rituals and devotional services through Pooja Go.'
)

@section('content')



{{-- ============================================================
     FILTER SECTION
============================================================ --}}
<section class="py-3 bg-light-subtle">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 mb-3">
            <div>                
                <h2 class="fw-bold text-pn-red mb-0">Find a Priest</h2>
            </div>

            <span class="small text-secondary">
                Showing
                <strong>
                    {{ $priests instanceof \Illuminate\Pagination\LengthAwarePaginator ? $priests->total() : count($priests) }}
                </strong>
                priests
            </span>
        </div>

        <div class="card border border-warning-subtle rounded-4 mb-3">
            <div class="card-body p-3 p-md-4">
                <form action="{{ route('priest.index') }}" method="GET">
                    <input type="hidden" name="search" value="{{ request('search') }}">

                    <div class="row g-3 align-items-end">
                        {{-- Location --}}
                        <div class="col-12 col-md-4">
                            <label for="location" class="form-label small fw-semibold text-pn-brown">Location</label>
                            <select id="location" name="location" class="form-select">
                                <option value="">All locations</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location }}" @selected(request('location') === $location)>
                                        {{ $location }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Specialization --}}
                        <div class="col-12 col-md-3">
                            <label for="specialization" class="form-label small fw-semibold text-pn-brown">Specialization</label>
                            <select id="specialization" name="specialization" class="form-select">
                                <option value="">All specializations</option>
                                @foreach ($specializations as $specialization)
                                    <option value="{{ $specialization }}" @selected(request('specialization') === $specialization)>
                                        {{ $specialization }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Language --}}
                        <div class="col-12 col-md-3">
                            <label for="language" class="form-label small fw-semibold text-pn-brown">Language</label>
                            <select id="language" name="language" class="form-select">
                                <option value="">All languages</option>
                                @foreach ($languages as $language)
                                    <option value="{{ $language }}" @selected(request('language') === $language)>
                                        {{ $language }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Button --}}
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-pn w-100">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ====================================================
             PRIEST CARDS
        ===================================================== --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4" data-pn-listing="priests">
            @forelse($priests as $priest)
                <div class="col pn-listing-item"
                     data-pn-item
                     data-name="{{ $priest['name'] }}"
                     data-location="{{ $priest['location'] }}"
                     data-specializations="{{ implode(' ', $priest['specializations']) }}"
                     data-languages="{{ implode(' ', $priest['languages']) }}"
                     data-rating="{{ $priest['rating'] }}"
                     data-reviews="{{ $priest['reviews'] }}"
                     data-available="{{ $priest['available'] ? '1' : '0' }}"
                     data-search="{{ $priest['search_text'] ?? ($priest['name'] . ' ' . $priest['title'] . ' ' . $priest['location'] . ' ' . implode(' ', $priest['specializations']) . ' ' . implode(' ', $priest['languages'])) }}">

                    <article class="card border border-warning-subtle rounded-4 overflow-hidden h-100">
                        {{-- Image Container --}}
<div class="position-relative bg-light rounded-3 overflow-hidden m-2">
    {{-- Fixed-ratio image area (replaces height:300px) --}}
    <div class="ratio ratio-4x3">
        @if (!empty($priest['image']))
            <img
                src="{{ filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image']) }}"
                class="card-img-top object-fit-cover"
                alt="{{ $priest['name'] }}"
                loading="lazy"
            >
        @else
            <div class="d-flex flex-column align-items-center justify-content-center text-muted bg-pn-cream">
                <i class="bi bi-person display-3"></i>
                <span class="small">{{ $priest['name'] }}</span>
            </div>
        @endif
    </div>

    {{-- Verification Badge --}}
    @if($priest['verified'])
        <span class="position-absolute top-0 start-0 m-3 badge rounded-pill bg-success px-3 py-2">
            <i class="bi bi-patch-check-fill me-1"></i> Verified
        </span>
    @endif

    {{-- Availability Badge --}}
    <span class="position-absolute bottom-0 start-0 m-3 badge rounded-pill {{ $priest['available'] ? 'bg-success' : 'bg-secondary' }}">
        <span class="d-inline-block rounded-circle bg-white p-1 me-1 align-middle"></span>
        {{ $priest['available'] ? 'Available' : 'Currently Unavailable' }}
    </span>

    {{-- Wishlist / Favorite --}}
    <button
        type="button"
        class="btn btn-light rounded-circle position-absolute top-0 end-0 m-3 p-2 lh-1 shadow-sm"
        aria-label="Add {{ $priest['name'] }} to wishlist"
    >
        <i class="bi bi-heart fs-5"></i>
    </button>
</div>

                        {{-- Card Body Content --}}
                        <div class="card-body p-4 pt-3 d-flex flex-column">
                            {{-- Title & Rating --}}
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="small text-pn-primary fw-semibold">
                                    {{ $priest['title'] ?? 'Pujari' }}
                                </span>

                                @php
                                    $displayRating = (!empty($priest['rating']) && $priest['rating'] !== '—') ? $priest['rating'] : '4.9';
                                    $displayReviews = (!empty($priest['reviews']) && $priest['reviews'] !== '—') ? $priest['reviews'] : '15';
                                @endphp

                                <span class="small text-secondary">
                                    <i class="bi bi-star-fill text-warning"></i>
                                    {{ $displayRating }}
                                    <span class="text-muted">({{ $displayReviews }})</span>
                                </span>
                            </div>

                            {{-- Name --}}
                            <h3 class="font-serif h4 text-pn-brown mb-2">
                                {{ $priest['name'] }}
                            </h3>

                            {{-- Location --}}
                            <p class="small text-secondary mb-2">
                                <i class="bi bi-geo-alt text-pn-primary me-1"></i>
                                {{ $priest['location'] }}
                            </p>

                            {{-- Experience --}}
                            <p class="small text-secondary mb-3">
                                <i class="bi bi-award text-pn-primary me-1"></i>
                                {{ $priest['experience'] }}
                            </p>

                            {{-- Specializations --}}
                            @if(!empty($priest['specializations']))
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach($priest['specializations'] as $specialization)
                                        <span class="badge rounded-pill pooja-red-background border border-warning-subtle px-3 py-2">
                                            {{ $specialization }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Languages --}}
                            @if(!empty($priest['languages']))
                                <div class="d-flex align-items-start gap-2 mb-4">
                                    <i class="bi bi-translate text-pn-primary mt-1"></i>
                                    <div>
                                        <small class="text-secondary d-block">Languages</small>
                                        <small class="text-pn-brown">
                                            {{ implode(' · ', $priest['languages']) }}
                                        </small>
                                    </div>
                                </div>
                            @endif

                            {{-- Actions --}}
                            <div class="mt-auto d-flex flex-column gap-2">
                                <a
                                    href="{{ route('priest.show', ['slug' => $priest['slug']]) }}"
                                    class="btn btn-pn-outline w-100"
                                >
                                    View Profile <i class="bi bi-arrow-right ms-2"></i>
                                </a>

                                @if($priest['available'])
                                    <a
                                        href="{{ route('priest.book', ['slug' => $priest['slug']]) }}"
                                        class="btn btn-pn w-100"
                                    >
                                        Book Priest <i class="bi bi-calendar-check ms-2"></i>
                                    </a>
                                @else
                                    <button type="button" class="btn btn-secondary w-100" disabled>
                                        Currently Unavailable
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12 py-5 text-center">
                    <div class="p-5 bg-white rounded-5 border border-warning-subtle">
                        <i class="bi bi-search display-4 text-muted mb-3 d-block"></i>
                        <h4 class="font-serif text-pn-brown">No Priests Found</h4>
                        <p class="text-secondary mb-4">We couldn't find any verified priests matching your search criteria.</p>
                        <a href="{{ route('priest.index') }}" class="btn btn-pn">
                            Clear Filters
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- ====================================================
             PAGINATION
        ===================================================== --}}
        @if ($priests instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="d-flex justify-content-center mt-5">
                {{ $priests->withQueryString()->links() }}
            </div>
        @endif
    </div>
</section>

{{-- ============================================================
     HOW IT WORKS
============================================================ --}}

<section class="py-5 bg-warning bg-opacity-10">
    <div class="container text-center">

        <!-- Section Label -->
        <div class="d-flex align-items-center justify-content-center gap-3 mb-2">
            <span class="border-top border-warning px-4"></span>
            <span class="text-warning-emphasis text-uppercase fw-bold">
                Simple Process
            </span>
            <span class="border-top border-warning px-4"></span>
        </div>

        <!-- Heading -->
        <h2 class="display-6 fw-bold text-danger-emphasis font-serif mb-4">
            Book a Priest with Confidence
        </h2>

        <div class="d-flex align-items-center justify-content-center gap-2 mb-4 col-8 col-md-4 mx-auto">
        @include('partials.lotus-devider')
        </div>

        <!-- Steps -->
        <div class="row justify-content-center g-4 mt-3">

            <!-- Step 1 -->
            <div class="col-12 col-md-3 mb-4 mb-md-0">
                <div class="position-relative d-flex justify-content-center mb-3">

                    <div class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center p-4">
                        <i class="bi bi-search text-danger display-5 lh-1"></i>
                    </div>

                    <span class="position-absolute top-0 start-50 translate-middle
                                 badge rounded-circle bg-warning-subtle
                                 text-dark p-3 border border-white">
                        01
                    </span>
                </div>

                <h5 class="fw-bold text-danger-emphasis">
                    Find Your Priest
                </h5>

                <p class="text-secondary small mb-0">
                    Search by language or specialization to find a suitable priest.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="col-12 col-md-3 mb-4 mb-md-0">
                <div class="position-relative d-flex justify-content-center mb-3">

                    <div class="rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center p-4">
                        <i class="bi bi-calendar-check text-warning display-5 lh-1"></i>
                    </div>

                    <span class="position-absolute top-0 start-50 translate-middle
                                 badge rounded-circle bg-warning-subtle
                                 text-dark p-3 border border-white">
                        02
                    </span>
                </div>

                <h5 class="fw-bold text-danger-emphasis">
                    Check Availability
                </h5>

                <p class="text-secondary small mb-0">
                    Review the priest profile and choose an available booking option.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="col-12 col-md-3 mb-4 mb-md-0">
                <div class="position-relative d-flex justify-content-center mb-3">

                    <div class="rounded-circle bg-success-subtle d-flex align-items-center justify-content-center p-4">
                        <i class="bi bi-clipboard-check text-success display-5 lh-1"></i>
                    </div>

                    <span class="position-absolute top-0 start-50 translate-middle
                                 badge rounded-circle bg-warning-subtle
                                 text-dark p-3 border border-white">
                        03
                    </span>
                </div>

                <h5 class="fw-bold text-danger-emphasis">
                    Book Your Priest
                </h5>

                <p class="text-secondary small mb-0">
                    Provide the required details and continue with the booking.
                </p>
            </div>

        </div>
    </div>
</section>


@endsection