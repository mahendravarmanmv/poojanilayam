@extends('layouts.app')

@section('title', 'Pooja Go | Modern Divine')

@section(
    'meta_description',
    'Discover authentic poojas, sacred temples, trusted priests, digital spiritual services, astrology and pooja samagri with Pooja Go.'
)

@section('content')

@php

    $astrologyServices = [
        'Horoscope',
        'Kundli',
        'Match Making',
        'Numerology',
        'Palm Reading',
        'Vastu'
    ];

    $testimonials = [
        [
            'name' => 'Anita Rao',
            'city' => 'Hyderabad',
            'text' => 'The entire booking experience was simple and peaceful. The pooja was performed beautifully.'
        ],
        [
            'name' => 'Ramesh Kumar',
            'city' => 'Bengaluru',
            'text' => 'Very professional service. The priest was experienced and the prasadam arrived safely.'
        ],
        [
            'name' => 'Priya Sharma',
            'city' => 'Chennai',
            'text' => 'I loved the convenience of booking the pooja online and receiving updates throughout.'
        ]
    ];

    $blogs = [
        [
            'image' => 'from-our-blog/ganapathi-homam.webp',
            'title' => 'Why Ganapathi Homam Is Performed',
            'category' => 'Pooja Knowledge'
        ],
        [
            'image' => 'from-our-blog/ekadashi.webp',
            'title' => 'Understanding the Importance of Ekadashi',
            'category' => 'Festivals'
        ],
        [
            'image' => 'from-our-blog/traditional-pooja-preparation.webp',
            'title' => 'How to Prepare for a Traditional Pooja',
            'category' => 'Devotional Guide'
        ]
    ];

    $faqs = [
        [
            'question' => 'How can I book a pooja online?',
            'answer' => 'Choose your preferred pooja, select the available date and time, provide the required devotee details and complete the payment.'
        ],
        [
            'question' => 'Can I receive prasadam after the pooja?',
            'answer' => 'Prasadam availability depends on the selected pooja or temple service. Available delivery options will be shown during booking.'
        ],
        [
            'question' => 'Can I attend a pooja digitally?',
            'answer' => 'Yes. Digital Pooja services allow devotees to participate remotely and access available live or recorded experiences.'
        ],
        [
            'question' => 'Can I book a specific priest?',
            'answer' => 'Where priest selection is supported, available priests can be selected during the booking process.'
        ]
    ];
@endphp


{{--   HERO  --}}

<section class="pn-hero d-flex align-items-center">
    <div class="container-fluid px-4 px-lg-5 py-4">
        <div class="row align-items-center">
            <div class="col-12 col-lg-7">                
				<span class="small pn-hero-home fw-bold text-uppercase">BRINGING DIVINITY CLOSER TO YOU</span>

                <h1 class="pn-hero-title font-serif fw-normal text-pn-brown mb-3 mt-3">
                    Your sacred journey,
                    <span class="pn-hero-home d-block fw-semibold">
                        beautifully connected.
                    </span>
                </h1>

                <p class="col-lg-10 mb-3 fs-6 text-white">
    Discover authentic poojas, trusted priests,<br class="d-none d-xl-block">
    sacred temples and meaningful digital experiences — all in one place.
</p>

                {{-- Benefits --}}
                <div class="d-flex align-items-stretch mt-3">
                    <div class="d-flex flex-column align-items-start justify-content-center pe-4 border-end border-warning">
                        <i class="bi bi-shield-fill-check fs-2 pn-hero-home rounded-circle border border-warning d-inline-flex align-items-center justify-content-center p-2 mb-1"></i>
                        <small class="text-white">Authentic</small>
                    </div>

                    <div class="d-flex flex-column align-items-center justify-content-center px-4 border-end border-warning">
                        <i class="bi bi-people-fill fs-2 pn-hero-home rounded-circle border border-warning d-inline-flex align-items-center justify-content-center p-2 mb-1"></i>
                        <small class="text-center text-white">Trusted Priests</small>
                    </div>

                    <div class="d-flex flex-column align-items-center justify-content-center px-4 border-end border-warning">
                        <i class="bi bi-flower1 fs-2 pn-hero-home rounded-circle border border-warning d-inline-flex align-items-center justify-content-center p-2 mb-1"></i>
                        <small class="text-center text-white">Safe &amp; Secure</small>
                    </div>

                    <div class="d-flex flex-column align-items-center justify-content-center ps-4">
                        <i class="bi bi-headset fs-2 pn-hero-home rounded-circle border border-warning d-inline-flex align-items-center justify-content-center p-2 mb-1"></i>
                        <small class="text-center text-white">24/7 Support</small>
                    </div>
                </div>

                {{-- Quick Navigation --}}
