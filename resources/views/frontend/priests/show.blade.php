@extends('layouts.app')

@php
    // Per-priest SEO: unique title and description, canonical slug address, social cards.
    $seoName = $priest['name'];
    $seoLocation = ($priest['location'] ?? '') !== '' && $priest['location'] !== 'Location not specified' ? $priest['location'] : null;
    $seoExperience = str_contains($priest['experience'] ?? '', 'not specified') ? null : $priest['experience'];
    $seoUrl = route('priest.show', ['slug' => $priest['slug']]);
    $seoImage = $priest['image'] ? (filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image'])) : asset('images/logo.png');
    $seoTitle = $seoName . ($seoLocation ? ', Priest in ' . $seoLocation : ', Priest for Poojas & Rituals') . ' | Pooja Go';
    $seoBio = trim(preg_replace('/\s+/', ' ', strip_tags($priest['bio_raw'] ?? '')));
    $seoDescription = \Illuminate\Support\Str::limit($seoBio !== '' ? $seoBio : implode(' ', array_filter([
        'Book ' . $seoName . ' on Pooja Go' . ($seoLocation ? ', a verified priest in ' . $seoLocation : ', a verified priest') . '.',
        $seoExperience ? $seoExperience . ' of experience.' : null,
        $priest['specializations'] ? 'Specializes in ' . implode(', ', array_slice($priest['specializations'], 0, 3)) . '.' : null,
        $priest['languages'] ? 'Speaks ' . implode(', ', array_slice($priest['languages'], 0, 4)) . '.' : null,
        'See reviews and availability.',
    ])), 158);

    $seoPerson = array_filter([
        '@type' => 'Person',
        '@id' => $seoUrl . '#priest',
        'name' => $seoName,
        'url' => $seoUrl,
        'image' => $priest['image'] ? $seoImage : null,
        'description' => $seoDescription,
        'jobTitle' => 'Hindu Priest',
        'knowsAbout' => $priest['specializations'] ?: null,
        'knowsLanguage' => $priest['languages'] ?: null,
        'homeLocation' => $seoLocation ? ['@type' => 'Place', 'name' => $seoLocation] : null,
        'identifier' => $priest['slug'],
    ]);
    $seoStructured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'ProfilePage',
                '@id' => $seoUrl,
                'url' => $seoUrl,
                'name' => $seoTitle,
                'description' => $seoDescription,
                'mainEntity' => $seoPerson,
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Priests', 'item' => route('priest.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $seoName, 'item' => $seoUrl],
                ],
            ],
        ],
    ];
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $seoName }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <script type="application/ld+json">{!! json_encode($seoStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

@php
    // Initials for priests without a photo ("Sri Narasimha Shastry" -> "NS"), same rule as the priests listing.
    $priestWords = array_values(array_filter(preg_split('/\s+/', trim($priest['name'])), fn ($w) => $w !== '' && ! in_array(mb_strtolower(rtrim($w, '.')), ['sri', 'shri', 'sree', 'pandit', 'pt', 'acharya'], true)));
    $priestInitials = implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($priestWords, 0, 2))) ?: mb_strtoupper(mb_substr($priest['name'], 0, 1));
    $priestPhoto = $priest['image'] ? (filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image'])) : null;
@endphp


{{-- ============================================================
     PRIEST HERO / PROFILE
============================================================ --}}

<section class="bg-pn-cream py-4 py-lg-5">

    <div class="container">

        <div
            class="row
                   g-4
                   align-items-center"
        >

            {{-- =================================================
                 PROFILE IMAGE
            ================================================== --}}

            <div class="col-12 col-lg-5">

                <div
                    class="position-relative
                           rounded-5
                           overflow-hidden"
                >

                    @if($priestPhoto)
                    <img
                        src="{{ $priestPhoto }}"
                        class="img-fluid
                               w-100
                               object-fit-cover pg-h-460"
                        alt="{{ $priest['name'] }}"
                        loading="eager"
                    >
                    @else
                    <div class="pr-placeholder pg-h-460 position-relative overflow-hidden d-flex align-items-center justify-content-center" role="img" aria-label="{{ $priest['name'] }}">
                        <span class="pr-monogram pr-monogram-xl position-relative z-1 font-serif rounded-circle d-flex align-items-center justify-content-center">{{ $priestInitials }}</span>
                    </div>
                    @endif


                    {{-- Verified Badge --}}

                    @if($priest['verified'])

                        <span
                            class="position-absolute top-0 start-0 m-3 badge rounded-pill bg-success px-3 py-2"
                        >

                            <i
                                class="bi bi-patch-check-fill me-1"
                            ></i>

                            Verified Priest

                        </span>

                    @endif


                    {{-- Availability --}}

                    <span
                        class="position-absolute
                               bottom-0
                               start-0
                               m-3
                               badge
                               rounded-pill
                               bg-success"
                    >

                        <i
                            class="bi bi-circle-fill me-1 pg-fs-7px"
                        ></i>

                        {{ $priest['available']
                            ? 'Available'
                            : 'Currently Unavailable' }}

                    </span>


                    {{-- Favorite --}}

                    <button
                        type="button"
                        class="btn
                               btn-light
                               rounded-circle
                               position-absolute
                               top-0
                               end-0
                               m-3
                               shadow-sm pg-size-46"
                        aria-label="Add priest to wishlist"
                    >

                        <i class="bi bi-heart"></i>

                    </button>

                </div>

            </div>


            {{-- =================================================
                 PROFILE DETAILS
            ================================================== --}}

            <div class="col-12 col-lg-7">              


                <h1
                    class="font-serif
                           display-4
                           text-pn-brown
                           mt-2
                           mb-2"
                >

                    {{ $priest['name'] }}

                </h1>


                <div
                    class="d-flex
                           flex-wrap
                           align-items-center
                           gap-2
                           mb-3"
                >

                    <span
                        class="text-pn-primary
                               fw-semibold"
                    >

                        {{ $priest['title'] }}

                    </span>


                    <span class="text-secondary">
                        ·
                    </span>


                    <span
                        class="small
                               text-secondary"
                    >

                        <i
                            class="bi bi-star-fill
                                   text-warning"
                        ></i>

                        {{ $priest['rating'] }}

                        <span class="text-muted">

                            ({{ $priest['reviews'] }} reviews)

                        </span>

                    </span>

                </div>


                <div
                    class="d-flex
                           align-items-center
                           gap-2
                           mb-4"
                >

                    <i
                        class="bi bi-geo-alt
                               text-pn-primary"
                    ></i>


                    <span
                        class="text-secondary"
                    >

                        {{ $priest['location'] }}

                    </span>

                </div>


                <p
                    class="lead
                           text-secondary
                           mb-4"
                >

                    {{ $priest['bio'] }}

                </p>


                {{-- Experience --}}

                <div
                    class="d-flex
                           flex-wrap
                           gap-2
                           mb-4"
                >

                    <span
                        class="badge rounded-pill pooja-red-background border border-warning-subtle px-3 py-2"
                    >

                        <i class="bi bi-award text-white me-1"
                        ></i>

                        {{ $priest['experience'] }}

                    </span>


                    <span
                        class="badge rounded-pill pooja-red-background border border-warning-subtle px-3 py-2"
                    >

                        <i
                            class="bi bi-mortarboard
                                   text-white
                                   me-1"
                        ></i>

                        {{ $priest['qualification'] }}

                    </span>

                </div>


                {{-- Languages --}}

                <div
                    class="mb-4"
                >

                    <small
                        class="text-secondary
                               d-block
                               mb-2"
                    >

                        Languages Known

                    </small>


                    <div
                        class="d-flex
                               flex-wrap
                               gap-2"
                    >

                        @foreach($priest['languages'] as $language)

                            <span
                                class="badge rounded-pill pooja-red-background border border-warning-subtle px-3 py-2"
                            >

                                {{ $language }}

                            </span>

                        @endforeach

                    </div>

                </div>


                {{-- Specializations --}}

                <div
                    class="mb-4"
                >

                    <small
                        class="text-secondary
                               d-block
                               mb-2"
                    >

                        Specializations

                    </small>


                    <div
                        class="d-flex
                               flex-wrap
                               gap-2"
                    >

                        @foreach(
                            $priest['specializations']
                            as $specialization
                        )

                            <span
                                class="badge rounded-pill pooja-red-background border border-warning-subtle px-3 py-2"
                            >

                                {{ $specialization }}

                            </span>

                        @endforeach

                    </div>

                </div>


                {{-- CTA --}}

                <div
                    class="d-flex
                           flex-column
                           flex-sm-row
                           gap-2"
                >

                    <a
                        href="#availability"
                        class="btn
                               btn-pn
                               btn-lg
                               px-4"
                    >

                        Check Availability

                        <i
                            class="bi bi-calendar-check ms-2"
                        ></i>

                    </a>


                    <a
                        href="#services"
                        class="btn
                               btn-pn-outline
                               btn-lg
                               px-4"
                    >

                        View Services

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>


{{-- ============================================================
     QUICK PRIEST INFORMATION
============================================================ --}}

<section class="py-4 bg-white border-bottom">

    <div class="container">

        <div
            class="row
                   row-cols-2
                   row-cols-md-4
                   g-3"
        >

            {{-- Price --}}

            <div class="col">

                <div
                    class="p-3
                           text-center
                           h-100"
                >

                    <i
                        class="bi bi-currency-rupee
                               text-pn-primary
                               fs-4"
                    ></i>


                    <small
                        class="d-block
                               text-secondary
                               mt-2"
                    >

                        Starting From

                    </small>


                    <strong
                        class="text-pn-brown"
                    >

                        {{ $priest['price_from'] }}

                    </strong>

                </div>

            </div>


            {{-- Experience --}}

            <div class="col">

                <div
                    class="p-3
                           text-center
                           h-100"
                >

                    <i
                        class="bi bi-award
                               text-pn-primary
                               fs-4"
                    ></i>


                    <small
                        class="d-block
                               text-secondary
                               mt-2"
                    >

                        Experience

                    </small>


                    <strong
                        class="text-pn-brown"
                    >

                        {{ $priest['experience'] }}

                    </strong>

                </div>

            </div>


            {{-- Rating --}}

            <div class="col">

                <div
                    class="p-3
                           text-center
                           h-100"
                >

                    <i
                        class="bi bi-star-fill
                               text-warning
                               fs-4"
                    ></i>


                    <small
                        class="d-block
                               text-secondary
                               mt-2"
                    >

                        Rating

                    </small>


                    <strong
                        class="text-pn-brown"
                    >

                        {{ $priest['rating'] }}

                    </strong>

                </div>

            </div>


            {{-- Availability --}}

            <div class="col">

                <div
                    class="p-3
                           text-center
                           h-100"
                >

                    <i
                        class="bi bi-calendar-check
                               text-pn-primary
                               fs-4"
                    ></i>


                    <small
                        class="d-block
                               text-secondary
                               mt-2"
                    >

                        Availability

                    </small>


                    <strong
                        class="text-pn-brown"
                    >

                        Available

                    </strong>

                </div>

            </div>

        </div>

    </div>

</section>


{{-- ============================================================
     ABOUT PRIEST
============================================================ --}}

<section class="py-5">

    <div class="container">

        <div
            class="row
                   g-5"
        >

            <div class="col-12 col-lg-7">

                <span
                    class="small
                           text-pn-gold
                           fw-semibold
                           text-uppercase"
                >
                    About the Priest
                </span>


                <h2
                    class="font-serif
                           display-6
                           text-pn-brown
                           mt-2
                           mb-3"
                >

                    Traditional knowledge with a devotional approach.

                </h2>


                <div
                    class="pn-divider
                           mb-4"
                ></div>


                <p
                    class="text-secondary"
                >

                    {{ $priest['bio'] }}

                </p>


                <p
                    class="text-secondary"
                >

                    The priest profile can be used to review
                    experience, languages, specialization and
                    available services before proceeding with
                    a booking.

                </p>


                <div
                    class="row
                           row-cols-1
                           row-cols-sm-2
                           g-3
                           mt-3"
                >

                    <div class="col">

                        <div
                            class="border
                                   border-warning-subtle
                                   rounded-4
                                   p-4
                                   h-100"
                        >

                            <i
                                class="bi bi-award
                                       fs-4
                                       text-pn-primary"
                            ></i>


                            <h3
                                class="font-serif
                                       h5
                                       text-pn-brown
                                       mt-3"
                            >

                                Experience

                            </h3>


                            <p
                                class="small
                                       text-secondary
                                       mb-0"
                            >

                                {{ $priest['experience'] }}
                                of traditional ritual experience.

                            </p>

                        </div>

                    </div>


                    <div class="col">

                        <div
                            class="border
                                   border-warning-subtle
                                   rounded-4
                                   p-4
                                   h-100"
                        >

                            <i
                                class="bi bi-translate
                                       fs-4
                                       text-pn-primary"
                            ></i>


                            <h3
                                class="font-serif
                                       h5
                                       text-pn-brown
                                       mt-3"
                            >

                                Languages

                            </h3>


                            <p
                                class="small
                                       text-secondary
                                       mb-0"
                            >

                                {{ implode(
                                    ', ',
                                    $priest['languages']
                                ) }}

                            </p>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-12 col-lg-5">

                <div
                    class="card
                           border
                           border-warning-subtle
                           rounded-5
                           bg-pn-cream
                           h-100"
                >

                    <div class="card-body p-4 p-md-5">

                        <span
                            class="small
                                   text-pn-gold
                                   fw-semibold
                                   text-uppercase"
                        >
                            Associated Temple
                        </span>


                        <h3
                            class="font-serif
                                   h3
                                   text-pn-brown
                                   mt-2
                                   mb-3"
                        >

                            {{ $priest['temple'] }}

                        </h3>


                        <div
                            class="d-flex
                                   align-items-start
                                   gap-3
                                   mb-4"
                        >

                            <div
                                class="rounded-circle
                                       d-flex
                                       align-items-center
                                       justify-content-center
                                       bg-white
                                       text-pn-primary
                                       flex-shrink-0 pg-size-48"
                            >

                                <i class="bi bi-bank"></i>

                            </div>


                            <div>

                                <small
                                    class="text-secondary
                                           d-block"
                                >
                                    Temple Location
                                </small>


                                <strong
                                    class="text-pn-brown"
                                >

                                    {{ $priest['temple_location'] }}

                                </strong>

                            </div>

                        </div>


                        <a
                            href="{{ $priest['temple_slug'] ? route('temple.show', ['slug' => $priest['temple_slug']]) : '#' }}"
                            class="btn
                                   btn-pn-outline
                                   w-100"
                        >

                            View Temple

                            <i
                                class="bi bi-arrow-right ms-2"
                            ></i>

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


{{-- ============================================================
     AVAILABLE SERVICES
============================================================ --}}

<section
    id="services"
    class="py-5 bg-light-subtle"
>

    <div class="container">

        <div
            class="text-center
                   mb-5"
        >

            <span
                class="small
                       text-pn-gold
                       fw-semibold
                       text-uppercase"
            >
                Priest Services
            </span>


            <h2
                class="font-serif
                       display-6
                       text-pn-brown
                       mt-2"
            >

                Services & Specializations

            </h2>


            <div
                class="pn-divider
                       mx-auto
                       my-3"
            ></div>

        </div>


        <div
            class="row
                   row-cols-1
                   row-cols-sm-2
                   row-cols-lg-4
                   g-4"
        >

            @foreach($services as $service)

                <div class="col">

                    <div
                        class="card
                               border
                               border-warning-subtle
                               rounded-4
                               h-100"
                    >

                        <div class="card-body p-4">

                            <div
                                class="rounded-circle
                                       d-flex
                                       align-items-center
                                       justify-content-center
                                       bg-pn-cream
                                       text-pn-primary
                                       fs-5
                                       mb-3 pg-size-58"
                            >

                                <i
                                    class="bi {{ $service['icon'] }}"
                                ></i>

                            </div>


                            <h3
                                class="font-serif
                                       h5
                                       text-pn-brown"
                            >

                                {{ $service['title'] }}

                            </h3>


                            <p
                                class="small
                                       text-secondary
                                       mb-0"
                            >

                                {{ $service['description'] }}

                            </p>

                        </div>

                    </div>

                </div>

            @endforeach

        </div>

    </div>

</section>


{{-- ============================================================
     SERVICE AVAILABILITY FEATURES
============================================================ --}}

<section class="py-5">

    <div class="container">

        <div
            class="row
                   g-4
                   align-items-center"
        >

            <div class="col-12 col-lg-5">

                <span
                    class="small
                           text-pn-gold
                           fw-semibold
                           text-uppercase"
                >
                    Service Options
                </span>


                <h2
                    class="font-serif
                           display-6
                           text-pn-brown
                           mt-2
                           mb-3"
                >

                    Choose the experience that works for you.

                </h2>


                <div
                    class="pn-divider
                           mb-4"
                ></div>


                <p
                    class="text-secondary"
                >

                    Availability of individual options depends on
                    the selected service and booking arrangement.

                </p>

            </div>


            <div class="col-12 col-lg-7">

                <div
                    class="row
                           row-cols-1
                           row-cols-sm-2
                           g-3"
                >

                    {{-- Live --}}

                    <div class="col">

                        <div
                            class="card
                                   border
                                   border-warning-subtle
                                   rounded-4
                                   h-100"
                        >

                            <div class="card-body p-4">

                                <div
                                    class="d-flex
                                           align-items-center
                                           justify-content-between
                                           gap-3
                                           mb-3"
                                >

                                    <div
                                        class="rounded-circle
                                               d-flex
                                               align-items-center
                                               justify-content-center
                                               bg-pn-cream
                                               text-pn-primary pg-size-52"
                                    >

                                        <i
                                            class="bi bi-camera-video"
                                        ></i>

                                    </div>


                                    <span
                                        class="badge
                                               rounded-pill
                                               bg-success-subtle
                                               text-success-emphasis"
                                    >

                                        {{ $priest['live_available']
                                            ? 'Available'
                                            : 'Unavailable' }}

                                    </span>

                                </div>


                                <h3
                                    class="font-serif
                                           h5
                                           text-pn-brown"
                                >

                                    Live Available

                                </h3>


                                <p
                                    class="small
                                           text-secondary
                                           mb-0"
                                >

                                    Live service availability can
                                    be offered where supported.

                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Recording --}}

                    <div class="col">

                        <div
                            class="card
                                   border
                                   border-warning-subtle
                                   rounded-4
                                   h-100"
                        >

                            <div class="card-body p-4">

                                <div
                                    class="d-flex
                                           align-items-center
                                           justify-content-between
                                           gap-3
                                           mb-3"
                                >

                                    <div
                                        class="rounded-circle
                                               d-flex
                                               align-items-center
                                               justify-content-center
                                               bg-pn-cream
                                               text-pn-primary pg-size-52"
                                    >

                                        <i
                                            class="bi bi-camera-reels"
                                        ></i>

                                    </div>


                                    <span
                                        class="badge
                                               rounded-pill
                                               bg-success-subtle
                                               text-success-emphasis"
                                    >

                                        {{ $priest['recording_available']
                                            ? 'Available'
                                            : 'Unavailable' }}

                                    </span>

                                </div>


                                <h3
                                    class="font-serif
                                           h5
                                           text-pn-brown"
                                >

                                    Recording Available

                                </h3>


                                <p
                                    class="small
                                           text-secondary
                                           mb-0"
                                >

                                    Recording options can be
                                    provided where supported.

                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Prasadam --}}

                    <div class="col">

                        <div
                            class="card
                                   border
                                   border-warning-subtle
                                   rounded-4
                                   h-100"
                        >

                            <div class="card-body p-4">

                                <div
                                    class="d-flex
                                           align-items-center
                                           justify-content-between
                                           gap-3
                                           mb-3"
                                >

                                    <div
                                        class="rounded-circle
                                               d-flex
                                               align-items-center
                                               justify-content-center
                                               bg-pn-cream
                                               text-pn-primary pg-size-52"
                                    >

                                        <i
                                            class="bi bi-box-seam"
                                        ></i>

                                    </div>


                                    <span
                                        class="badge
                                               rounded-pill
                                               bg-success-subtle
                                               text-success-emphasis"
                                    >

                                        {{ $priest['prasadam_available']
                                            ? 'Available'
                                            : 'Unavailable' }}

                                    </span>

                                </div>


                                <h3
                                    class="font-serif
                                           h5
                                           text-pn-brown"
                                >

                                    Prasadam Available

                                </h3>


                                <p
                                    class="small
                                           text-secondary
                                           mb-0"
                                >

                                    Prasadam availability can be
                                    shown for applicable bookings.

                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Verified --}}

                    <div class="col">

                        <div
                            class="card
                                   border
                                   border-warning-subtle
                                   rounded-4
                                   h-100"
                        >

                            <div class="card-body p-4">

                                <div
                                    class="d-flex
                                           align-items-center
                                           justify-content-between
                                           gap-3
                                           mb-3"
                                >

                                    <div
                                        class="rounded-circle
                                               d-flex
                                               align-items-center
                                               justify-content-center
                                               bg-pn-cream
                                               text-pn-primary pg-size-52"
                                    >

                                        <i
                                            class="bi bi-patch-check"
                                        ></i>

                                    </div>


                                    <span
                                        class="badge
                                               rounded-pill
                                               bg-success-subtle
                                               text-success-emphasis"
                                    >

                                        Verified

                                    </span>

                                </div>


                                <h3
                                    class="font-serif
                                           h5
                                           text-pn-brown"
                                >

                                    Verified Profile

                                </h3>


                                <p
                                    class="small
                                           text-secondary
                                           mb-0"
                                >

                                    Priest profiles are subject
                                    to the platform's verification
                                    and approval process.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


