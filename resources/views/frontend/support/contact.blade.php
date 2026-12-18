@extends('layouts.app')

{{--
    Contact Us (/support/contact). Phone and email come from the admin "contact" settings,
    with the Pooja Go support line and inbox as fallbacks (SupportController::contactInfo).
    Styles: resources/css/contact.css (ct-*), reusing .pp-hero/.pp-hero-glow/.pp-lead/.pp-gold
    (priest-profile.css), .pd-page/.pd-muted (pooja-detail.css), .lg-* (legal.css) and .pg-kicker (home.css).
    Behaviour: resources/js/contact.js (validation, message counter, busy button).
--}}

@php
    $ctUrl = route('support.contact');
    // TEMP-HIDDEN: astrology/donations : original line kept below
    // $ctTitle = 'Contact Pooja Go | Pooja, Priest, Astrology & Store Support';
    $ctTitle = 'Contact Pooja Go | Pooja, Priest & Store Support';
    // TEMP-HIDDEN: astrology/donations : original line kept below
    // $ctDescription = 'Contact Pooja Go for help with pooja and priest bookings, astrology, donations and store orders. Call, email or send an enquiry and we reply within 24 hours.';
    $ctDescription = 'Contact Pooja Go for help with pooja and priest bookings and store orders. Call, email or send an enquiry and we reply within 24 hours.';
    $ctPhoneLink = preg_replace('/[^0-9+]/', '', $contactInfo['phone']);

    // Enquiry-type tiles: icon, tint and a short hint for each topic.
    $ctReasonTiles = [
        'pooja_booking' => ['bi-flower1', 'rose', 'Book, reschedule or ask about a pooja'],
        'priest_services' => ['bi-person-badge', 'peach', 'Find or book a priest for your home'],
        'astrology_services' => ['bi-stars', 'lilac', 'Horoscopes, matching and consultations'],
        'online_store' => ['bi-bag-heart', 'sand', 'Orders, delivery and returns'],
        'donation' => ['bi-heart', 'blush', 'Donations, receipts and seva'],
        'general_enquiry' => ['bi-chat-heart', 'cream', 'Anything else, we are listening'],
    ];

    $ctContactPoint = array_filter([
        '@type' => 'ContactPoint',
        'contactType' => 'customer support',
        'telephone' => $contactInfo['phone'],
        'email' => $contactInfo['email'],
        'areaServed' => 'IN',
        'availableLanguage' => ['English'],
        'hoursAvailable' => $contactInfo['hours'] ? ['@type' => 'OpeningHoursSpecification', 'description' => $contactInfo['hours']] : null,
    ]);

    $ctStructured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'ContactPage',
                '@id' => $ctUrl . '#webpage',
                'url' => $ctUrl,
                'name' => 'Contact Pooja Go',
                'description' => $ctDescription,
                'inLanguage' => 'en-IN',
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'Pooja Go', 'url' => route('home')],
                'mainEntity' => ['@id' => route('home') . '#organization'],
            ],
            [
                '@type' => 'Organization',
                '@id' => route('home') . '#organization',
                'name' => 'Pooja Go',
                'url' => route('home'),
                'logo' => asset('images/favicon.png'),
                'email' => $contactInfo['email'],
                'telephone' => $contactInfo['phone'],
                'contactPoint' => [$ctContactPoint],
            ],
        ],
    ];
@endphp

@section('title', $ctTitle)

@section('meta_description', $ctDescription)