<div class="row mt-4 mb-1">
    <div class="col-12 col-lg-9 quick-nav-left">
        <div class="row g-0 warm-cream-background rounded-4 border border-warning overflow-hidden shadow-sm">

            <div class="col text-center py-1 border-end">
                <a href="#" class="text-decoration-none text-dark d-block">
                    <img src="{{ asset('images/icons/pooja.webp') }}" alt="Pooja"  width="48"  height="48"  alt="Pooja"  class="img-fluid">
                    <div class="small fw-semibold mt-1">Pooja</div>
                </a>
            </div>

            <div class="col text-center py-1 border-end">
                <a href="#" class="text-decoration-none text-dark d-block">
                    <img src="{{ asset('images/icons/priest.webp') }}" alt="Priest"  width="48"  height="48"  alt="Priest"  class="img-fluid">
                    <div class="small fw-semibold mt-1">Priest</div>
                </a>
            </div>

            <div class="col text-center py-1 border-end">
                <a href="#" class="text-decoration-none text-dark d-block">
                    <img src="{{ asset('images/icons/temple.webp') }}" alt="Priest"  width="48"  height="48"  alt="Temple"  class="img-fluid">
                    <div class="small fw-semibold mt-1">Temple</div>
                </a>
            </div>

            <div class="col text-center py-1 border-end">
                <a href="#" class="text-decoration-none text-dark d-block">
                    <img src="{{ asset('images/icons/astrology.webp') }}" alt="Priest"  width="48"  height="48"  alt="Astrology"  class="img-fluid">
                    <div class="small fw-semibold mt-1">Astrology</div>
                </a>
            </div>

            <div class="col text-center py-1">
                <a href="#" class="text-decoration-none text-dark d-block">
                    <img src="{{ asset('images/icons/store.webp') }}" alt="Priest"  width="48"  height="48"  alt="Astrology"  class="img-fluid">
                    <div class="small fw-semibold mt-1">Store</div>
                </a>
            </div>

        </div>
    </div>
</div>


            </div>
        </div>
    </div>
</section>

{{-- POPULAR POOJAS --}}

