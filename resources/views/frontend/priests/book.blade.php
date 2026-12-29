@extends('layouts.app')

@php
    $money = fn ($value) => '₹' . number_format((float) $value, 2);
    $photo = $priest['image'] ? (filter_var($priest['image'], FILTER_VALIDATE_URL) ? $priest['image'] : asset($priest['image'])) : null;
    $profileUrl = route('priest.show', ['slug' => $priest['slug']]);
    $firstName = trim(preg_replace('/^(sri|shri|sree|pandit|pt\.?|acharya)\s+/i', '', $priest['name'])) ?: $priest['name'];
    $initials = \App\Services\Priests\PriestProfilePage::initials($priest['name']);

    $value = fn (string $field) => old($field, $prefill[$field] ?? '');
    $requestedDate = (string) request('date', '');
    $requestedTime = (string) request('time', '');

    // Date strip: today and the next days the booking window covers (India time).
    $strip = collect(range(0, $daysAhead - 1))->map(fn ($i) => $today->copy()->addDays($i));

    $states = ['Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Andaman and Nicobar Islands', 'Chandigarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry'];
    $chosenState = $value('state');

    $taxData = $taxes->map(fn ($tax) => ['name' => $tax->name, 'percentage' => (float) $tax->percentage])->values();

    $steps = [
        ['bkStepService', 'Service'],
        ['bkStepDate', 'Date & time'],
        ['bkStepDetails', 'Your details'],
        ['bkStepPay', 'Payment'],
    ];

    $seoTitle = 'Book ' . $priest['name'] . ' Online – Choose a Service & Time | Pooja Go';
    $seoDescription = Str::limit('Book ' . $priest['name'] . ' on Pooja Go: choose a service, pick an open date and time (IST), add your address and pay securely online. Verified Vedic priest.', 158, '…');
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    {{-- A booking step: keep it out of search results; the profile page is the one to index. --}}
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ $profileUrl }}">
@endpush