@push('head')
    <link rel="canonical" href="{{ $ctUrl }}">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $ctTitle }}">
    <meta property="og:description" content="{{ $ctDescription }}">
    <meta property="og:url" content="{{ $ctUrl }}">
    <meta property="og:image" content="{{ asset('images/favicon.png') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $ctTitle }}">
    <meta name="twitter:description" content="{{ $ctDescription }}">
    <script type="application/ld+json">{!! json_encode($ctStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page ct-page">

    {{-- ============================ HERO ============================ --}}
    <section class="pp-hero ct-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
        <div class="container position-relative py-4 py-md-5">
            <div class="row g-4 g-xl-5 align-items-center">

                <div class="col-lg-7">
                    <span class="lg-eyebrow d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold text-uppercase mb-3">
                        <i class="bi bi-headset" aria-hidden="true"></i> We're here to help
                    </span>
                    <h1 class="font-serif ct-title mb-3">Contact <span class="ct-title-accent">Pooja Go</span></h1>
                    <p class="pp-lead mb-4">
                        Questions about a pooja, a priest booking, astrology or a store order?
                        Call us, write to us, or send an enquiry below. A real person from our team will help you.
                    </p>
                    <ul class="list-unstyled d-flex flex-wrap gap-2 small mb-0">
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-reply pp-gold" aria-hidden="true"></i> Replies within 24 hours
                        </li>
                        <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                            <i class="bi bi-shield-check pp-gold" aria-hidden="true"></i> Your details stay private
                        </li>
                        @if ($contactInfo['hours'])
                            <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill">
                                <i class="bi bi-clock pp-gold" aria-hidden="true"></i> {{ $contactInfo['hours'] }}
                            </li>
                        @endif
                    </ul>
                </div>

                {{-- Quick contact --}}
                <div class="col-lg-5">
                    <div class="lg-glass ct-quick rounded-4 p-3 p-sm-4">
                        <p class="lg-kicker small fw-semibold text-uppercase mb-3">Reach us directly</p>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-1 g-2 g-sm-3">
                            <div class="col"><a href="tel:{{ $ctPhoneLink }}" class="ct-channel h-100 d-flex align-items-center gap-3 rounded-3 p-2 p-sm-3 text-decoration-none">
                                <span class="ct-channel-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-telephone-fill" aria-hidden="true"></i></span>
                                <span class="ct-minw-0">
                                    <span class="d-block small ct-channel-label">Call us</span>
                                    <span class="d-block fw-semibold ct-channel-value">{{ $contactInfo['phone'] }}</span>
                                </span>
                                <i class="bi bi-arrow-up-right ms-auto ct-channel-arrow d-md-none d-lg-inline-block" aria-hidden="true"></i>
                            </a></div>
                            <div class="col"><a href="mailto:{{ $contactInfo['email'] }}" class="ct-channel h-100 d-flex align-items-center gap-3 rounded-3 p-2 p-sm-3 text-decoration-none">
                                <span class="ct-channel-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-envelope-fill" aria-hidden="true"></i></span>
                                <span class="ct-minw-0">
                                    <span class="d-block small ct-channel-label">Email us</span>
                                    <span class="d-block fw-semibold ct-channel-value text-break">{{ $contactInfo['email'] }}</span>
                                </span>
                                <i class="bi bi-arrow-up-right ms-auto ct-channel-arrow d-md-none d-lg-inline-block" aria-hidden="true"></i>
                            </a></div>
                        </div>
                        <a href="#contact-form" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill w-100 d-inline-flex align-items-center justify-content-center gap-2 mt-3">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Send us a message
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ============================ FORM + HELP ============================ --}}
    <section class="ct-body py-4 py-md-5">
        <div class="container">
            <div class="row g-4 g-xl-5">

                {{-- ---------- Enquiry form ---------- --}}
                <div class="col-lg-7">
                    <div id="contact-form" class="ct-card bg-white rounded-4 p-3 p-sm-4 p-lg-5">

                        <span class="pg-kicker">Send an enquiry</span>
                        <h2 class="font-serif ct-h2 mb-2">How can we help?</h2>
                        <p class="pd-muted mb-4">Fill in the form and our support team will get back to you, usually within 24 hours.</p>

                        @if (session('success'))
                            <div class="ct-success d-flex align-items-start gap-3 rounded-4 p-3 p-sm-4 mb-4" role="status">
                                <span class="ct-success-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                                <div>
                                    <p class="fw-semibold ct-ink mb-1">Thank you for contacting us.</p>
                                    <p class="small pd-muted mb-0">Your enquiry has been submitted successfully. Our team will contact you shortly.</p>
                                </div>
                            </div>
                        @endif

                        <div id="contactError" @class(['alert alert-danger d-flex align-items-start gap-2 rounded-4 small', 'd-none' => ! $errors->any()]) role="alert" tabindex="-1">
                            <i class="bi bi-exclamation-circle-fill mt-1" aria-hidden="true"></i>
                            <span>Please check the highlighted fields and try again.</span>
                        </div>

                        <form id="contactForm" method="POST" action="{{ route('support.contact.submit') }}" novalidate data-ct-form>
                            @csrf

                            {{-- Spam trap: hidden from people and screen readers --}}
                            <div class="d-none" aria-hidden="true">
                                <label for="contactWebsite">Leave this empty</label>
                                <input type="text" id="contactWebsite" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            {{-- Step 1: enquiry type --}}
                            <fieldset class="mb-4">
                                <legend class="ct-step d-flex align-items-center gap-2 fw-semibold mb-3">
                                    <span class="ct-step-num rounded-circle d-inline-flex align-items-center justify-content-center">1</span>
                                    What is it about? <span class="text-danger" aria-hidden="true">*</span>
                                </legend>
                                <div class="row row-cols-2 row-cols-md-3 g-2 g-sm-3 ct-reasons">
                                    @foreach ($contactReasons as $value => $label)
                                        @php [$ctIcon, $ctTint, $ctHint] = $ctReasonTiles[$value] ?? ['bi-chat-dots', 'cream', '']; @endphp
                                        <div class="col">
                                            <input type="radio" class="btn-check ct-chip-input" name="reason" id="reason-{{ $value }}" value="{{ $value }}" autocomplete="off" required @checked(old('reason') === $value)>
                                            <label class="ct-chip ct-tint-{{ $ctTint }} position-relative d-flex flex-column align-items-center align-items-sm-start gap-2 gap-sm-3 h-100 rounded-4 text-center text-sm-start p-3" for="reason-{{ $value }}">
                                                <span class="ct-chip-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $ctIcon }}" aria-hidden="true"></i></span>
                                                <span class="d-block">
                                                    <span class="ct-chip-title d-block fw-semibold">{{ $label }}</span>
                                                    <span class="ct-chip-hint d-none d-sm-block small mt-1">{{ $ctHint }}</span>
                                                </span>
                                                <i class="bi bi-check-circle-fill ct-chip-check position-absolute top-0 end-0 m-2" aria-hidden="true"></i>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                <div @class(['invalid-feedback ct-reason-feedback', 'd-block' => $errors->has('reason')])>{{ $errors->first('reason') ?: 'Choose what your enquiry is about.' }}</div>
                            </fieldset>

                            {{-- Step 2: details --}}
                            <fieldset class="mb-4">
                                <legend class="ct-step d-flex align-items-center gap-2 fw-semibold mb-3">
                                    <span class="ct-step-num rounded-circle d-inline-flex align-items-center justify-content-center">2</span>
                                    Your details
                                </legend>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="firstName" class="form-label">First name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="firstName" name="first_name" value="{{ old('first_name') }}" maxlength="100" @class(['form-control form-control-lg ct-input', 'is-invalid' => $errors->has('first_name')]) placeholder="e.g. Lakshmi" autocomplete="given-name" required>
                                        <div class="invalid-feedback">{{ $errors->first('first_name') ?: 'Please enter your first name.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="lastName" class="form-label">Last name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="lastName" name="last_name" value="{{ old('last_name') }}" maxlength="100" @class(['form-control form-control-lg ct-input', 'is-invalid' => $errors->has('last_name')]) placeholder="e.g. Sharma" autocomplete="family-name" required>
                                        <div class="invalid-feedback">{{ $errors->first('last_name') ?: 'Please enter your last name.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="contactEmail" class="form-label">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="email" id="contactEmail" name="email" value="{{ old('email') }}" maxlength="191" @class(['form-control form-control-lg ct-input', 'is-invalid' => $errors->has('email')]) placeholder="you@example.com" autocomplete="email" required>
                                        <div class="invalid-feedback">{{ $errors->first('email') ?: 'Please enter a valid email address.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="contactMobile" class="form-label">Mobile number <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="tel" id="contactMobile" name="mobile" value="{{ old('mobile') }}" maxlength="20" pattern="\+?[0-9][0-9\s\-\(\)]{6,18}" @class(['form-control form-control-lg ct-input', 'is-invalid' => $errors->has('mobile')]) placeholder="10-digit mobile number" autocomplete="tel" inputmode="tel" required>
                                        <div class="invalid-feedback">{{ $errors->first('mobile') ?: 'Please enter a valid mobile number.' }}</div>
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Step 3: message --}}
                            <fieldset class="mb-4">
                                <legend class="ct-step d-flex align-items-center gap-2 fw-semibold mb-3">
                                    <span class="ct-step-num rounded-circle d-inline-flex align-items-center justify-content-center">3</span>
                                    Your message
                                </legend>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="contactSubject" class="form-label">Subject <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="contactSubject" name="subject" value="{{ old('subject') }}" maxlength="255" @class(['form-control form-control-lg ct-input', 'is-invalid' => $errors->has('subject')]) placeholder="e.g. Change the date of my Satyanarayana Pooja" required>
                                        <div class="invalid-feedback">{{ $errors->first('subject') ?: 'Please enter a subject.' }}</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="contactMessage" class="form-label">Message <span class="text-danger" aria-hidden="true">*</span></label>
                                        <textarea id="contactMessage" name="message" rows="5" maxlength="1000" @class(['form-control ct-input', 'is-invalid' => $errors->has('message')]) placeholder="Tell us how we can help. Add your booking or order number if you have one." aria-describedby="messageCounter" required data-ct-counter="messageCounter">{{ old('message') }}</textarea>
                                        <div class="d-flex align-items-start gap-2 mt-1">
                                            <div class="invalid-feedback">{{ $errors->first('message') ?: 'Please enter your message.' }}</div>
                                            <small class="pd-muted ms-auto flex-shrink-0" id="messageCounter" aria-live="polite">{{ mb_strlen(old('message', '')) }} / 1000</small>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <div class="form-check ct-consent rounded-3 p-3 ps-5 mb-4">
                                <input type="checkbox" id="contactConsent" name="consent" value="1" @class(['form-check-input', 'is-invalid' => $errors->has('consent')]) required @checked(old('consent'))>
                                <label for="contactConsent" class="form-check-label small">
                                    I agree to be contacted about my enquiry, as described in the
                                    <a href="{{ route('privacy') }}" class="pd-link">Privacy Policy</a>. <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <div class="invalid-feedback">{{ $errors->first('consent') ?: 'Please confirm that we may contact you.' }}</div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                                <button type="submit" id="contactSubmit" class="btn btn-pn btn-lg rounded-pill px-5 d-inline-flex align-items-center justify-content-center gap-2" data-ct-busy-text="Sending...">
                                    <i class="bi bi-send" aria-hidden="true"></i> Send enquiry
                                </button>
                                <p class="small pd-muted mb-0"><i class="bi bi-lock me-1 pd-gold" aria-hidden="true"></i>We only use your details to answer you.</p>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- ---------- Help panel ---------- --}}
                <div class="col-lg-5">
                    <div class="ct-aside d-grid gap-4">

                        <div class="lg-contact ct-tips rounded-4 p-3 p-sm-4 p-lg-5 position-relative overflow-hidden">
                            <p class="lg-kicker small fw-semibold text-uppercase mb-2">Before you write</p>
                            <h2 class="font-serif h4 text-white mb-3">Get a faster answer</h2>
                            <ul class="list-unstyled d-grid gap-3 mb-0">
                                <li class="d-flex gap-3">
                                    <span class="ct-tip-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="h6 fw-semibold text-white mb-1">Booking questions</h3>
                                        <p class="small pp-soft mb-0">Keep your booking reference ready, for example the one in your confirmation email.</p>
                                    </div>
                                </li>
                                <li class="d-flex gap-3">
                                    <span class="ct-tip-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="h6 fw-semibold text-white mb-1">Order questions</h3>
                                        <p class="small pp-soft mb-0">Add your order number so we can find your parcel straight away.</p>
                                    </div>
                                </li>
                                <li class="d-flex gap-3">
                                    <span class="ct-tip-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-signpost-split" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="h6 fw-semibold text-white mb-1">Pick the closest topic</h3>
                                        <p class="small pp-soft mb-0">Choosing the right enquiry type sends your message to the right team.</p>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div class="ct-card bg-white rounded-4 p-3 p-sm-4">
                            <div class="d-flex gap-3">
                                <span class="lg-glance-badge rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="h6 fw-semibold ct-ink mb-1">Need to track an issue?</h2>
                                    <p class="small pd-muted mb-3">For a problem that needs follow-up, raise a support ticket and follow its progress from your account.</p>
                                    <a href="{{ route('support.raise-ticket') }}" class="btn pg-btn-outline btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2">
                                        Raise a ticket <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <nav class="ct-card bg-white rounded-4 p-3 p-sm-4" aria-label="Helpful policies">
                            <h2 class="h6 fw-semibold ct-ink mb-3">Helpful policies</h2>
                            <div class="d-grid gap-1">
                                @foreach ([['refund', 'bi-arrow-counterclockwise', 'Cancellation & Refund Policy'], ['shipping', 'bi-truck', 'Shipping Policy'], ['terms', 'bi-file-earmark-text', 'Terms & Conditions']] as [$ctRoute, $ctIcon, $ctLabel])
                                    <a href="{{ route($ctRoute) }}" class="ct-policy d-flex align-items-center gap-3 rounded-3 px-2 py-2 text-decoration-none small fw-semibold">
                                        <i class="bi {{ $ctIcon }} pd-gold" aria-hidden="true"></i> {{ $ctLabel }}
                                        <i class="bi bi-chevron-right ms-auto" aria-hidden="true"></i>
                                    </a>
                                @endforeach
                            </div>
                        </nav>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>
@endsection