{{-- ============================================================
     AVAILABILITY
============================================================ --}}

<section
    id="availability"
    class="py-5 bg-pn-cream"
>

    <div class="container">

        <div
            class="row
                   g-4
                   align-items-start"
        >

            <div class="col-12 col-lg-7">

                <span
                    class="small
                           text-pn-gold
                           fw-semibold
                           text-uppercase"
                >
                    Availability
                </span>


                <h2
                    class="font-serif
                           display-6
                           text-pn-brown
                           mt-2
                           mb-3"
                >

                    Choose a suitable date and time.

                </h2>


                <p
                    class="text-secondary"
                >

                    Select from the available slots below.
                    Final availability will be validated when
                    the booking is processed.

                </p>


                {{-- Dates --}}

                <div
                    class="row
                           row-cols-3
                           g-2
                           mb-4"
                >

                    @foreach($slots as $index => $slot)

                        <div class="col">

                            <button
                                type="button"
                                class="btn
                                       {{ $index === 0
                                            ? 'btn-pn'
                                            : 'btn-pn-outline' }}
                                       w-100
                                       py-3"
                            >

                                <strong
                                    class="d-block
                                           fs-5"
                                >

                                    {{ $slot['date'] }}

                                </strong>


                                <small>

                                    {{ $slot['month'] }}

                                </small>


                                <small
                                    class="d-block"
                                >

                                    {{ $slot['day'] }}

                                </small>

                            </button>

                        </div>

                    @endforeach

                </div>


                {{-- Time Slots --}}

                <div>

                    <h3
                        class="font-serif
                               h5
                               text-pn-brown
                               mb-3"
                    >

                        Available Time Slots

                    </h3>


                    <div
                        class="d-flex
                               flex-wrap
                               gap-2"
                    >

                        @if(!empty($slots) && !empty($slots[0]['slots']))

                            @foreach($slots[0]['slots'] as $index => $time)

                            <button
                                type="button"
                                class="btn
                                       {{ $index === 0
                                            ? 'btn-pn'
                                            : 'btn-pn-outline' }}"
                            >

                                <i
                                    class="bi bi-clock me-1"
                                ></i>

                                {{ $time }}

                            </button>

                        @endforeach

                        @else

                            <span class="small text-secondary">
                                No time slots are currently available.
                            </span>

                        @endif

                    </div>

                </div>

            </div>


            {{-- Booking Card --}}

            <div class="col-12 col-lg-5">

                <div
                    class="card
                           border-0
                           rounded-5
                           shadow-sm
                           overflow-hidden"
                >

                    <div
                        class="card-body
                               p-4
                               p-md-5"
                    >

                        <span
                            class="small
                                   text-pn-gold
                                   fw-semibold
                                   text-uppercase"
                        >
                            Booking
                        </span>


                        <h3
                            class="font-serif
                                   h3
                                   text-pn-brown
                                   mt-2"
                        >

                            Ready to book?

                        </h3>


                        <div
                            class="border-top
                                   my-4"
                        ></div>


                        <div
                            class="d-flex
                                   justify-content-between
                                   gap-3
                                   mb-3"
                        >

                            <span
                                class="small
                                       text-secondary"
                            >

                                Starting price

                            </span>


                            <strong
                                class="text-pn-brown"
                            >

                                {{ $priest['price_from'] }}

                            </strong>

                        </div>


                        <div
                            class="d-flex
                                   justify-content-between
                                   gap-3
                                   mb-3"
                        >

                            <span
                                class="small
                                       text-secondary"
                            >

                                Selected date

                            </span>


                            <strong
                                class="small
                                       text-pn-brown"
                            >

                                18 Aug 2026

                            </strong>

                        </div>


                        <div
                            class="d-flex
                                   justify-content-between
                                   gap-3
                                   mb-4"
                        >

                            <span
                                class="small
                                       text-secondary"
                            >

                                Selected time

                            </span>


                            <strong
                                class="small
                                       text-pn-brown"
                            >

                                07:00 AM

                            </strong>

                        </div>


                        <a
                            href="{{ route('priest.book', ['slug' => $priest['slug']]) }}"
                            class="btn
                                   btn-pn
                                   btn-lg
                                   w-100"
                        >

                            Book Priest

                            <i
                                class="bi bi-arrow-right ms-2"
                            ></i>

                        </a>


                        <small
                            class="text-secondary
                                   text-center
                                   d-block
                                   mt-3"
                        >

                            Availability and final pricing will
                            be confirmed during booking.

                        </small>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>