@section('content')
<div class="bk-page">

    {{-- ============================ Header band ============================ --}}
    <section class="bk-hero position-relative overflow-hidden">
        <div class="container position-relative py-4">

            <div class="d-flex align-items-center gap-3">
                <div class="bk-thumb ratio ratio-1x1 rounded-circle overflow-hidden flex-shrink-0">
                    @if ($photo)
                        <img src="{{ $photo }}" class="w-100 h-100 object-fit-cover pp-rel-img" alt="{{ $priest['name'] }}" width="88" height="88">
                    @else
                        <span class="d-flex align-items-center justify-content-center bk-thumb-empty font-serif">{{ $initials }}</span>
                    @endif
                </div>
                <div class="pd-minw-0">
                    <span class="bk-badge badge rounded-pill text-uppercase mb-2">{{ $priest['title'] }}</span>
                    <h1 class="bk-title font-serif fw-bold mb-1">Book {{ $priest['name'] }}</h1>
                    <div class="bk-meta small d-flex flex-wrap column-gap-3 row-gap-1">
                        <span><i class="bi bi-patch-check me-1" aria-hidden="true"></i>Verified priest</span>
                        @if ($priest['experience'])<span><i class="bi bi-award me-1" aria-hidden="true"></i>{{ $priest['experience'] }}</span>@endif
                        <span class="d-none d-sm-inline"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Secure payment</span>
                    </div>
                </div>
            </div>

            @if ($services->isNotEmpty())
                <ol class="bk-progress list-unstyled d-flex mb-0 mt-4" aria-label="Booking steps">
                    @foreach ($steps as [$anchor, $label])
                        <li class="flex-fill text-center position-relative" data-bk-progress="{{ $anchor }}">
                            <a href="#{{ $anchor }}" class="d-inline-flex flex-column align-items-center gap-1">
                                <span class="bk-progress-dot rounded-circle d-inline-flex align-items-center justify-content-center fw-bold">{{ $loop->iteration }}</span>
                                <span class="bk-progress-label small d-none d-sm-block">{{ $label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            @if ($paymentStatus === 'failed')
                <div class="alert bk-alert-error rounded-4 d-flex gap-2 mb-4" role="alert" data-bk-arrive><i class="bi bi-x-octagon-fill flex-shrink-0" aria-hidden="true"></i><span><strong>Payment failed.</strong> No money was taken for this booking. Please choose your slot again and retry.</span></div>
            @elseif ($paymentStatus === 'pending')
                <div class="alert pd-note rounded-4 d-flex gap-2 mb-4" role="status" data-bk-arrive><i class="bi bi-hourglass-split flex-shrink-0" aria-hidden="true"></i><span><strong>Payment not completed.</strong> If money was debited, we confirm it automatically within a few minutes and email you. Otherwise you can book again below.</span></div>
            @endif

            @if ($assigned && $poojaUrl)
                <div class="alert pd-note rounded-4 d-flex gap-2 mb-4" role="status"><i class="bi bi-person-check-fill flex-shrink-0" aria-hidden="true"></i><span><strong>We chose {{ $priest['name'] }} for you</strong>, the lowest-priced priest who is free at your time. Check the packages and price below before you pay, or <a href="{{ $poojaUrl }}#availability" class="bk-link">choose another priest</a>.</span></div>
            @endif

            @if ($services->isEmpty())
                {{-- No bookable services yet --}}
                <div class="bk-step rounded-4 p-4 p-sm-5 text-center mx-auto pg-mw-720">
                    <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center font-serif fw-bold mb-3"><i class="bi bi-calendar-heart" aria-hidden="true"></i></span>
                    <h2 class="bk-h2 font-serif fw-bold mb-2">Online booking opens soon</h2>
                    <p class="bk-muted mb-4">{{ $firstName }}'s services are being set up. Our team can arrange a booking for you right away.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ route('support.contact') }}" class="btn pg-btn-maroon rounded-pill px-4">Contact us to book</a>
                        <a href="{{ route('priest.index') }}" class="btn pd-btn-soft rounded-pill px-4">See other priests</a>
                    </div>
                </div>
            @else
            <div class="row g-4 g-xl-5 align-items-start">
                <div class="col-12 col-lg-8">
                    <form id="priestBookingForm" method="POST" action="{{ route('priest.booking.store', ['slug' => $priest['slug']]) }}" novalidate
                          data-requested-date="{{ $requestedDate }}" data-requested-time="{{ $requestedTime }}">
                        @csrf
                        <input type="hidden" name="booking_date" value="" data-bk-field="date">
                        <input type="hidden" name="availability_id" value="" data-bk-field="availability">
                        <input type="hidden" name="start_time" value="" data-bk-field="start">
                        <input type="hidden" name="end_time" value="" data-bk-field="end">
                        <script type="application/json" data-bk-data>@json(['slots' => $serviceSlots, 'taxes' => $taxData], JSON_HEX_TAG)</script>

                        {{-- STEP 1: service --}}
                        <section id="bkStepService" data-bk-arrive class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepServiceTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">1</span>
                                <div>
                                    <h2 id="bkStepServiceTitle" class="bk-h2 font-serif fw-bold mb-0">Choose a service</h2>
                                    <p class="small bk-muted mb-0">What would you like {{ $firstName }} to perform?</p>
                                </div>
                            </header>
                            <div class="vstack gap-2" role="radiogroup" aria-labelledby="bkStepServiceTitle">
                                @foreach ($services as $service)
                                    <div>
                                        <input type="radio" class="btn-check" name="service_choice" id="svc{{ $service['id'] }}" value="{{ $service['id'] }}"
                                               data-bk-service data-name="{{ $service['name'] }}" data-price="{{ $service['price'] }}" data-duration="{{ $service['duration_label'] }}"
                                               @checked($selectedService && $selectedService['id'] === $service['id'])>
                                        <label for="svc{{ $service['id'] }}" class="bk-pkg d-flex align-items-center gap-3 w-100 rounded-4 p-3">
                                            <span class="bk-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                                            <span class="flex-grow-1 pd-minw-0">
                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                    <strong class="bk-ink">{{ $service['name'] }}</strong>
                                                    <span class="bk-tag rounded-pill"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service['duration_label'] }}</span>
                                                </span>
                                                @if ($service['description'] !== '')
                                                    <span class="d-block small pp-svc-desc mt-1">{{ Str::limit($service['description'], 140) }}</span>
                                                @endif
                                            </span>
                                            <strong class="bk-price flex-shrink-0 text-end">@if (count($service['packages']) > 1)<span class="small fw-normal bk-muted d-block">From</span>@endif{{ $money($service['price']) }}</strong>
                                        </label>
                                        @if ($service['packages'][0]['id'])
                                            @php $chosen = collect($service['packages'])->firstWhere('id', $selectedPackage) ?? $service['packages'][0]; @endphp
                                            <div class="vstack gap-2 ps-3 ps-sm-5 pt-2 d-none" role="radiogroup" aria-label="Packages for {{ $service['name'] }}" data-bk-packages="{{ $service['id'] }}">
                                                @foreach ($service['packages'] as $package)
                                                    <div>
                                                        <input type="radio" class="btn-check" name="package_choice" id="pkg{{ $package['id'] }}" value="{{ $package['id'] }}"
                                                               data-name="{{ $package['title'] }}" data-price="{{ $package['final'] }}" @if ($chosen['id'] === $package['id']) data-bk-first @endif>
                                                        <label for="pkg{{ $package['id'] }}" class="bk-pkg d-flex align-items-center gap-3 w-100 rounded-4 px-3 py-2">
                                                            <span class="bk-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                                                            <span class="flex-grow-1 pd-minw-0">
                                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                                    <strong class="bk-ink">{{ $package['title'] }}</strong>
                                                                    @if ($package['includes_samagri'])<span class="bk-tag rounded-pill"><i class="bi bi-basket2 me-1" aria-hidden="true"></i>Samagri included</span>@endif
                                                                </span>
                                                                @if ($package['description'] !== '')<span class="d-block small pp-svc-desc mt-1">{{ $package['description'] }}</span>@endif
                                                            </span>
                                                            <span class="text-end flex-shrink-0">
                                                                @if ($package['has_discount'])<span class="d-block small bk-muted text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $money($package['amount']) }}</span>@endif
                                                                <strong class="bk-price">{{ $money($package['final']) }}</strong>
                                                            </span>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        {{-- STEP 2: date & time --}}
                        <section id="bkStepDate" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepDateTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">2</span>
                                <div>
                                    <h2 id="bkStepDateTitle" class="bk-h2 font-serif fw-bold mb-0">Pick a date &amp; time</h2>
                                    <p class="small bk-muted mb-0">Days with a dot have open slots. Times are India time (IST).</p>
                                </div>
                            </header>

                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="bk-label text-uppercase fw-semibold" data-bk-month>{{ $today->format('F Y') }}</span>
                                <span class="small bk-muted" data-bk-open-count></span>
                            </div>
                            <div class="bk-dates d-flex gap-2 overflow-x-auto pb-2 mb-4" role="radiogroup" aria-label="Booking date" data-bk-dates>
                                @foreach ($strip as $day)
                                    <button type="button" role="radio" aria-checked="false"
                                            class="bk-date is-closed flex-shrink-0 rounded-4 d-flex flex-column align-items-center"
                                            data-date="{{ $day->toDateString() }}" data-month="{{ $day->format('F Y') }}" data-label="{{ $day->format('D, d M Y') }}"
                                            aria-label="{{ $day->format('l, d F Y') }}">
                                        <span class="bk-date-dow small">{{ $loop->first ? 'Today' : $day->format('D') }}</span>
                                        <span class="bk-date-day font-serif fw-bold">{{ $day->format('d') }}</span>
                                        <span class="bk-date-mon small">{{ $day->format('M') }}</span>
                                        <span class="bk-date-dot rounded-circle" aria-hidden="true"></span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="bk-label text-uppercase fw-semibold">Available times</span>
                                <span class="small bk-muted" data-bk-date-label></span>
                            </div>
                            <div data-bk-slots aria-live="polite">
                                <div class="bk-empty rounded-4 p-4 text-center small"><i class="bi bi-calendar3 fs-4 d-block mb-2" aria-hidden="true"></i>Choose a date to see the open times.</div>
                            </div>
                        </section>

                        {{-- STEP 3: devotee details --}}
                        <section id="bkStepDetails" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepDetailsTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">3</span>
                                <div>
                                    <h2 id="bkStepDetailsTitle" class="bk-h2 font-serif fw-bold mb-0">Your details</h2>
                                    <p class="small bk-muted mb-0">Where should {{ $firstName }} come, and how do we reach you?</p>
                                </div>
                            </header>
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label for="bkFirstName" class="bk-flabel d-block">First name <span class="text-danger">*</span></label>
                                    <input type="text" id="bkFirstName" name="first_name" class="form-control bk-input" maxlength="100" autocomplete="given-name" required value="{{ $value('first_name') }}">
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="first_name"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="bkLastName" class="bk-flabel d-block">Last name <span class="text-danger">*</span></label>
                                    <input type="text" id="bkLastName" name="last_name" class="form-control bk-input" maxlength="100" autocomplete="family-name" required value="{{ $value('last_name') }}">
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="last_name"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="bkMobile" class="bk-flabel d-block">Mobile number <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bk-input bg-white small">+91</span>
                                        <input type="tel" id="bkMobile" name="mobile" class="form-control bk-input" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" autocomplete="tel-national" required value="{{ $value('mobile') }}">
                                    </div>
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="mobile"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="bkEmail" class="bk-flabel d-block">Email <span class="text-danger">*</span></label>
                                    <input type="email" id="bkEmail" name="email" class="form-control bk-input" maxlength="255" autocomplete="email" required value="{{ $value('email') }}">
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="email"></div>
                                </div>
                                <div class="col-12">
                                    <label for="bkAddress" class="bk-flabel d-block">Address where the ritual will be held <span class="text-danger">*</span></label>
                                    <textarea id="bkAddress" name="address" class="form-control bk-input" rows="2" maxlength="2000" autocomplete="street-address" required placeholder="House no., street, area, landmark">{{ $value('address') }}</textarea>
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="address"></div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label for="bkCity" class="bk-flabel d-block">City <span class="text-danger">*</span></label>
                                    <input type="text" id="bkCity" name="city" class="form-control bk-input" maxlength="100" autocomplete="address-level2" required value="{{ $value('city') }}">
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="city"></div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label for="bkState" class="bk-flabel d-block">State <span class="text-danger">*</span></label>
                                    <select id="bkState" name="state" class="form-select bk-input" autocomplete="address-level1" required>
                                        <option value="" @selected($chosenState === '')>Select state</option>
                                        @foreach ($states as $state)
                                            <option value="{{ $state }}" @selected(strcasecmp($chosenState, $state) === 0)>{{ $state }}</option>
                                        @endforeach
                                    </select>
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="state"></div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label for="bkPincode" class="bk-flabel d-block">PIN code <span class="text-danger">*</span></label>
                                    <input type="text" id="bkPincode" name="pincode" class="form-control bk-input" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" autocomplete="postal-code" required value="{{ $value('pincode') }}">
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="pincode"></div>
                                </div>
                                <div class="col-12">
                                    <label for="bkSankalpam" class="bk-flabel d-block">Sankalpam: names, gotram and nakshatram <span class="fw-normal bk-muted">(optional)</span></label>
                                    <textarea id="bkSankalpam" name="sankalpam" class="form-control bk-input" rows="2" maxlength="500" placeholder="Ravi and Lakshmi, Bharadwaja gotram, Rohini">{{ $value('sankalpam') }}</textarea>
                                    <div class="bk-field-error small mt-1 d-none" data-bk-error="sankalpam"></div>
                                </div>
                            </div>
                        </section>

                        {{-- STEP 4: confirm & pay --}}
                        <section id="bkStepPay" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5" aria-labelledby="bkStepPayTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">4</span>
                                <div>
                                    <h2 id="bkStepPayTitle" class="bk-h2 font-serif fw-bold mb-0">Confirm &amp; pay</h2>
                                    <p class="small bk-muted mb-0">UPI, cards and net banking through PayU.</p>
                                </div>
                            </header>
                            <div class="form-check mb-3">
                                <input class="form-check-input bk-check" type="checkbox" value="1" id="bkTerms" name="terms_accepted" required>
                                <label class="form-check-label small" for="bkTerms">
                                    I agree to the <a href="{{ route('terms') }}" class="bk-link" target="_blank" rel="noopener">terms</a> and the <a href="{{ route('refund') }}" class="bk-link" target="_blank" rel="noopener">cancellation &amp; refund policy</a>.
                                </label>
                                <div class="bk-field-error small mt-1 d-none" data-bk-error="terms_accepted"></div>
                            </div>
                            <div class="bk-secure rounded-4 p-3 small d-flex gap-2 mb-3">
                                <i class="bi bi-shield-lock-fill flex-shrink-0" aria-hidden="true"></i>
                                <span>Your slot is held for 15 minutes while you pay. The booking is confirmed the moment the payment succeeds.</span>
                            </div>
                            <div class="alert bk-alert-error rounded-4 small d-none mb-3" role="alert" data-bk-message></div>
                            <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill d-none d-lg-inline-flex align-items-center justify-content-center gap-2" data-bk-pay>
                                <i class="bi bi-lock-fill" aria-hidden="true"></i> Pay <span data-bk-total-btn>{{ $money(0) }}</span> securely
                            </button>
                        </section>
                    </form>
                </div>

                {{-- Summary --}}
                <aside class="col-12 col-lg-4">
                    <div class="bk-side">
                        <div class="bk-summary rounded-4 overflow-hidden">
                            <div class="bk-summary-head p-3 p-sm-4 d-flex align-items-center gap-3">
                                @if ($photo)
                                    <img src="{{ $photo }}" class="bk-summary-img rounded-circle object-fit-cover flex-shrink-0 pp-rel-img" alt="" width="56" height="56">
                                @else
                                    <span class="bk-summary-img pp-site-initials rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $initials }}</span>
                                @endif
                                <div class="pd-minw-0 lh-sm">
                                    <span class="bk-summary-sub small d-block">Booking summary</span>
                                    <strong class="bk-summary-name font-serif d-block text-truncate">{{ $priest['name'] }}</strong>
                                </div>
                            </div>
                            <div class="p-3 p-sm-4">
                                <dl class="bk-dl small mb-0 vstack gap-2">
                                    <div class="d-flex justify-content-between gap-3"><dt class="fw-normal bk-muted"><i class="bi bi-flower1 me-2" aria-hidden="true"></i>Service</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum="service">—</dd></div>
                                    <div class="d-flex justify-content-between gap-3"><dt class="fw-normal bk-muted"><i class="bi bi-hourglass-split me-2" aria-hidden="true"></i>Duration</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum="duration">—</dd></div>
                                    <div class="d-flex justify-content-between gap-3"><dt class="fw-normal bk-muted"><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>Date</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum="date">Choose a date</dd></div>
                                    <div class="d-flex justify-content-between gap-3"><dt class="fw-normal bk-muted"><i class="bi bi-clock me-2" aria-hidden="true"></i>Time (IST)</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum="time">Choose a time</dd></div>
                                </dl>
                                <div class="bk-divider my-3"></div>
                                <div class="small vstack gap-2">
                                    <div class="d-flex justify-content-between"><span class="bk-muted">Service fee</span><span data-bk-sum="amount">{{ $money(0) }}</span></div>
                                    <div class="vstack gap-2" data-bk-tax-rows></div>
                                </div>
                                <div class="bk-total d-flex align-items-end justify-content-between mt-3 pt-3">
                                    <span class="fw-semibold">Total payable</span>
                                    <strong class="bk-total-value font-serif" data-bk-sum="total">{{ $money(0) }}</strong>
                                </div>
                                <button type="submit" form="priestBookingForm" class="btn pg-btn-maroon btn-lg w-100 rounded-pill mt-3 d-none d-lg-inline-flex align-items-center justify-content-center gap-2" data-bk-pay>
                                    Proceed to Payment <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </button>
                                <ul class="bk-trust list-unstyled rounded-4 p-3 small mt-3 mb-0 vstack gap-2">
                                    <li><i class="bi bi-patch-check me-2" aria-hidden="true"></i>Verified, experienced priest</li>
                                    <li><i class="bi bi-shield-lock me-2" aria-hidden="true"></i>100% secure payment</li>
                                    <li><i class="bi bi-headset me-2" aria-hidden="true"></i><a href="{{ route('support.contact') }}" class="bk-link">Need help? Talk to us</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
            @endif
        </div>
    </section>
