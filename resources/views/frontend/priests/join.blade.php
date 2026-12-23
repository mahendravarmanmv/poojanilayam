@extends('layouts.app')

{{--
    Priest registration (/join-as-priest). Three steps in one form: without JavaScript all steps show
    one below the other and the form still works. Saved as pending; the team approves in the admin.
    Styles: resources/css/priest-join.css (pj-*), reusing .ct-* (contact.css), .pp-* and .lg-* .
    Behaviour: resources/js/priest-join.js (steps, checks, pooja rows, photo preview and shrinking).
--}}

@php
    $pjUrl = route('priest.join');
    $pjTitle = 'Join as a Priest | Register as a Pandit on Pooja Go';
    $pjDescription = 'Are you a priest, pandit or purohit? Register free on Pooja Go, list your poojas with your own prices and let devotees find and book you online.';
    $pjImage = asset('images/home/join-as-priest.jpg');
    $pjErrors = $errors->getBag('priest');
    $pjPhoneLink = preg_replace('/[^0-9+]/', '', $support['phone']);

    $pjRows = old('services');
    $pjRows = is_array($pjRows) && $pjRows ? array_values($pjRows) : [[]];
    $pjLanguages = array_map('intval', array_filter((array) old('languages', []), 'is_scalar'));

    // The step to open first after the server found a mistake.
    $pjFields = [1 => ['name', 'mobile', 'email', 'location', 'photo'], 2 => ['experience_years', 'specialization', 'languages', 'languages.*', 'bio'], 3 => ['services', 'services.*', 'consent']];
    $pjStart = 1;
    foreach ($pjFields as $pjNumber => $pjNames) {
        if ($pjErrors->hasAny($pjNames)) { $pjStart = $pjNumber; break; }
    }

    $pjStructured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $pjUrl . '#webpage',
                'url' => $pjUrl,
                'name' => 'Join Pooja Go as a priest',
                'description' => $pjDescription,
                'inLanguage' => 'en-IN',
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'Pooja Go', 'url' => route('home')],
                'primaryImageOfPage' => $pjImage,
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Priests', 'item' => route('priest.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Join as a priest', 'item' => $pjUrl],
                ],
            ],
        ],
    ];
@endphp

@section('title', $pjTitle)
@section('meta_description', $pjDescription)