{{-- ============================================================
     RATINGS & REVIEWS
============================================================ --}}

<section id="reviews" class="py-5">

    <div class="container">

        <div class="row g-5">

            {{-- Rating Summary --}}

            <div class="col-12 col-lg-4">

                <span class="small text-pn-gold fw-semibold text-uppercase">
                    Devotee Reviews
                </span>

                <h2 class="font-serif display-6 text-pn-brown mt-2">
                    Ratings & Reviews
                </h2>

                <div class="pn-divider mb-4"></div>

                <div class="text-center border border-warning-subtle rounded-5 p-4">

                    <div class="display-4 font-serif text-pn-brown">
                        {{ $priest['rating'] }}
                    </div>

                    <div class="text-warning fs-5 mb-2">
                        @for($star = 1; $star <= 5; $star++)
                            <i class="bi {{ $star <= round((float) $priest['rating']) ? 'bi-star-fill' : 'bi-star' }}"></i>
                        @endfor
                    </div>

                    <p class="small text-secondary mb-0">
                        Based on {{ $priest['reviews'] }} reviews
                    </p>

                </div>

            </div>

            {{-- Published Reviews --}}

            <div class="col-12 col-lg-8">

                @forelse($reviews as $review)

                    <article class="border border-warning-subtle rounded-4 p-4 mb-3">

                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-2">

                            <div>

                                <strong class="text-pn-brown">
                                    {{ $review->customerProfile?->user?->name ?? 'Devotee' }}
                                </strong>

                                <small class="text-secondary d-block">
                                    {{ $review->published_at?->format('d M Y') }}
                                </small>

                            </div>

                            <span class="small text-warning">
                                <i class="bi bi-star-fill"></i>
                                {{ $review->rating }}/5
                            </span>

                        </div>

                        @if($review->title)
                            <h3 class="h6 text-pn-brown">
                                {{ $review->title }}
                            </h3>
                        @endif

                        <p class="small text-secondary mb-0">
                            {{ $review->review_text ?: 'Rated this priest.' }}
                        </p>

                    </article>

                @empty

                    <div class="border border-warning-subtle rounded-4 p-4 text-center">

                        <i class="bi bi-chat-square-heart fs-2 text-pn-primary"></i>

                        <h3 class="font-serif h5 text-pn-brown mt-3">
                            No Reviews Yet
                        </h3>

                        <p class="small text-secondary mb-0">
                            Be the first devotee to share your experience with this priest.
                        </p>

                    </div>

                @endforelse
					
				
{{-- Submit a Review --}}

                @if(session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="card border border-warning-subtle rounded-4 shadow-sm mt-4">
                    <div class="card-body p-4 p-md-5">

                        @auth
                            @if($eligibleBookings->isNotEmpty())
                                <h3 class="font-serif h4 text-pn-brown mb-2">
                                    Share Your Experience
                                </h3>

                                <p class="text-secondary mb-4">
                                    Share your rating and feedback about {{ $priest['name'] }}.
                                    Your review will help other devotees.
                                </p>

                                <form
                                    action="{{ route('priest.reviews.store', ['slug' => $priest['slug']]) }}"
                                    method="POST"
                                >
                                    @csrf

                                    <div class="mb-4">
                                        <label for="booking_id" class="form-label fw-semibold">
                                            Select Completed Booking <span class="text-danger">*</span>
                                        </label>

                                        <select
                                            class="form-select @error('booking_id') is-invalid @enderror"
                                            id="booking_id"
                                            name="booking_id"
                                            required
                                        >
                                            <option value="">Choose a booking</option>
                                            @foreach($eligibleBookings as $booking)
                                                <option
                                                    value="{{ $booking->id }}"
                                                    {{ (string) old('booking_id') === (string) $booking->id ? 'selected' : '' }}
                                                >
                                                    {{ $booking->booking_id ?? ('Booking #' . $booking->id) }}
                                                    @if($booking->completed_at)
                                                        - {{ $booking->completed_at->format('d M Y') }}
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>

                                        @error('booking_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-semibold">
                                            Your Rating <span class="text-danger">*</span>
                                        </label>

                                        <div class="d-flex flex-wrap gap-3">
                                            @for($star = 1; $star <= 5; $star++)
                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="radio"
                                                        name="rating"
                                                        id="priest_rating{{ $star }}"
                                                        value="{{ $star }}"
                                                        {{ (string) old('rating') === (string) $star ? 'checked' : '' }}
                                                        required
                                                    >
                                                    <label class="form-check-label" for="priest_rating{{ $star }}">
                                                        <span class="text-warning">
                                                            {{ $star }} <i class="bi bi-star-fill"></i>
                                                        </span>
                                                    </label>
                                                </div>
                                            @endfor
                                        </div>

                                        @error('rating')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="priest_review_title" class="form-label fw-semibold">
                                            Review Title (Optional)
                                        </label>
                                        <input
                                            type="text"
                                            class="form-control @error('title') is-invalid @enderror"
                                            id="priest_review_title"
                                            name="title"
                                            maxlength="150"
                                            value="{{ old('title') }}"
                                            placeholder="Summarize your experience"
                                        >
                                        @error('title')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-4">
                                        <label for="priest_review_text" class="form-label fw-semibold">
                                            Your Review (Optional)
                                        </label>
                                        <textarea
                                            class="form-control @error('review_text') is-invalid @enderror"
                                            id="priest_review_text"
                                            name="review_text"
                                            rows="5"
                                            maxlength="5000"
                                            placeholder="Tell us about your experience with this priest..."
                                        >{{ old('review_text') }}</textarea>
                                        @error('review_text')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="submit" class="btn btn-pn px-4">
                                        <i class="bi bi-send me-2"></i>
                                        Submit Review
                                    </button>

                                    <p class="small text-secondary mt-3 mb-0">
                                        Your review will be visible after admin approval.
                                    </p>
                                </form>
                            @else
                                <h3 class="font-serif h4 text-pn-brown mb-2">
                                    Complete a Priest Booking to Write a Review
                                </h3>
                                <p class="text-secondary mb-0">
                                    You can submit a rating and review after completing a booking
                                    with {{ $priest['name'] }}.
                                </p>
                            @endif
                        @else
                            <h3 class="font-serif h4 text-pn-brown mb-2">
                                Sign in to write a review
                            </h3>
                            <p class="text-secondary">
                                Please log in to share your rating and feedback about this priest.
                            </p>
                            <a href="{{ route('login') }}" class="btn btn-pn px-4">
                                Login to Review
                            </a>
                        @endauth

                    </div>
                </div>


            </div>

        </div>

    </div>

</section>



{{-- ============================================================
     BOOKING FLOW
============================================================ --}}

<section class="py-5 bg-light-subtle">

    <div class="container">

        <div
            class="text-center
                   mb-5"
        >

            <span
                class="small
                       text-pn-gold
                       fw-semibold
                       text-uppercase"
            >
                Simple Booking
            </span>


            <h2
                class="font-serif
                       display-6
                       text-pn-brown
                       mt-2"
            >

                Book your priest in a few simple steps.

            </h2>

        </div>


        <div
            class="row
                   row-cols-1
                   row-cols-md-4
                   g-4"
        >

            <div class="col">

                <div
                    class="text-center
                           p-3"
                >

                    <div
                        class="mx-auto
                               rounded-circle
                               bg-pn-cream
                               text-pn-primary
                               d-flex
                               align-items-center
                               justify-content-center
                               fs-5
                               mb-3 pg-size-60"
                    >
                        01
                    </div>


                    <h3
                        class="font-serif
                               h5
                               text-pn-brown"
                    >

                        Select Priest

                    </h3>


                    <p
                        class="small
                               text-secondary
                               mb-0"
                    >

                        Review the priest profile and services.

                    </p>

                </div>

            </div>


            <div class="col">

                <div
                    class="text-center
                           p-3"
                >

                    <div
                        class="mx-auto
                               rounded-circle
                               bg-pn-cream
                               text-pn-primary
                               d-flex
                               align-items-center
                               justify-content-center
                               fs-5
                               mb-3 pg-size-60"
                    >
                        02
                    </div>


                    <h3
                        class="font-serif
                               h5
                               text-pn-brown"
                    >

                        Choose Slot

                    </h3>


                    <p
                        class="small
                               text-secondary
                               mb-0"
                    >

                        Select an available date and time.

                    </p>

                </div>

            </div>


            <div class="col">

                <div
                    class="text-center
                           p-3"
                >

                    <div
                        class="mx-auto
                               rounded-circle
                               bg-pn-cream
                               text-pn-primary
                               d-flex
                               align-items-center
                               justify-content-center
                               fs-5
                               mb-3 pg-size-60"
                    >
                        03
                    </div>


                    <h3
                        class="font-serif
                               h5
                               text-pn-brown"
                    >

                        Enter Details

                    </h3>


                    <p
                        class="small
                               text-secondary
                               mb-0"
                    >

                        Provide the required booking details.

                    </p>

                </div>

            </div>


            <div class="col">

                <div
                    class="text-center
                           p-3"
                >

                    <div
                        class="mx-auto
                               rounded-circle
                               bg-pn-cream
                               text-pn-primary
                               d-flex
                               align-items-center
                               justify-content-center
                               fs-5
                               mb-3 pg-size-60"
                    >
                        04
                    </div>


                    <h3
                        class="font-serif
                               h5
                               text-pn-brown"
                    >

                        Confirm Booking

                    </h3>


                    <p
                        class="small
                               text-secondary
                               mb-0"
                    >

                        Complete the booking process securely.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

@endsection