</div>

@if ($services->isNotEmpty())
    {{-- Phone and tablet pay bar --}}
    <div class="bk-bar fixed-bottom d-lg-none">
        <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
            <div class="lh-sm">
                <span class="bk-bar-label small d-block">Total payable</span>
                <strong class="bk-bar-total" data-bk-sum="total">{{ $money(0) }}</strong>
            </div>
            <button type="submit" form="priestBookingForm" class="btn pg-btn-gold rounded-pill px-4 position-relative overflow-hidden" data-bk-pay>Pay Securely</button>
        </div>
    </div>
@endif
@endsection

@if ($services->isNotEmpty())
@push('scripts')
<script>
    (function () {
        var form = document.getElementById('priestBookingForm');
        if (!form) return;

        var data = {};
        try { data = JSON.parse(form.querySelector('[data-bk-data]').textContent || '{}'); } catch (e) { data = {}; }
        var slotsByService = data.slots || {};
        var taxes = data.taxes || [];
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var field = function (name) { return form.querySelector('[data-bk-field="' + name + '"]'); };
        var sums = function (name) { return document.querySelectorAll('[data-bk-sum="' + name + '"]'); };
        var setSum = function (name, text) { sums(name).forEach(function (el) { el.textContent = text; }); };
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var money = function (n) { return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };

        var dateButtons = Array.prototype.slice.call(document.querySelectorAll('[data-bk-dates] .bk-date'));
        var slotBox = document.querySelector('[data-bk-slots]');
        var dateLabel = document.querySelector('[data-bk-date-label]');
        var monthLabel = document.querySelector('[data-bk-month]');
        var openCount = document.querySelector('[data-bk-open-count]');
        var message = form.querySelector('[data-bk-message]');
        var payButtons = document.querySelectorAll('[data-bk-pay]');
        var currentSlots = {};
        // "06:30" -> "6:30 AM"
        var label = function (hm) { var h = parseInt(hm.slice(0, 2), 10); return ((h % 12) || 12) + ':' + hm.slice(3, 5) + (h < 12 ? ' AM' : ' PM'); };
        var selectedDate = '';

        var serviceRadio = function () { return form.querySelector('[data-bk-service]:checked'); };

        // ---------- Packages of the chosen service ----------
        var packageRadio = function () { return form.querySelector('[name="package_choice"]:checked'); };
        var usePackages = function () {
            var service = serviceRadio();
            form.querySelectorAll('[data-bk-packages]').forEach(function (box) {
                var on = !!service && box.getAttribute('data-bk-packages') === service.value;
                box.classList.toggle('d-none', !on);
                box.querySelectorAll('input').forEach(function (input) {
                    input.disabled = !on;
                    if (!on) input.checked = false;
                });
                if (on && !box.querySelector('input:checked')) box.querySelector('[data-bk-first]').checked = true;
            });
        };
        form.querySelectorAll('[name="package_choice"]').forEach(function (radio) {
            radio.addEventListener('change', function () { updatePrice(); hideMessage(); });
        });

        // ---------- Price summary ----------
        var updatePrice = function () {
            var radio = serviceRadio();
            var chosen = packageRadio();
            var price = radio ? parseFloat((chosen || radio).getAttribute('data-price')) || 0 : 0;
            var rows = document.querySelector('[data-bk-tax-rows]');
            var taxTotal = 0;
            rows.innerHTML = '';
            taxes.forEach(function (tax) {
                var amount = round2(price * (parseFloat(tax.percentage) || 0) / 100);
                taxTotal += amount;
                rows.insertAdjacentHTML('beforeend', '<div class="d-flex justify-content-between"><span class="bk-muted">' + esc(tax.name) + ' (' + esc(tax.percentage) + '%)</span><span>' + money(amount) + '</span></div>');
            });
            var total = round2(price + round2(taxTotal));
            setSum('service', radio ? radio.getAttribute('data-name') + (chosen ? ' – ' + chosen.getAttribute('data-name') : '') : '—');
            setSum('duration', radio ? radio.getAttribute('data-duration') : '—');
            setSum('amount', money(price));
            setSum('total', money(total));
            document.querySelectorAll('[data-bk-total-btn]').forEach(function (el) { el.textContent = money(total); });
        };

        // ---------- Slots ----------
        var clearTime = function () {
            ['availability', 'start', 'end'].forEach(function (n) { field(n).value = ''; });
            setSum('time', 'Choose a time');
        };

        var renderSlots = function () {
            var list = (currentSlots[selectedDate] || []).map(function (s) {
                var hour = parseInt(s[1].slice(0, 2), 10);
                return { id: s[0], start: s[1] + ':00', end: s[2] + ':00', startLabel: label(s[1]), endLabel: label(s[2]), period: hour < 12 ? 'Morning' : (hour < 17 ? 'Afternoon' : 'Evening') };
            });
            clearTime();
            if (!selectedDate) {
                slotBox.innerHTML = '<div class="bk-empty rounded-4 p-4 text-center small"><i class="bi bi-calendar3 fs-4 d-block mb-2" aria-hidden="true"></i>Choose a date to see the open times.</div>';
                return;
            }
            if (!list.length) {
                slotBox.innerHTML = '<div class="bk-empty rounded-4 p-4 text-center small"><i class="bi bi-calendar-x fs-4 d-block mb-2" aria-hidden="true"></i>No open times on this date. Please pick a date with a dot.</div>';
                return;
            }
            var icons = { Morning: 'bi-sunrise', Afternoon: 'bi-sun', Evening: 'bi-sunset' };
            var html = '';
            ['Morning', 'Afternoon', 'Evening'].forEach(function (period) {
                var group = list.filter(function (s) { return s.period === period; });
                if (!group.length) return;
                html += '<div class="mb-3"><div class="bk-period small fw-semibold mb-2"><i class="bi ' + icons[period] + ' me-1" aria-hidden="true"></i>' + period + '</div><div class="row row-cols-2 row-cols-sm-3 row-cols-xl-4 g-2">';
                group.forEach(function (s, i) {
                    var id = 'slot' + selectedDate.replace(/-/g, '') + s.start.replace(/:/g, '');
                    html += '<div class="col"><input type="radio" class="btn-check" name="bk_slot" id="' + id + '" data-bk-slot="' + esc(s.id) + '|' + esc(s.start) + '|' + esc(s.end) + '" data-label="' + esc(s.startLabel + ' - ' + s.endLabel) + '">'
                        + '<label for="' + id + '" class="bk-slot w-100 rounded-3 text-center"><strong class="d-block">' + esc(s.startLabel) + '</strong><span class="small bk-slot-sub">to ' + esc(s.endLabel) + '</span></label></div>';
                });
                html += '</div></div>';
            });
            slotBox.innerHTML = html;
        };

        slotBox.addEventListener('change', function (e) {
            var input = e.target.closest('[data-bk-slot]');
            if (!input) return;
            var parts = input.getAttribute('data-bk-slot').split('|');
            field('availability').value = parts[0];
            field('start').value = parts[1];
            field('end').value = parts[2];
            setSum('time', input.getAttribute('data-label'));
            hideMessage();
        });

        var selectDate = function (date, scroll) {
            selectedDate = date;
            field('date').value = date;
            dateButtons.forEach(function (b) {
                var on = b.getAttribute('data-date') === date;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-checked', on ? 'true' : 'false');
                if (on) {
                    if (monthLabel) monthLabel.textContent = b.getAttribute('data-month');
                    if (dateLabel) dateLabel.textContent = b.getAttribute('data-label');
                    setSum('date', b.getAttribute('data-label'));
                    if (scroll) {
                        // Centre the chosen day inside the date strip only; never move the page itself.
                        var strip = b.parentElement;
                        strip.scrollTo({ left: Math.max(0, b.offsetLeft - strip.offsetLeft - (strip.clientWidth - b.offsetWidth) / 2), behavior: 'auto' });
                    }
                }
            });
            renderSlots();
        };

        dateButtons.forEach(function (b) {
            b.addEventListener('click', function () { selectDate(b.getAttribute('data-date'), false); hideMessage(); });
        });

        var useService = function (preferredDate) {
            var radio = serviceRadio();
            usePackages();
            currentSlots = radio ? (slotsByService[radio.value] || {}) : {};
            var open = {};
            Object.keys(currentSlots).forEach(function (d) { if (currentSlots[d] && currentSlots[d].length) open[d] = true; });
            var openDays = 0;
            dateButtons.forEach(function (b) {
                var isOpen = !!open[b.getAttribute('data-date')];
                if (isOpen) openDays++;
                b.classList.toggle('is-open', isOpen);
                b.classList.toggle('is-closed', !isOpen);
                b.setAttribute('aria-label', b.getAttribute('data-label') + (isOpen ? ', times open' : ', no open times'));
            });
            if (openCount) openCount.textContent = openDays ? openDays + ' open ' + (openDays === 1 ? 'day' : 'days') : 'No open days';
            var keep = preferredDate && open[preferredDate] ? preferredDate : (selectedDate && open[selectedDate] ? selectedDate : '');
            var first = dateButtons.filter(function (b) { return open[b.getAttribute('data-date')]; })[0];
            selectDate(keep || (first ? first.getAttribute('data-date') : ''), true);
            if (!keep && !first) { setSum('date', 'No open dates'); }
            updatePrice();
        };

        form.querySelectorAll('[data-bk-service]').forEach(function (radio) {
            radio.addEventListener('change', function () { if (radio.checked) { useService(null); hideMessage(); } });
        });

        // ---------- Progress dots follow the step in view ----------
        var progress = document.querySelectorAll('[data-bk-progress]');
        if (progress.length && 'IntersectionObserver' in window) {
            var order = Array.prototype.map.call(progress, function (li) { return li.getAttribute('data-bk-progress'); });
            var stepSpy = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var index = order.indexOf(entry.target.id);
                    progress.forEach(function (li, i) {
                        li.classList.toggle('is-done', i < index);
                        li.classList.toggle('is-current', i === index);
                    });
                });
            }, { rootMargin: '-40% 0px -55% 0px' });
            order.forEach(function (id) { var el = document.getElementById(id); if (el) stepSpy.observe(el); });
        }

        // ---------- Validation + payment ----------
        var showMessage = function (text, target) {
            message.textContent = text;
            message.classList.remove('d-none');
            var scrollTo = target || message;
            scrollTo.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        };
        var hideMessage = function () { message.classList.add('d-none'); };
        var fieldError = function (name, text) {
            var box = form.querySelector('[data-bk-error="' + name + '"]');
            var input = form.querySelector('[name="' + name + '"]');
            if (box) { box.textContent = text || ''; box.classList.toggle('d-none', !text); }
            if (input) input.classList.toggle('is-invalid', !!text);
        };
        form.addEventListener('input', function (e) { if (e.target.name) fieldError(e.target.name, ''); });
        form.addEventListener('change', function (e) { if (e.target.name) fieldError(e.target.name, ''); });

        var checks = [
            ['first_name', function (v) { return v ? '' : 'Please enter your first name.'; }],
            ['last_name', function (v) { return v ? '' : 'Please enter your last name.'; }],
            ['mobile', function (v) { return /^[6-9][0-9]{9}$/.test(v) ? '' : 'Please enter a valid 10-digit mobile number.'; }],
            ['email', function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Please enter a valid email address.'; }],
            ['address', function (v) { return v ? '' : 'Please enter the address.'; }],
            ['city', function (v) { return v ? '' : 'Please enter the city.'; }],
            ['state', function (v) { return v ? '' : 'Please select the state.'; }],
            ['pincode', function (v) { return /^[1-9][0-9]{5}$/.test(v) ? '' : 'Please enter a valid 6-digit PIN code.'; }]
        ];

        var validate = function () {
            if (!serviceRadio()) { showMessage('Please choose a service.', document.getElementById('bkStepService')); return false; }
            if (!field('date').value) { showMessage('Please choose a date with open times.', document.getElementById('bkStepDate')); return false; }
            if (!field('start').value) { showMessage('Please choose a time slot.', document.getElementById('bkStepDate')); return false; }
            var firstBad = null;
            checks.forEach(function (c) {
                var input = form.querySelector('[name="' + c[0] + '"]');
                var error = c[1]((input.value || '').trim());
                fieldError(c[0], error);
                if (error && !firstBad) firstBad = input;
            });
            if (firstBad) { firstBad.focus({ preventScroll: true }); firstBad.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' }); return false; }
            var terms = document.getElementById('bkTerms');
            if (!terms.checked) { fieldError('terms_accepted', 'Please accept the terms to continue.'); terms.focus({ preventScroll: true }); terms.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' }); return false; }
            return true;
        };

        // Posts the signed PayU form the server returned; PayU then sends the devotee back to us.
        var submitToPayu = function (payu) {
            if (!payu || !payu.action || !payu.fields) throw new Error('Could not open the payment page. Please try again.');
            var payForm = document.createElement('form');
            payForm.method = 'POST';
            payForm.action = payu.action;
            payForm.className = 'd-none';
            Object.keys(payu.fields).forEach(function (name) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = payu.fields[name];
                payForm.appendChild(input);
            });
            document.body.appendChild(payForm);
            payForm.submit();
        };

        var busy = false;
        var setBusy = function (on) {
            busy = on;
            payButtons.forEach(function (b) {
                b.disabled = on;
                if (on) { b.setAttribute('data-label', b.innerHTML); b.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Please wait…'; }
                else if (b.getAttribute('data-label')) { b.innerHTML = b.getAttribute('data-label'); }
            });
        };

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (busy) return;
            hideMessage();
            if (!validate()) return;
            setBusy(true);

            fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(form)
            }).then(function (res) {
                return res.json().catch(function () { return { message: 'Something went wrong (' + res.status + '). Please try again.' }; }).then(function (body) { return { ok: res.ok, status: res.status, body: body }; });
            }).then(function (result) {
                if (result.status === 419) throw new Error('Your session expired. Please refresh the page and try again.');
                if (!result.ok || !result.body.success) {
                    var errors = result.body.errors || {};
                    Object.keys(errors).forEach(function (name) { fieldError(name, errors[name][0]); });
                    var slotError = errors.start_time || errors.availability_id || errors.booking_date;
                    if (slotError) {
                        // The slot was just taken or has passed: take it off the list so they choose again.
                        var gone = field('start').value.slice(0, 5);
                        if (currentSlots[selectedDate]) currentSlots[selectedDate] = currentSlots[selectedDate].filter(function (s) { return s[1] !== gone; });
                        useService(selectedDate);
                        throw new Error(slotError[0]);
                    }
                    throw new Error((Object.values(errors)[0] || [])[0] || result.body.message || 'Unable to create your booking. Please try again.');
                }
                submitToPayu(result.body.payu);
            }).catch(function (error) {
                setBusy(false);
                showMessage(error.message || 'Something went wrong. Please try again.');
            });
        });

        // Coming back from PayU with the Back button restores this page from cache: re-enable Pay.
        window.addEventListener('pageshow', function (e) { if (e.persisted) setBusy(false); });

        // ---------- Start ----------
        useService(form.getAttribute('data-requested-date'));
        var wantedTime = form.getAttribute('data-requested-time');
        if (/^\d{2}:\d{2}$/.test(wantedTime) && selectedDate === form.getAttribute('data-requested-date')) {
            var wantedSlot = document.getElementById('slot' + selectedDate.replace(/-/g, '') + wantedTime.replace(':', '') + '00');
            if (wantedSlot) { wantedSlot.checked = true; wantedSlot.dispatchEvent(new Event('change', { bubbles: true })); }
        }

        // ---------- Arrival: glide to step 1 (or the payment message), just below the sticky header ----------
        var arrive = function () {
            if (location.hash || window.scrollY > 40) return;
            var target = document.querySelector('[data-bk-arrive]');
            var header = document.getElementById('pgHeader');
            if (!target) return;
            // The header shrinks once the page scrolls; let it settle first so the gap is measured right.
            if (header) header.classList.add('is-scrolled');
            setTimeout(function () {
                var offset = (header ? header.offsetHeight : 0) + 24;
                window.scrollTo({ top: Math.max(0, target.getBoundingClientRect().top + window.scrollY - offset), behavior: reduceMotion ? 'auto' : 'smooth' });
            }, 350);
        };
        if (document.readyState === 'complete') arrive(); else window.addEventListener('load', arrive, { once: true });
    })();
</script>
@endpush
@endif