@push('head')
    <link rel="canonical" href="{{ $pjUrl }}">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $pjTitle }}">
    <meta property="og:description" content="{{ $pjDescription }}">
    <meta property="og:url" content="{{ $pjUrl }}">
    <meta property="og:image" content="{{ $pjImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pjTitle }}">
    <meta name="twitter:description" content="{{ $pjDescription }}">
    <meta name="twitter:image" content="{{ $pjImage }}">
    <script type="application/ld+json">{!! json_encode($pjStructured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="pd-page ct-page">

    {{-- ============================ HERO ============================ --}}
    <section class="pp-hero pj-hero position-relative overflow-hidden">
        <picture>
            <source media="(min-width: 768px)" srcset="{{ asset('images/home/join-hero.webp') }}" width="1600" height="620">
            <img src="{{ asset('images/home/join-hero-sm.webp') }}" width="760" height="560" class="pj-hero-photo position-absolute top-0 start-0 w-100 object-fit-cover" alt="" fetchpriority="high">
        </picture>
        <div class="pj-hero-shade position-absolute top-0 start-0 w-100 h-100" aria-hidden="true"></div>
        <div class="container position-relative pj-hero-body d-flex flex-column justify-content-end justify-content-md-center">
            <div>
                <span class="lg-eyebrow d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold text-uppercase mb-3">
                    <i class="bi bi-flower1" aria-hidden="true"></i> For priests, pandits and purohits
                </span>
                <h1 class="font-serif ct-title mb-3">Join as a priest,<br> <span class="ct-title-accent">serve more devotees</span></h1>
                <p class="pp-lead mb-4">Pooja Go shows devotees who you are and the poojas you perform, and lets them book you online.</p>
                <ul class="list-unstyled d-flex flex-wrap gap-2 small mb-4">
                    <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill"><i class="bi bi-gift pp-gold" aria-hidden="true"></i> Free to register</li>
                    <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill"><i class="bi bi-currency-rupee pp-gold" aria-hidden="true"></i> You tell us your prices</li>
                    <li class="lg-meta d-inline-flex align-items-center gap-2 rounded-pill"><i class="bi bi-globe2 pp-gold" aria-hidden="true"></i> Your own page to share</li>
                </ul>
                @unless ($registeredName)
                    <a href="#join-form" class="btn pg-btn-gold btn-lg position-relative overflow-hidden rounded-pill px-4">Start registration <i class="bi bi-arrow-down ms-1" aria-hidden="true"></i></a>
                @endunless
            </div>
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container">
            <div class="row g-4 g-xl-5">

                <div class="col-lg-8">
                    <div id="join-form" class="ct-card bg-white rounded-4 p-3 p-sm-4 p-lg-5">

                    @if ($registeredName)
                        {{-- ---------- Thank you ---------- --}}
                        <div class="text-center py-3 py-md-5" role="status">
                            <span class="pj-seal rounded-circle d-inline-flex align-items-center justify-content-center mb-4"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                            <span class="pg-kicker d-block">Namaste</span>
                            <h2 class="font-serif ct-h2 mb-3 text-break">Thank you, {{ $registeredName }}</h2>
                            <p class="pd-muted col-md-10 mx-auto mb-4">We have received your details. Our team will call you to check them, and your profile appears on Pooja Go once it is approved.</p>
                            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                                <a href="{{ route('priest.index') }}" class="btn pg-btn-maroon rounded-pill px-4">See our priests</a>
                                <a href="{{ route('home') }}" class="btn pg-btn-outline rounded-pill px-4">Go to home page</a>
                            </div>
                        </div>
                    @else
                        <div class="text-center mb-4">
                            <span class="pg-kicker">Three short steps</span>
                            <h2 class="font-serif ct-h2 mb-1">Priest registration</h2>
                            <p class="small pd-muted mb-0">Fields marked <span class="text-danger">*</span> are needed.</p>
                        </div>

                        <ol class="pj-steps list-unstyled row g-0 text-center small mb-4 mb-md-5 d-none" data-pj-steps>
                            @foreach ([['bi-person', 'About you'], ['bi-award', 'Experience'], ['bi-fire', 'Your poojas']] as [$pjIcon, $pjLabel])
                                <li class="col-4 pj-step position-relative" data-pj-step-label>
                                    <span class="pj-step-medal position-relative rounded-circle d-inline-flex align-items-center justify-content-center mb-2"><i class="bi {{ $pjIcon }}" aria-hidden="true"></i></span>
                                    <span class="d-block">{{ $pjLabel }}</span>
                                </li>
                            @endforeach
                        </ol>

                        <div id="joinError" @class(['alert alert-danger d-flex align-items-start gap-2 rounded-4 small', 'd-none' => ! $pjErrors->any()]) role="alert">
                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                            <span>Please check the highlighted fields.@if ($pjErrors->any()) If you had chosen a photo, please choose it again.@endif</span>
                        </div>

                        <form method="POST" action="{{ route('priest.join.store') }}" enctype="multipart/form-data" novalidate data-pj-form data-pj-start="{{ $pjStart }}" data-pj-max="{{ $maxServices }}">
                            @csrf

                            {{-- Spam trap: hidden from people and screen readers --}}
                            <div class="d-none" aria-hidden="true">
                                <label for="joinWebsite">Leave this empty</label>
                                <input type="text" id="joinWebsite" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            {{-- ---------- Step 1 ---------- --}}
                            <fieldset class="mb-4" data-pj-step>
                                <legend class="pj-legend font-serif mb-3" tabindex="-1">About you</legend>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="joinName" class="form-label">Full name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="joinName" name="name" value="{{ old('name') }}" minlength="3" maxlength="150" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('name')]) placeholder="e.g. Karthik Sharma" autocomplete="name" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('name') ?: 'Please enter your full name.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="joinMobile" class="form-label">Mobile number <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="tel" id="joinMobile" name="mobile" value="{{ old('mobile') }}" maxlength="16" pattern="(\+?91[\s\-]?|0)?[6-9][0-9]{4}[\s\-]?[0-9]{5}" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('mobile')]) placeholder="10-digit mobile number" autocomplete="tel" inputmode="tel" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('mobile') ?: 'Please enter a valid 10-digit mobile number.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="joinEmail" class="form-label">Email <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="email" id="joinEmail" name="email" value="{{ old('email') }}" maxlength="191" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('email')]) placeholder="you@example.com" autocomplete="email" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('email') ?: 'Please enter a valid email address.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="joinLocation" class="form-label">City or area <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="joinLocation" name="location" value="{{ old('location') }}" maxlength="150" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('location')]) placeholder="e.g. Kukatpally, Hyderabad" autocomplete="address-level2" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('location') ?: 'Please enter your city or area.' }}</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="joinPhoto" class="form-label">Your photo <span class="fw-normal pd-muted">(optional)</span></label>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="pj-photo rounded-circle overflow-hidden d-inline-flex align-items-center justify-content-center flex-shrink-0" data-pj-preview><i class="bi bi-person" aria-hidden="true"></i></span>
                                            <div class="flex-grow-1 pd-minw-0">
                                                <input type="file" id="joinPhoto" name="photo" accept="image/jpeg,image/png,image/webp" @class(['form-control ct-input', 'is-invalid' => $pjErrors->has('photo')]) aria-describedby="joinPhotoHelp">
                                                <div class="invalid-feedback" data-pj-photo-error>{{ $pjErrors->first('photo') ?: 'Please choose a JPG, PNG or WebP photo.' }}</div>
                                                <div id="joinPhotoHelp" class="form-text">A clear face photo. Devotees see it on your profile.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            {{-- ---------- Step 2 ---------- --}}
                            <fieldset class="mb-4" data-pj-step>
                                <legend class="pj-legend font-serif mb-3" tabindex="-1">Your experience</legend>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="joinYears" class="form-label">Years of experience <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="number" id="joinYears" name="experience_years" value="{{ old('experience_years') }}" min="0" max="70" step="1" inputmode="numeric" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('experience_years')]) placeholder="e.g. 12" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('experience_years') ?: 'Please enter your years of experience (0 to 70).' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="joinSpecialization" class="form-label">Main specialization <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" id="joinSpecialization" name="specialization" value="{{ old('specialization') }}" maxlength="150" list="joinSpecializations" @class(['form-control form-control-lg ct-input', 'is-invalid' => $pjErrors->has('specialization')]) placeholder="e.g. Vedic Poojas" autocomplete="off" required>
                                        <div class="invalid-feedback">{{ $pjErrors->first('specialization') ?: 'Please enter your main specialization.' }}</div>
                                        <datalist id="joinSpecializations">
                                            @foreach ($specializations as $pjOption)<option value="{{ $pjOption }}"></option>@endforeach
                                        </datalist>
                                    </div>
                                    <div class="col-12" role="group" aria-labelledby="joinLanguagesLabel">
                                        <p id="joinLanguagesLabel" class="form-label mb-2">Languages you speak <span class="text-danger" aria-hidden="true">*</span></p>
                                        <div class="d-flex flex-wrap gap-2" data-pj-languages>
                                            @foreach ($languages as $pjLanguage)
                                                <div>
                                                    <input type="checkbox" class="btn-check" name="languages[]" id="joinLanguage{{ $pjLanguage->id }}" value="{{ $pjLanguage->id }}" autocomplete="off" @checked(in_array($pjLanguage->id, $pjLanguages, true))>
                                                    <label class="pj-choice rounded-pill px-3 py-2" for="joinLanguage{{ $pjLanguage->id }}">{{ $pjLanguage->name }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div @class(['invalid-feedback', 'd-block' => $pjErrors->hasAny(['languages', 'languages.*'])]) data-pj-languages-error>Please choose at least one language.</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="joinBio" class="form-label">A few lines about you <span class="fw-normal pd-muted">(optional)</span></label>
                                        <textarea id="joinBio" name="bio" rows="4" maxlength="1000" @class(['form-control ct-input', 'is-invalid' => $pjErrors->has('bio')]) placeholder="Where you studied, the temples you served, the areas you travel to.">{{ old('bio') }}</textarea>
                                        <div class="invalid-feedback">{{ $pjErrors->first('bio') ?: 'Please keep this under 1000 characters.' }}</div>
                                    </div>
                                </div>
                            </fieldset>

                            {{-- ---------- Step 3 ---------- --}}
                            <fieldset class="mb-4" data-pj-step>
                                <legend class="pj-legend font-serif mb-1" tabindex="-1">Your poojas</legend>
                                <p class="small pd-muted mb-3">Add the poojas you perform, with your price and how long each one takes. Our team can change these for you later.</p>

                                @if ($pjErrors->has('services'))
                                    <div class="text-danger small mb-2">{{ $pjErrors->first('services') }}</div>
                                @endif

                                <div class="d-grid gap-3" data-pj-services>
                                    @foreach ($pjRows as $pjRow)
                                        @include('frontend.priests._join-service', ['index' => $loop->index, 'row' => is_array($pjRow) ? $pjRow : [], 'rowErrors' => $pjErrors])
                                    @endforeach
                                </div>
                                <template data-pj-service-template>
                                    @include('frontend.priests._join-service', ['index' => '__INDEX__', 'row' => [], 'rowErrors' => null])
                                </template>
                                <datalist id="joinPoojas">
                                    @foreach ($poojaNames as $pjOption)<option value="{{ $pjOption }}"></option>@endforeach
                                </datalist>

                                <button type="button" class="btn pg-btn-outline btn-sm rounded-pill px-3 mt-3 d-none" data-pj-add>
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add another pooja
                                </button>

                                <div class="form-check ct-consent rounded-3 p-3 ps-5 mt-4">
                                    <input type="checkbox" id="joinConsent" name="consent" value="1" @class(['form-check-input', 'is-invalid' => $pjErrors->has('consent')]) required @checked(old('consent'))>
                                    <label for="joinConsent" class="form-check-label small">
                                        My details are correct. I agree to the <a href="{{ route('terms') }}" class="pd-link" target="_blank" rel="noopener">Terms</a> and
                                        <a href="{{ route('privacy') }}" class="pd-link" target="_blank" rel="noopener">Privacy Policy</a>, and Pooja Go may call me and show my profile to devotees. <span class="text-danger" aria-hidden="true">*</span>
                                    </label>
                                    <div class="invalid-feedback">Please agree before you submit.</div>
                                </div>
                            </fieldset>

                            <div class="d-flex justify-content-between gap-2">
                                <button type="button" class="btn pg-btn-outline btn-lg rounded-pill px-4 d-none" data-pj-back>
                                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back
                                </button>
                                <button type="button" class="btn btn-pn btn-lg rounded-pill px-4 px-sm-5 ms-auto d-none" data-pj-next>
                                    Next<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </button>
                                <button type="submit" class="btn btn-pn btn-lg rounded-pill px-4 px-sm-5 ms-auto" data-pj-submit data-pj-busy-text="Sending...">Submit</button>
                            </div>
                        </form>
                    @endif
                    </div>
                </div>

                {{-- ---------- The priest's own profile, filled in while they type ---------- --}}
                <div class="col-lg-4">
                    <div class="ct-aside d-grid gap-4">
                        @unless ($registeredName)
                            <div class="pj-card pp-hero position-relative overflow-hidden rounded-4 p-4 text-center" data-pj-card>
                                <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
                                <div class="position-relative">
                                    <p class="lg-kicker small fw-semibold text-uppercase mb-3">How devotees will see you</p>
                                    <div class="pj-card-photo mx-auto mb-4">
                                        <div class="pp-arch pp-ratio-portrait ratio overflow-hidden">
                                            <div class="pp-monogram-box d-flex align-items-center justify-content-center" data-pj-card-photo><span class="pj-om font-serif" aria-hidden="true">ॐ</span></div>
                                        </div>
                                    </div>
                                    <p class="font-serif h4 text-white text-break mb-1" data-pj-card-name>Your name</p>
                                    <p class="pp-gold small fw-semibold text-break mb-3" data-pj-card-title>Your specialization</p>
                                    <div class="d-flex flex-wrap justify-content-center gap-2">
                                        <span class="pp-chip rounded-pill"><i class="bi bi-award me-1" aria-hidden="true"></i><span data-pj-card-years>Experience</span></span>
                                        <span class="pp-chip rounded-pill text-break"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i><span data-pj-card-place>City</span></span>
                                        <span class="pp-chip rounded-pill"><i class="bi bi-translate me-1" aria-hidden="true"></i><span data-pj-card-languages>Languages</span></span>
                                    </div>
                                    <p class="small pp-soft border-top border-warning border-opacity-25 pt-3 mt-4 mb-0">Once approved, you also get your own page on Pooja Go to share with devotees.</p>
                                </div>
                            </div>
                        @endunless
                        <div class="ct-card bg-white rounded-4 p-3 p-sm-4 d-flex align-items-center gap-3">
                            <span class="pj-medal rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-telephone-fill" aria-hidden="true"></i></span>
                            <div>
                                <h2 class="h6 fw-semibold ct-ink mb-0">Need help with the form?</h2>
                                <a href="tel:{{ $pjPhoneLink }}" class="pd-link fs-5">{{ $support['phone'] }}</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ---------- What happens next ---------- --}}
            <div class="text-center mt-5 mb-4">
                <span class="pg-kicker">What happens next</span>
                <h2 class="font-serif ct-h2 mb-0">From this form to your first booking</h2>
            </div>
            <ol class="list-unstyled row g-3 g-md-4 mb-0">
                @foreach ([
                    ['bi-pencil-square', 'You register', 'Fill in the three steps. It takes a few minutes.'],
                    ['bi-telephone', 'We call you', 'Our team checks your details and prices with you.'],
                    ['bi-patch-check', 'Your profile goes live', 'Once approved, devotees can find you and book you.'],
                ] as [$pjIcon, $pjHeading, $pjText])
                    <li class="col-md-4">
                        <div class="ct-card bg-white rounded-4 h-100 p-3 p-md-4 d-flex flex-md-column align-items-center text-md-center gap-3">
                            <span class="pj-medal rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $pjIcon }}" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="font-serif h5 ct-ink mb-1">{{ $pjHeading }}</h3>
                                <p class="small pd-muted mb-0">{{ $pjText }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
</div>
@endsection