<section class="py-3">
    <div class="container-fluid px-4 px-lg-5 py-4">

        {{-- Section Heading --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="fw-bold text-pn-red mb-0">
                Popular Poojas
            </h2>

            <a href="{{ route('pooja.index') }}"
               class="btn btn-pn px-3">
                View All
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        {{-- Pooja Cards --}}
        <div class="row g-3">

            @forelse($featuredPoojas as $pooja)

                <div class="col-12 col-sm-6 col-lg-3">

                    <article class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden bg-white">

                        {{-- Image --}}
                        
                        <div class="position-relative overflow-hidden">

                            <img
                                src="{{ $pooja['image'] ?: asset('images/home/ganapathi.jpg') }}"
                                alt="{{ $pooja['name'] }}"
                                class="img-fluid w-100"
                                loading="lazy"
                            >

                            {{-- Wishlist Icon --}}
                            <span class="position-absolute top-0 end-0 m-2 rounded-circle bg-dark bg-opacity-50 text-white p-2">
                                <i class="bi bi-heart fs-6"></i>
                            </span>

                        </div>


                        {{-- Content --}}
                        <div class="card-body p-3">

                            <h5 class="fw-bold mb-1">
                                {{ $pooja['name'] }}
                            </h5>

                            <p class="text-secondary small mb-3">
                                {{ $pooja['description'] }}
                            </p>

                            {{-- Price and Details --}}
                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    

                                    <strong class="text-pn-red fs-5">
                                        {{ $pooja['price'] }} onwards
                                    </strong>
                                </div>

                                <a
                                    href="{{ route('pooja.show', ['slug' => $pooja['slug']]) }}"
                                    class="btn pooja-red-background rounded-circle d-flex align-items-center justify-content-center"
                                    aria-label="View {{ $pooja['name'] }} details"
                                >
                                    <i class="bi bi-arrow-right text-white fs-5"></i>
                                </a>

                            </div>

                        </div>

                    </article>

                </div>

            @empty

                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Popular poojas will be displayed here soon.
                    </div>
                </div>

            @endforelse

        </div>

    </div>
</section>



{{-- ============================================================
     POPULAR TEMPLES
============================================================ --}}

{{-- <section class="bg-pn-cream py-5">

    <div class="container py-lg-4">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
            <div>
                <span class="pn-section-label text-uppercase text-pn-gold small fw-semibold">
                    Sacred Destinations
                </span>

                <h2 class="font-serif display-6 text-pn-brown my-2">
                    Popular Temples
                </h2>

                <div class="pn-divider"></div>
            </div>

            <a href="{{ route('temple.index') }}" class="btn btn-pn-outline">
                Explore Temples

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            @foreach($temples as $temple)

                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="card border-0 rounded-4 overflow-hidden bg-white h-100">
                        <img
                            src="{{ asset('images/home/' . $temple['image']) }}"
                            class="pn-temple-image card-img-top"
                            alt="{{ $temple['name'] }}"
                            loading="lazy"
                        >

                        <div class="card-body p-4">
                            <h5 class="font-serif text-pn-brown mb-2">
                                {{ $temple['name'] }}
                            </h5>

                            <p class="small text-secondary mb-3">
                                <i class="bi bi-geo-alt text-pn-primary me-1"></i>

                                {{ $temple['location'] }}
                            </p>

                            <a
                                href="{{ route('temple.index', ['search' => $temple['name']]) }}"
                                class="small fw-semibold text-pn-primary"
                            >
                                Find Temple
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>  --}}


{{-- ============================================================
     POPULAR PRIESTS
============================================================ --}}

<section class="py-3">
    <div class="container-fluid px-4 px-lg-5 py-4">
	
	<div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
            <div>
                <h2 class="fw-bold text-pn-red mb-0">
                    Our Trusted Priests
                </h2>
                
            </div>

            <a href="{{ route('priest.index') }}" class="btn btn-pn px-4">
                View All Priests

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>	
        

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
            @forelse($priests as $priest)
                <div class="col">
                    <article class="card border border-warning-subtle rounded-4 shadow-sm h-100 text-center">
                        <div class="card-body p-4 d-flex flex-column">
                            {{-- Circular Photo --}}
                            <div class="row g-0 justify-content-center mb-3">
                                <div class="col-6 col-md-5 col-lg-7 col-xxl-6">
                                    <div class="position-relative">
                                        <div class="ratio ratio-1x1 rounded-circle overflow-hidden border border-4 border-warning-subtle shadow-sm bg-pn-cream">
                                            @if (!empty($priest['image']))
                                                <img
                                                    src="{{ filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image']) }}"
                                                    class="object-fit-cover"
                                                    alt="{{ $priest['name'] }}"
                                                    loading="lazy"
                                                >
                                            @else
                                                <div class="d-flex align-items-center justify-content-center text-pn-primary" aria-label="Priest photo unavailable">
                                                    <i class="bi bi-person fs-1"></i>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Verified tick --}}
                                        <span class="position-absolute bottom-0 end-0 badge rounded-circle bg-success border border-3 border-white p-2 lh-1" title="Verified">
                                            <i class="bi bi-check-lg"></i>
                                            <span class="visually-hidden">Verified</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Name & Speciality --}}
                            <h3 class="font-serif h5 text-pn-brown mb-1">
                                {{ $priest['name'] }}
                            </h3>

                            <p class="small text-pn-primary fw-semibold mb-3">
                                {{ $priest['speciality'] }}
                            </p>

                            {{-- Experience & Rating --}}
                            <div class="d-flex justify-content-center align-items-center flex-wrap gap-2 mb-3">
                                <span class="badge rounded-pill bg-pn-beige text-pn-primary px-3 py-2">
                                    <i class="bi bi-award me-1"></i> {{ $priest['experience'] }}
                                </span>

                                <span class="badge rounded-pill bg-light text-secondary border px-3 py-2">
                                    <i class="bi bi-star-fill text-warning me-1"></i>
                                    @if ($priest['reviews'] > 0)
                                        {{ $priest['rating'] }} ({{ $priest['reviews'] }})
                                    @else
                                        New
                                    @endif
                                </span>
                            </div>

                            {{-- Languages --}}
                            @if (!empty($priest['languages']))
                                <p class="small text-secondary mb-3">
                                    <i class="bi bi-translate text-pn-primary me-1"></i>
                                    {{ implode(' · ', $priest['languages']) }}
                                </p>
                            @endif

                            {{-- Action --}}
                            <a href="{{ route('priest.show', ['slug' => $priest['slug']]) }}" class="btn btn-pn-outline btn-sm w-100 mt-auto">
                                View Profile <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Trusted priest profiles will be displayed here soon.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>


{{-- ============================================================
     DIGITAL POOJA
============================================================ --}}

{{-- <section class="py-5">

    <div class="container py-lg-4">
        <div class="pn-digital rounded-5 overflow-hidden text-white">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="p-4 p-md-5">
                        <span class="small text-warning fw-semibold text-uppercase">
                            Digital Pooja
                        </span>

                        <h2 class="font-serif display-6 fw-normal mt-3 mb-3">
                            Devotion,
                            wherever you are.
                        </h2>

                        <p class="text-white-50 mb-4">
                            Participate in sacred rituals,
                            receive blessings and stay connected
                            to your spiritual journey.
                        </p>

                        <a
                            href="{{ route('digital-pooja.index') }}"
                            class="btn btn-warning text-dark fw-semibold px-4"
                        >

                            Explore Digital Pooja

                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="w-100 h-100">
                        <img
                            src="{{ asset('images/home/hero2.jpg') }}"
                            class="w-100 h-100 digital-pooja-image"
                            alt="Digital Pooja"
                            loading="lazy"
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</section> --}}


{{-- ============================================================
     ASTROLOGY
============================================================ --}}

<section class="py-2 bg-pn-beige">
    <div class="container py-lg-4">
        <div class="text-center mb-5">
            <span class="pn-section-label text-uppercase text-pn-gold small fw-semibold">
                Divine Guidance
            </span>

            <h2 class="font-serif display-6 text-pn-brown mt-2">
                Explore Astrology
            </h2>

            <div class="pn-divider mx-auto my-3"></div>

            <p class="text-secondary col-lg-6 mx-auto">
                Discover traditional astrology services for
                guidance, clarity and meaningful decisions.
            </p>
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
            @foreach($astrologyServices as $service)

                <div class="col">
                    <a
                        href="{{ match (Str::slug($service)) { 'horoscope' => route('astrology.horoscope'), 'kundli' => route('astrology.kundli'), 'match-making' => route('astrology.match-making'), 'numerology' => route('astrology.numerology'), 'palm-reading' => route('astrology.palm-reading'), 'vastu' => route('astrology.vastu'), default => route('astrology.index') } }}"
                        class="card border-0 rounded-4 bg-white h-100 text-center p-3 text-pn-brown"
                    >

                        <div class="card-body">
                            <i class="bi bi-stars display-6 text-pn-primary"></i>

                            <h6 class="fw-semibold mt-3 mb-0">
                                {{ $service }}
                            </h6>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================================
     ONLINE STORE
============================================================ --}}

<section class="py-2">
    <div class="container py-lg-4">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
            <div>
                <h2 class="font-serif display-6 text-pn-brown my-2">
                    Pooja Samagri
                </h2>

                <div class="pn-divider"></div>
            </div>

            <a href="{{ route('store.index') }}" class="btn btn-pn px-4">
                Visit Store

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            @forelse($products as $product)

                <div class="col-6 col-lg-3">
                    <article class="card border border-warning-subtle rounded-4 overflow-hidden h-100">
                        @if (!empty($product['image']))
                            <img
                                src="{{ filter_var($product['image'], FILTER_VALIDATE_URL) ? $product['image'] : asset($product['image']) }}"
                                class="pn-pooja-image card-img-top"
                                alt="{{ $product['name'] }}"
                                loading="lazy"
                            >
                        @else
                            <div class="pn-pooja-image card-img-top d-flex align-items-center justify-content-center bg-pn-cream text-pn-primary">
                                <i class="bi bi-box-seam display-4"></i>
                            </div>
                        @endif

                        <div class="card-body">
                            <h6 class="fw-semibold">
                                {{ $product['name'] }}
                            </h6>

                            <strong class="text-pn-primary">
                                {{ $product['price'] }}
                            </strong>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-4">
                        Pooja samagri products will be displayed here soon.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>


{{-- ============================================================
     FAQ
============================================================ --}}

<section class="py-5">
    <div class="container py-lg-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="text-center mb-5">
                    <span class="pn-section-label text-uppercase text-pn-gold small fw-semibold">
                        Need Help?
                    </span>

                    <h2 class="font-serif display-6 text-pn-brown mt-2">
                        Frequently Asked Questions
                    </h2>

                    <div class="pn-divider mx-auto my-3"></div>
                </div>

                <div class="accordion" id="homeFaq">
                    @foreach($faqs as $index => $faq)

                        <div
                            class="accordion-item border border-warning-subtle rounded-3 mb-3 overflow-hidden"
                        >

                            <h2 class="accordion-header" id="faqHeading{{ $index }}">
                                <button
                                    class="accordion-button {{ $index !== 0 ? 'collapsed' : '' }} bg-white fw-semibold"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#faq{{ $index }}"
                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                    aria-controls="faq{{ $index }}"
                                >

                                    {{ $faq['question'] }}
                                </button>
                            </h2>

                            <div
                                id="faq{{ $index }}"
                                class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                data-bs-parent="#homeFaq"
                            >

                                <div class="accordion-body text-secondary">
                                    {{ $faq['answer'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>


{{-- FINAL CTA --}}

<section class="py-5">
    <div class="container py-lg-4">
        <div class="bg-pn-cream border border-warning-subtle rounded-5 text-center p-4 p-md-5">
            <i class="bi bi-flower1 display-5 text-pn-primary"></i>

            <h2 class="font-serif display-6 text-pn-brown mt-3">
                Make every moment meaningful.
            </h2>

            <p class="text-secondary col-lg-6 mx-auto">
                Discover authentic spiritual experiences
                designed around your needs.
            </p>

            <a href="{{ route('pooja.index') }}" class="btn btn-pn px-4">
                Explore Poojas

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

@endsection
