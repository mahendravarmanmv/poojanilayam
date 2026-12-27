@extends('layouts.app')

@php
    use App\Models\PoojaPricing;
    use Carbon\Carbon;

    $customer = auth()->user();
    $sym = $currencySymbol ?? '₹';
    $money = fn ($value) => $sym . number_format((float) $value, 2);
    $poojaUrl = route('pooja.show', ['slug' => $pooja->slug]);
    $category = $pooja->category?->name ?? 'Pooja';
    $duration = $pooja->duration_minutes
        ? ($pooja->duration_minutes >= 60
            ? intdiv($pooja->duration_minutes, 60) . ' ' . Str::plural('hr', intdiv($pooja->duration_minutes, 60)) . ($pooja->duration_minutes % 60 ? ' ' . $pooja->duration_minutes % 60 . ' mins' : '')
            : $pooja->duration_minutes . ' mins')
        : null;

    $pricingTiers = collect($pricingTiers ?? [])->values();
    $chosenPricingId = (string) old('pooja_pricing_id', $selectedPricing?->id);
    $chosenPricing = $pricingTiers->first(fn ($p) => (string) $p->id === $chosenPricingId) ?? $selectedPricing;
    $payable = fn ($p) => max(0, (float) $p->amount - (float) $p->discount_amount);
    $lowestPrice = $pricingTiers->isNotEmpty() ? $pricingTiers->map($payable)->min() : null;

    $selectedDate = $date->toDateString();
    $selectedSlotId = (string) old('booking_slot_id');
    $periodOf = fn ($time) => ($h = (int) substr((string) $time, 0, 2)) < 12 ? 'Morning' : ($h < 17 ? 'Afternoon' : 'Evening');
    $periodIcon = ['Morning' => 'bi-sunrise', 'Afternoon' => 'bi-sun', 'Evening' => 'bi-sunset'];
    $slotsByPeriod = collect($slots ?? [])->groupBy(fn ($slot) => $periodOf($slot->start_time));

    // Date strip: the next 30 days (longer if the chosen date is further away).
    $openDates = array_flip($availableDates ?? []);
    $stripDays = max(30, $today->diffInDays($date) + 1);
    $strip = collect(range(0, (int) $stripDays - 1))->map(fn ($i) => $today->copy()->addDays($i));
    $nextOpen = collect($availableDates)->first(fn ($d) => $d > $selectedDate);

    $addonOptions = collect($extras ?? [])->flatMap(fn ($extra) => $extra->options->map(fn ($option) => [
        'id' => $option->id,
        'group' => $extra->name,
        'name' => $option->name,
        'description' => $option->description,
        'price' => (float) $option->price,
    ]))->values();
    $oldExtras = collect(old('extras', []))->keyBy(fn ($row) => (string) ($row['pooja_extra_option_id'] ?? ''));

    $purposes = ['Health' => 'bi-heart-pulse', 'Prosperity' => 'bi-graph-up-arrow', 'Marriage' => 'bi-heart', 'Education' => 'bi-mortarboard', 'Birthday' => 'bi-cake2', 'Peace' => 'bi-flower1'];
    $nakshatrams = ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purva Phalguni', 'Uttara Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'Purva Ashadha', 'Uttara Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'Purva Bhadrapada', 'Uttara Bhadrapada', 'Revati'];

    $taxData = collect($poojaTaxes ?? [])->map(fn ($tax) => ['name' => $tax->name, 'percentage' => (float) $tax->percentage])->values();

    // Step numbers (the add-ons step only shows when this pooja has add-ons).
    $steps = array_values(array_filter([
        ['bkStepDate', 'Date & time'],
        ['bkStepPriest', 'Priest'],
        ['bkStepPackage', 'Package'],
        ['bkStepDevotee', 'Sankalpam'],
        $addonOptions->isNotEmpty() ? ['bkStepAddons', 'Add-ons'] : null,
        ['bkStepPay', 'Payment'],
    ]));
    $stepNo = array_flip(array_column($steps, 0));
@endphp

@section('title', 'Book ' . $pooja->name . ' Online – Choose Date & Muhurtham | Pooja Go')
@section('meta_description', Str::limit('Book ' . $pooja->name . ' online: pick a date and muhurtham, choose a package, add sankalpam details and pay securely. Performed by verified Vedic priests.', 158, '…'))

@push('head')
    {{-- Booking needs a login: keep it out of search results, the details page is the one to index. --}}
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ $poojaUrl }}">
@endpush

@section('content')
<div class="bk-page">

    {{-- ============================ Header band ============================ --}}
    <section class="bk-hero position-relative overflow-hidden">
        <div class="container position-relative py-4">

            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bk-thumb ratio ratio-1x1 rounded-4 overflow-hidden flex-shrink-0">
                            @if ($poojaImage)
                                <img src="{{ $poojaImage }}" class="w-100 h-100 object-fit-cover" alt="{{ $pooja->name }}" width="88" height="88">
                            @else
                                <span class="d-flex align-items-center justify-content-center bk-thumb-empty"><i class="bi bi-flower1" aria-hidden="true"></i></span>
                            @endif
                        </div>
                        <div class="pd-minw-0">
                            <span class="bk-badge badge rounded-pill text-uppercase mb-2">{{ $category }}</span>
                            <h1 class="bk-title font-serif fw-bold mb-1">Book {{ $pooja->name }}</h1>
                            <div class="bk-meta small d-flex flex-wrap column-gap-3 row-gap-1">
                                @if ($duration)<span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $duration }}</span>@endif
                                <span><i class="bi bi-patch-check me-1" aria-hidden="true"></i>Verified Vedic priests</span>
                                <span class="d-none d-sm-inline"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Secure payment</span>
                            </div>
                        </div>
                    </div>
                </div>
                @if ($lowestPrice !== null)
                    <div class="col-12 col-md-4 text-md-end d-none d-md-block">
                        <span class="bk-from small d-block">{{ $pricingTiers->count() > 1 ? 'Packages from' : 'Price' }}</span>
                        <span class="bk-from-price font-serif fw-bold">{{ $money($lowestPrice) }}</span>
                    </div>
                @endif
            </div>

            {{-- Progress --}}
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
        </div>
    </section>

    {{-- ============================ Form + summary ============================ --}}
    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4 g-xl-5">

                <div class="col-12 col-lg-8">
                    <form id="bookingForm" method="POST" action="{{ route('pooja.book.store', ['slug' => $pooja->slug]) }}" novalidate
                          data-slots-url="{{ route('pooja.book.slots', ['slug' => $pooja->slug]) }}"
                          data-priests-url="{{ route('pooja.book.priests', ['slug' => $pooja->slug]) }}" data-picked-priest="{{ (int) old('priest_id') ?: '' }}"
                          data-currency-symbol="{{ $sym }}" data-selected-slot-id="{{ $selectedSlotId }}">
                        @csrf
                        <input type="hidden" name="currency_code" value="{{ $currencyCode ?? 'INR' }}">

                        @if (session('error'))
                            <div class="alert bk-alert-error rounded-4 d-flex gap-2 mb-4" role="alert"><i class="bi bi-exclamation-circle-fill flex-shrink-0" aria-hidden="true"></i><span>{{ session('error') }}</span></div>
                        @endif
                        @if ($errors->any())
                            <div class="alert bk-alert-error rounded-4 mb-4" role="alert">
                                <strong class="d-block mb-1"><i class="bi bi-exclamation-circle-fill me-1" aria-hidden="true"></i>Please check the following:</strong>
                                <ul class="mb-0 small ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif

                        {{-- STEP: date & time --}}
                        <section id="bkStepDate" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepDateTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepDate'] + 1 }}</span>
                                <div>
                                    <h2 id="bkStepDateTitle" class="bk-h2 font-serif fw-bold mb-0">Choose date &amp; muhurtham</h2>
                                    <p class="small bk-muted mb-0">Days marked with a dot have open slots.</p>
                                </div>
                            </header>

                            <input type="hidden" name="booking_date" id="bookingDate" value="{{ $selectedDate }}">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="bk-label text-uppercase fw-semibold" id="bkMonth">{{ $date->format('F Y') }}</span>
                                <div class="d-flex align-items-center gap-2">
                                    <label for="bkOtherDate" class="visually-hidden">Pick another date</label>
                                    <input type="date" id="bkOtherDate" class="form-control form-control-sm bk-input bk-other-date"
                                           min="{{ $today->toDateString() }}" max="{{ $today->copy()->addYear()->toDateString() }}" value="{{ $selectedDate }}" title="Pick another date">
                                </div>
                            </div>
                            <div class="bk-dates d-flex gap-2 overflow-x-auto pb-2 mb-4" role="radiogroup" aria-label="Booking date" data-bk-dates>
                                @foreach ($strip as $day)
                                    @php $iso = $day->toDateString(); $open = isset($openDates[$iso]); @endphp
                                    <button type="button" role="radio" aria-checked="{{ $iso === $selectedDate ? 'true' : 'false' }}"
                                            class="bk-date flex-shrink-0 rounded-4 d-flex flex-column align-items-center {{ $iso === $selectedDate ? 'is-active' : '' }} {{ $open ? 'is-open' : 'is-closed' }}"
                                            data-date="{{ $iso }}" data-month="{{ $day->format('F Y') }}"
                                            aria-label="{{ $day->format('l, d F Y') }}{{ $open ? ', slots open' : ', no slots' }}">
                                        <span class="bk-date-dow small">{{ $day->isToday() ? 'Today' : $day->format('D') }}</span>
                                        <span class="bk-date-day font-serif fw-bold">{{ $day->format('d') }}</span>
                                        <span class="bk-date-mon small">{{ $day->format('M') }}</span>
                                        <span class="bk-date-dot rounded-circle" aria-hidden="true"></span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="bk-label text-uppercase fw-semibold">Available slots</span>
                                <span class="small bk-muted" data-bk-date-label>{{ $date->format('D, d M Y') }}</span>
                            </div>
                            <div data-bk-slots aria-live="polite">
                                @forelse ($slotsByPeriod as $period => $periodSlots)
                                    <div class="mb-3">
                                        <div class="bk-period small fw-semibold mb-2"><i class="bi {{ $periodIcon[$period] }} me-1" aria-hidden="true"></i>{{ $period }}</div>
                                        <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-4 g-2">
                                            @foreach ($periodSlots as $slot)
                                                @php $left = (int) $slot->remaining_capacity; @endphp
                                                <div class="col">
                                                    <input type="radio" class="btn-check" name="booking_slot_id" id="slot{{ $slot->id }}" value="{{ $slot->id }}"
                                                           data-bk-slot data-label="{{ Carbon::parse($slot->start_time)->format('h:i A') }}" @checked($selectedSlotId === (string) $slot->id)>
                                                    <label for="slot{{ $slot->id }}" class="bk-slot w-100 rounded-3 text-center">
                                                        <strong class="d-block">{{ Carbon::parse($slot->start_time)->format('h:i A') }}</strong>
                                                        <span class="small bk-slot-sub">to {{ Carbon::parse($slot->end_time)->format('h:i A') }}</span>
                                                        @if ($left <= 2)<span class="bk-slot-left d-block small fw-semibold">Only {{ $left }} left</span>@endif
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @empty
                                    <div class="bk-empty rounded-4 p-3 text-center small">
                                        <i class="bi bi-calendar-x d-block fs-4 mb-1" aria-hidden="true"></i>
                                        No open slots on this date.
                                        @if ($nextOpen)
                                            <button type="button" class="btn btn-link bk-link p-0 align-baseline small" data-bk-goto="{{ $nextOpen }}">Next available: {{ Carbon::parse($nextOpen)->format('D, d M') }}</button>
                                        @else
                                            Please <a href="{{ route('support.contact') }}" class="bk-link">contact us</a> to book a date.
                                        @endif
                                    </div>
                                @endforelse
                            </div>
                            <div class="bk-field-error small mt-2 d-none" data-bk-error="slot"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Please choose a time slot.</div>
                        </section>

                        {{-- STEP: priest (optional) --}}
                        <section id="bkStepPriest" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepPriestTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepPriest'] + 1 }}</span>
                                <div>
                                    <h2 id="bkStepPriestTitle" class="bk-h2 font-serif fw-bold mb-0">Choose your priest <span class="bk-muted fs-6 fw-normal">(optional)</span></h2>
                                    <p class="small bk-muted mb-0">The price stays the same whichever priest you choose.</p>
                                </div>
                            </header>
                            <div class="mb-2">
                                <input type="radio" class="btn-check" name="priest_id" id="priestAny" value="" data-bk-priest data-name="We choose for you" checked>
                                <label for="priestAny" class="bk-pkg d-flex align-items-center gap-3 w-100 rounded-4 p-3">
                                    <span class="bk-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                                    <span class="lh-sm"><strong class="d-block bk-ink">Choose a priest for me</strong><span class="d-block small bk-muted mt-1">We assign a verified priest who performs this pooja and is free at your time.</span></span>
                                </label>
                            </div>
                            <div class="bk-field-error small my-2 d-none" role="status" data-bk-priest-note></div>
                            <div data-bk-priests aria-live="polite"><p class="small bk-muted mb-0">Choose a time slot above to see the priests who perform this pooja and are free then.</p></div>
                        </section>

                        {{-- STEP: package --}}
                        <section id="bkStepPackage" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepPackageTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepPackage'] + 1 }}</span>
                                <div>
                                    <h2 id="bkStepPackageTitle" class="bk-h2 font-serif fw-bold mb-0">Choose your package</h2>
                                    <p class="small bk-muted mb-0">All packages include the sankalpam in your name.</p>
                                </div>
                            </header>
                            @if ($pricingTiers->isNotEmpty())
                                <div class="vstack gap-2">
                                    @foreach ($pricingTiers as $pricing)
                                        @php $regular = (float) $pricing->amount; $final = $payable($pricing); $hasOff = $final < $regular; @endphp
                                        <div>
                                            <input type="radio" class="btn-check" name="pooja_pricing_id" id="pricing{{ $pricing->id }}" value="{{ $pricing->id }}"
                                                   data-bk-pricing data-price="{{ number_format($final, 2, '.', '') }}" data-regular="{{ number_format($regular, 2, '.', '') }}"
                                                   data-title="{{ PoojaPricing::titleFor($pricing->pricing_type) }}" @checked((string) $pricing->id === (string) $chosenPricing?->id)>
                                            <label for="pricing{{ $pricing->id }}" class="bk-pkg d-flex align-items-center gap-3 w-100 rounded-4 p-3">
                                                <span class="bk-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                                                <span class="flex-grow-1 pd-minw-0 lh-sm">
                                                    <span class="d-flex flex-wrap align-items-center gap-2">
                                                        <strong class="bk-ink">{{ PoojaPricing::titleFor($pricing->pricing_type) }}</strong>
                                                        @if ($pricing->includes_samagri)
                                                            <span class="bk-tag rounded-pill"><i class="bi bi-basket2 me-1" aria-hidden="true"></i>Samagri included</span>
                                                        @endif
                                                        @if ($hasOff)<span class="bk-off rounded-pill">{{ (int) round(($regular - $final) / $regular * 100) }}% OFF</span>@endif
                                                    </span>
                                                    @if ($pricing->description)<span class="d-block small bk-muted mt-1">{{ $pricing->description }}</span>@endif
                                                </span>
                                                <span class="text-end flex-shrink-0 lh-sm">
                                                    <strong class="bk-price d-block">{{ $money($final) }}</strong>
                                                    @if ($hasOff)<span class="small bk-was text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $money($regular) }}</span>@endif
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="bk-empty rounded-4 p-3 small mb-0">No packages are open for this pooja right now. Please <a href="{{ route('support.contact') }}" class="bk-link">contact us</a> to book it.</div>
                            @endif
                        </section>

                        {{-- STEP: devotee & sankalpam --}}
                        <section id="bkStepDevotee" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepDevoteeTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepDevotee'] + 1 }}</span>
                                <div>
                                    <h2 id="bkStepDevoteeTitle" class="bk-h2 font-serif fw-bold mb-0">Devotee &amp; sankalpam</h2>
                                    <p class="small bk-muted mb-0">The priest chants these details in the sankalpam.</p>
                                </div>
                            </header>

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="devoteeName" class="form-label bk-flabel">Yajamana / devotee name <span class="text-danger">*</span></label>
                                    <input type="text" id="devoteeName" name="devotee_name" maxlength="200" autocomplete="name" required
                                           value="{{ old('devotee_name', $customer->name) }}" class="form-control bk-input @error('devotee_name') is-invalid @enderror" placeholder="Full name">
                                    <div class="invalid-feedback">@error('devotee_name'){{ $message }}@else Please enter the devotee's name.@enderror</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="devoteePhone" class="form-label bk-flabel">Mobile number <span class="text-danger">*</span></label>
                                    <input type="tel" id="devoteePhone" name="devotee_phone" maxlength="20" autocomplete="tel" inputmode="tel" required pattern="\+?[0-9][0-9\s\-]{8,17}"
                                           value="{{ old('devotee_phone', $customer->mobile) }}" class="form-control bk-input @error('devotee_phone') is-invalid @enderror" placeholder="10-digit mobile number">
                                    <div class="invalid-feedback">@error('devotee_phone'){{ $message }}@else Please enter a valid mobile number.@enderror</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="devoteeEmail" class="form-label bk-flabel">Email <span class="text-danger">*</span></label>
                                    <input type="email" id="devoteeEmail" name="devotee_email" maxlength="255" autocomplete="email" required
                                           value="{{ old('devotee_email', $customer->email) }}" class="form-control bk-input @error('devotee_email') is-invalid @enderror" placeholder="you@example.com">
                                    <div class="invalid-feedback">@error('devotee_email'){{ $message }}@else Please enter a valid email.@enderror</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="devoteeDob" class="form-label bk-flabel">Date of birth <span class="bk-muted fw-normal">(optional)</span></label>
                                    <input type="date" id="devoteeDob" name="devotee_dob" max="{{ $today->toDateString() }}" value="{{ old('devotee_dob') }}" class="form-control bk-input @error('devotee_dob') is-invalid @enderror">
                                    @error('devotee_dob')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="gotram" class="form-label bk-flabel">Gotram <span class="bk-muted fw-normal">(optional)</span></label>
                                    <input type="text" id="gotram" name="sankalpam[gotram]" maxlength="150" value="{{ old('sankalpam.gotram') }}" class="form-control bk-input" placeholder="e.g. Kasyapa, Bharadwaja">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="nakshatram" class="form-label bk-flabel">Nakshatram <span class="bk-muted fw-normal">(optional)</span></label>
                                    <select id="nakshatram" name="sankalpam[nakshatram]" class="form-select bk-input">
                                        <option value="">Select nakshatram</option>
                                        @foreach ($nakshatrams as $nak)
                                            <option value="{{ $nak }}" @selected(old('sankalpam.nakshatram') === $nak)>{{ $nak }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="language" class="form-label bk-flabel">Preferred language</label>
                                    <select id="language" name="sankalpam[language_id]" class="form-select bk-input">
                                        <option value="">Any language</option>
                                        @foreach ($languages as $language)
                                            <option value="{{ $language->id }}" @selected((string) old('sankalpam.language_id') === (string) $language->id)>{{ $language->name }}{{ $language->native_name && $language->native_name !== $language->name ? ' · ' . $language->native_name : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="bookingAddress" class="form-label bk-flabel">Prasadam address <span class="bk-muted fw-normal">(optional)</span></label>
                                    <select id="bookingAddress" name="address_id" class="form-select bk-input">
                                        <option value="">No delivery needed</option>
                                        @foreach ($addresses as $address)
                                            <option value="{{ $address->id }}" @selected((string) old('address_id', $addresses->firstWhere('is_default', true)?->id) === (string) $address->id)>
                                                {{ $address->recipient_name ?: $address->address_line_1 }} – {{ $address->city?->name ?? $address->city }} {{ $address->postal_code }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($addresses->isEmpty())<div class="form-text small"><a href="{{ route('dashboard.addresses') }}" class="bk-link">Add an address</a> to receive prasadam.</div>@endif
                                </div>
                            </div>

                            @if ($familyMembers->isNotEmpty())
                                <div class="bk-divider my-4"></div>
                                <span class="bk-label text-uppercase fw-semibold d-block mb-1">Family members in the sankalpam</span>
                                <p class="small bk-muted mb-3">Their names are chanted with yours.</p>
                                <div class="row row-cols-1 row-cols-sm-2 g-2">
                                    @php $pickedMembers = collect(old('sankalpam.members', []))->pluck('family_member_id')->filter()->map(fn ($id) => (string) $id)->all(); @endphp
                                    @foreach ($familyMembers as $memberIndex => $member)
                                        @php $isPicked = in_array((string) $member->id, $pickedMembers, true); $memberName = trim($member->first_name . ' ' . $member->last_name); @endphp
                                        <div class="col" data-bk-member>
                                            <input class="btn-check" type="checkbox" id="family{{ $member->id }}" name="sankalpam[members][{{ $memberIndex }}][family_member_id]" value="{{ $member->id }}" @checked($isPicked) data-bk-member-check>
                                            <label for="family{{ $member->id }}" class="bk-chip-card d-flex align-items-center gap-2 w-100 rounded-3 px-3 py-2">
                                                <i class="bi bi-person-check bk-chip-icon" aria-hidden="true"></i>
                                                <span class="lh-sm"><strong class="d-block bk-ink small">{{ $memberName }}</strong>@if ($member->relation?->name)<span class="small bk-muted">{{ $member->relation->name }}</span>@endif</span>
                                            </label>
                                            <input type="hidden" name="sankalpam[members][{{ $memberIndex }}][name]" value="{{ $memberName }}" @disabled(! $isPicked) data-bk-member-field>
                                            <input type="hidden" name="sankalpam[members][{{ $memberIndex }}][relationship]" value="{{ $member->relation?->name ?? '' }}" @disabled(! $isPicked) data-bk-member-field>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="bk-divider my-4"></div>
                            <span class="bk-label text-uppercase fw-semibold d-block mb-2">Purpose of the pooja <span class="bk-muted fw-normal text-lowercase">(optional)</span></span>
                            <div class="row row-cols-3 row-cols-md-6 g-2 mb-3">
                                @foreach ($purposes as $purpose => $icon)
                                    <div class="col">
                                        <input type="radio" class="btn-check" name="sankalpam[purpose_type]" id="purpose{{ $loop->index }}" value="{{ $purpose }}" @checked(old('sankalpam.purpose_type') === $purpose)>
                                        <label for="purpose{{ $loop->index }}" class="bk-purpose w-100 rounded-3 text-center py-2 px-1">
                                            <i class="bi {{ $icon }} d-block fs-5 mb-1" aria-hidden="true"></i><span class="small fw-semibold">{{ $purpose }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="purposeDetails" class="form-label bk-flabel">Purpose details <span class="bk-muted fw-normal">(optional)</span></label>
                                    <textarea id="purposeDetails" name="sankalpam[purpose_details]" rows="2" maxlength="255" class="form-control bk-input" placeholder="e.g. recovery of my father's health">{{ old('sankalpam.purpose_details') }}</textarea>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="specialInstructions" class="form-label bk-flabel">Special requests <span class="bk-muted fw-normal">(optional)</span></label>
                                    <textarea id="specialInstructions" name="sankalpam[special_instructions]" rows="2" maxlength="5000" class="form-control bk-input" placeholder="Family traditions or anything the priest should know">{{ old('sankalpam.special_instructions') }}</textarea>
                                </div>
                            </div>
                        </section>

                        {{-- STEP: add-ons --}}
                        @if ($addonOptions->isNotEmpty())
                            <section id="bkStepAddons" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepAddonsTitle">
                                <header class="d-flex align-items-center gap-3 mb-4">
                                    <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepAddons'] + 1 }}</span>
                                    <div>
                                        <h2 id="bkStepAddonsTitle" class="bk-h2 font-serif fw-bold mb-0">Add offerings <span class="bk-muted fs-6 fw-normal">(optional)</span></h2>
                                        <p class="small bk-muted mb-0">Extra sevas performed along with your pooja.</p>
                                    </div>
                                </header>
                                <div class="row row-cols-1 row-cols-md-2 g-3">
                                    @php $addonGroups = $addonOptions->pluck('group')->unique()->count(); $lastGroup = null; @endphp
                                    @foreach ($addonOptions as $i => $addon)
                                        @if ($addonGroups > 1 && $addon['group'] !== $lastGroup)
                                            @php $lastGroup = $addon['group']; @endphp
                                            <div class="col-12 col-md-12"><h3 class="bk-label fw-bold text-uppercase mb-0 mt-2">{{ $addon['group'] }}</h3></div>
                                        @endif
                                        @php $picked = $oldExtras->has((string) $addon['id']); $qty = (int) ($oldExtras->get((string) $addon['id'])['quantity'] ?? 1); @endphp
                                        <div class="col">
                                            <div class="bk-addon h-100 rounded-4 p-3 {{ $picked ? 'is-picked' : '' }}" data-bk-addon>
                                                <div class="form-check d-flex gap-3 ps-0 mb-0">
                                                    <input class="form-check-input bk-check flex-shrink-0 ms-0 mt-1" type="checkbox" id="addon{{ $addon['id'] }}"
                                                           name="extras[{{ $i }}][pooja_extra_option_id]" value="{{ $addon['id'] }}" data-price="{{ $addon['price'] }}" data-name="{{ $addon['name'] }}" @checked($picked) data-bk-addon-check>
                                                    <label class="form-check-label flex-grow-1 pd-minw-0" for="addon{{ $addon['id'] }}">
                                                        <span class="d-flex justify-content-between gap-2">
                                                            <strong class="bk-ink">{{ $addon['name'] }}</strong>
                                                            <span class="bk-addon-price fw-bold text-nowrap">+{{ $money($addon['price']) }}</span>
                                                        </span>
                                                        @if ($addon['description'])<span class="d-block small bk-muted mt-1">{{ $addon['description'] }}</span>@endif
                                                    </label>
                                                </div>
                                                <div class="d-flex align-items-center justify-content-end gap-2 mt-2 {{ $picked ? '' : 'd-none' }}" data-bk-qty-wrap>
                                                    <span class="small bk-muted me-auto">Quantity</span>
                                                    <div class="input-group input-group-sm bk-qty">
                                                        <button class="btn bk-qty-btn" type="button" data-bk-step="-1" aria-label="Fewer {{ $addon['name'] }}"><i class="bi bi-dash" aria-hidden="true"></i></button>
                                                        <input type="number" class="form-control text-center" name="extras[{{ $i }}][quantity]" value="{{ max(1, min(99, $qty)) }}" min="1" max="99"
                                                               aria-label="{{ $addon['name'] }} quantity" @disabled(! $picked) data-bk-qty>
                                                        <button class="btn bk-qty-btn" type="button" data-bk-step="1" aria-label="More {{ $addon['name'] }}"><i class="bi bi-plus" aria-hidden="true"></i></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        {{-- STEP: review & pay --}}
                        <section id="bkStepPay" class="bk-step rounded-4 p-3 p-sm-4 p-xl-5 mb-4" aria-labelledby="bkStepPayTitle">
                            <header class="d-flex align-items-center gap-3 mb-4">
                                <span class="bk-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 font-serif fw-bold">{{ $stepNo['bkStepPay'] + 1 }}</span>
                                <div>
                                    <h2 id="bkStepPayTitle" class="bk-h2 font-serif fw-bold mb-0">Review &amp; pay securely</h2>
                                    <p class="small bk-muted mb-0">You pay on our payment partner's secure page.</p>
                                </div>
                            </header>
                            <div class="bk-secure rounded-4 p-3 d-flex align-items-center gap-3 mb-3">
                                <i class="bi bi-shield-lock-fill fs-3 flex-shrink-0" aria-hidden="true"></i>
                                <div class="small">
                                    <strong class="d-block">100% secure online payment</strong>
                                    UPI, debit &amp; credit cards, net banking and wallets. Your slot is held for 20 minutes while you pay.
                                </div>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input bk-check @error('booking_terms') is-invalid @enderror" type="checkbox" id="bookingTerms" name="booking_terms" value="1" required @checked(old('booking_terms'))>
                                <label class="form-check-label small" for="bookingTerms">
                                    The details above are correct and I agree to the <a href="{{ route('terms') }}" class="bk-link" target="_blank" rel="noopener">terms</a> and the <a href="{{ route('refund') }}" class="bk-link" target="_blank" rel="noopener">cancellation &amp; refund policy</a>.
                                </label>
                                <div class="invalid-feedback">Please accept the terms to continue.</div>
                            </div>
                            <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill mt-4 d-lg-none" data-bk-submit>
                                <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Pay <span data-bk-total>{{ $money($chosenPricing ? $payable($chosenPricing) : 0) }}</span>
                            </button>
                        </section>
                    </form>
                </div>

                {{-- Summary --}}
                <aside class="col-12 col-lg-4">
                    <div class="bk-side vstack gap-3">
                        <div class="bk-summary rounded-4 overflow-hidden">
                            <div class="bk-summary-head p-3 p-sm-4">
                                <span class="pg-kicker pg-kicker-light mb-1">Your booking</span>
                                <div class="d-flex align-items-center gap-3">
                                    @if ($poojaImage)
                                        <img src="{{ $poojaImage }}" class="bk-summary-img rounded-3 object-fit-cover flex-shrink-0" alt="" width="56" height="56" loading="lazy">
                                    @endif
                                    <div class="lh-sm pd-minw-0">
                                        <strong class="d-block font-serif bk-summary-name">{{ $pooja->name }}</strong>
                                        @if ($duration)<span class="small bk-summary-sub">{{ $duration }}</span>@endif
                                    </div>
                                </div>
                            </div>
                            <div class="p-3 p-sm-4">
                                <dl class="bk-dl small mb-0">
                                    <div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted"><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>Date</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum-date>{{ $date->format('D, d M Y') }}</dd></div>
                                    <div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted"><i class="bi bi-clock me-2" aria-hidden="true"></i>Muhurtham</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum-time>Choose a slot</dd></div>
                                    <div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted"><i class="bi bi-person me-2" aria-hidden="true"></i>Priest</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum-priest>We choose for you</dd></div>
                                    <div class="d-flex justify-content-between gap-2"><dt class="fw-normal bk-muted"><i class="bi bi-box2-heart me-2" aria-hidden="true"></i>Package</dt><dd class="mb-0 fw-semibold text-end" data-bk-sum-package>{{ $chosenPricing ? PoojaPricing::titleFor($chosenPricing->pricing_type) : '–' }}</dd></div>
                                </dl>
                                <div class="bk-divider my-3"></div>
                                <dl class="bk-dl small mb-0">
                                    <div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted">Pooja dakshina</dt><dd class="mb-0 text-end" data-bk-sum-regular>–</dd></div>
                                    <div class="d-flex justify-content-between gap-2 mb-2 d-none bk-saving" data-bk-sum-discount-row><dt class="fw-normal">Package discount</dt><dd class="mb-0 text-end" data-bk-sum-discount>–</dd></div>
                                    <div data-bk-sum-addons></div>
                                    <div data-bk-sum-taxes></div>
                                </dl>
                                <div class="bk-total d-flex align-items-end justify-content-between gap-2 mt-3 pt-3">
                                    <span class="lh-sm"><span class="d-block fw-semibold bk-ink">Total</span><span class="small bk-muted">{{ $taxData->isNotEmpty() ? 'incl. taxes' : 'all inclusive' }}</span></span>
                                    <strong class="bk-total-value font-serif" data-bk-total>–</strong>
                                </div>
                                <button type="submit" form="bookingForm" class="btn pg-btn-maroon btn-lg w-100 rounded-pill mt-3 d-none d-lg-block" data-bk-submit>
                                    <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Proceed to payment
                                </button>
                            </div>
                        </div>

                        <div class="bk-trust rounded-4 p-3 d-none d-lg-block">
                            <ul class="list-unstyled vstack gap-2 small mb-0">
                                <li class="d-flex gap-2"><i class="bi bi-patch-check-fill" aria-hidden="true"></i>Performed by verified Vedic priests</li>
                                <li class="d-flex gap-2"><i class="bi bi-envelope-check-fill" aria-hidden="true"></i>Instant confirmation with your booking ID</li>
                                <li class="d-flex gap-2"><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Easy help with changes and cancellations</li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</div>

{{-- Phones/tablets: total + pay button always in reach --}}
<div class="bk-bar fixed-bottom d-lg-none">
    <div class="container d-flex align-items-center gap-3 py-2">
        <div class="flex-grow-1 lh-sm pd-minw-0">
            <span class="small bk-bar-label d-block text-truncate" data-bk-bar-info>{{ $date->format('d M') }} · Choose a slot</span>
            <strong class="bk-bar-total" data-bk-total>–</strong>
        </div>
        <button type="submit" form="bookingForm" class="btn pg-btn-gold rounded-pill px-4 position-relative overflow-hidden flex-shrink-0" data-bk-submit>Pay now <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
    </div>
</div>

<script type="application/json" id="poojaTaxData">@json($taxData)</script>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    var form = document.getElementById('bookingForm');
    if (!form) return;

    var sym = form.dataset.currencySymbol || '₹';
    var money = function (v) { return sym + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var round2 = function (v) { return Math.round((v + Number.EPSILON) * 100) / 100; };
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    var setAll = function (sel, text) { $$(sel).forEach(function (el) { el.textContent = text; }); };
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var taxes = [];
    try { taxes = JSON.parse(($('#poojaTaxData') || {}).textContent || '[]'); } catch (e) { taxes = []; }

    var dateInput = $('#bookingDate');
    var otherDate = $('#bkOtherDate');
    var slotsBox = $('[data-bk-slots]');
    var preferredSlot = form.dataset.selectedSlotId || '';
    var fmtDate = function (iso, opts) { return new Date(iso + 'T00:00:00').toLocaleDateString('en-GB', opts); };

    // ---------- Price summary (same maths as the server: taxes per line, rounded to paise) ----------
    function updateSummary() {
        var pricing = $('[data-bk-pricing]:checked');
        var price = pricing ? Number(pricing.dataset.price) : 0;
        var regular = pricing ? Number(pricing.dataset.regular) : 0;
        setAll('[data-bk-sum-package]', pricing ? pricing.dataset.title : '–');
        setAll('[data-bk-sum-regular]', money(regular));
        var discountRow = $('[data-bk-sum-discount-row]');
        if (discountRow) {
            discountRow.classList.toggle('d-none', !(regular > price));
            setAll('[data-bk-sum-discount]', '−' + money(regular - price));
        }

        var addonsHtml = '';
        var addons = 0;
        $$('[data-bk-addon-check]:checked').forEach(function (box) {
            var qtyInput = $('[data-bk-qty]', box.closest('[data-bk-addon]'));
            var qty = Math.max(1, Math.min(99, parseInt(qtyInput && qtyInput.value, 10) || 1));
            var line = round2(Number(box.dataset.price) * qty);
            addons += line;
            addonsHtml += '<div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted">' + esc(box.dataset.name) + (qty > 1 ? ' × ' + qty : '') + '</dt><dd class="mb-0 text-end">' + money(line) + '</dd></div>';
        });
        $('[data-bk-sum-addons]').innerHTML = addonsHtml;

        var taxable = round2(price + round2(addons));
        var taxTotal = 0;
        var taxHtml = '';
        taxes.forEach(function (tax) {
            var amount = round2(taxable * Number(tax.percentage) / 100);
            taxTotal += amount;
            taxHtml += '<div class="d-flex justify-content-between gap-2 mb-2"><dt class="fw-normal bk-muted">' + esc(tax.name) + ' (' + Number(tax.percentage) + '%)</dt><dd class="mb-0 text-end">' + money(amount) + '</dd></div>';
        });
        $('[data-bk-sum-taxes]').innerHTML = taxHtml;
        setAll('[data-bk-total]', money(round2(taxable + round2(taxTotal))));
    }

    // ---------- Slot selection ----------
    function slotLabel() {
        var slot = $('[data-bk-slot]:checked');
        return slot ? slot.dataset.label : null;
    }
    function updateWhen() {
        var label = slotLabel();
        setAll('[data-bk-sum-time]', label || 'Choose a slot');
        setAll('[data-bk-sum-date]', fmtDate(dateInput.value, { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }));
        setAll('[data-bk-bar-info]', fmtDate(dateInput.value, { day: '2-digit', month: 'short' }) + ' · ' + (label || 'Choose a slot'));
        setAll('[data-bk-date-label]', fmtDate(dateInput.value, { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }));
        if (label) showError('slot', false);
        loadPriests();
    }

    // ---------- Priest (optional): only those free at the chosen slot ----------
    var priestsBox = $('[data-bk-priests]');
    var priestNote = $('[data-bk-priest-note]');
    var picked = { id: form.dataset.pickedPriest || '', name: 'The priest you chose' };
    var priestsFor = '';
    var priestToken = 0;
    function updatePriest() {
        var choice = $('[data-bk-priest]:checked') || $('#priestAny');
        choice.checked = true;
        setAll('[data-bk-sum-priest]', choice.dataset.name);
    }
    function loadPriests() {
        var slot = $('[data-bk-slot]:checked');
        var id = slot ? slot.value : '';
        if (id === priestsFor) return;
        priestsFor = id;
        var mine = ++priestToken;
        priestNote.classList.add('d-none');
        if (!id) {
            priestsBox.innerHTML = '<p class="small bk-muted mb-0">Choose a time slot above to see the priests who perform this pooja and are free then.</p>';
            updatePriest();
            return;
        }
        priestsBox.innerHTML = '<div class="bk-muted small py-2"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Finding free priests…</div>';
        updatePriest();
        var url = new URL(form.dataset.priestsUrl, window.location.origin);
        url.searchParams.set('slot', id);
        if (picked.id) url.searchParams.set('picked', picked.id);
        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (res) { if (!res.ok || res.redirected) throw new Error('priests'); return res.text(); })
            .then(function (html) {
                if (mine !== priestToken) return;
                priestsBox.innerHTML = html;
                if (picked.id && !$('#priest' + Number(picked.id))) {
                    priestNote.textContent = picked.name + ' is not free at this time. Choose another priest, or we will choose for you.';
                    priestNote.classList.remove('d-none');
                    picked = { id: '', name: '' };
                }
                updatePriest();
            })
            .catch(function () {
                if (mine !== priestToken) return;
                priestsFor = '';
                priestsBox.innerHTML = '<div class="bk-empty rounded-4 p-3 text-center small">Could not load the priests. You can still book, and we will choose a priest for you.</div>';
                updatePriest();
            });
    }
    priestsBox.addEventListener('click', function (e) {
        var more = e.target.closest('[data-bk-more-priests]');
        if (!more) return;
        $$('[data-bk-priest-col]', priestsBox).forEach(function (col) { col.classList.remove('d-none'); });
        more.remove();
    });

    var periods = [['Morning', 'bi-sunrise'], ['Afternoon', 'bi-sun'], ['Evening', 'bi-sunset']];
    var periodOf = function (t) { var h = parseInt(String(t).slice(0, 2), 10); return h < 12 ? 'Morning' : (h < 17 ? 'Afternoon' : 'Evening'); };

    function renderSlots(slots) {
        if (!slots.length) {
            var next = $$('.bk-date.is-open').map(function (b) { return b.dataset.date; }).filter(function (d) { return d > dateInput.value; })[0];
            slotsBox.innerHTML = '<div class="bk-empty rounded-4 p-3 text-center small"><i class="bi bi-calendar-x d-block fs-4 mb-1" aria-hidden="true"></i>No open slots on this date. '
                + (next ? '<button type="button" class="btn btn-link bk-link p-0 align-baseline small" data-bk-goto="' + esc(next) + '">Next available: ' + esc(fmtDate(next, { weekday: 'short', day: '2-digit', month: 'short' })) + '</button>' : 'Please try another date.')
                + '</div>';
            return;
        }
        slotsBox.innerHTML = periods.map(function (p) {
            var list = slots.filter(function (s) { return periodOf(s.start_time) === p[0]; });
            if (!list.length) return '';
            return '<div class="mb-3"><div class="bk-period small fw-semibold mb-2"><i class="bi ' + p[1] + ' me-1" aria-hidden="true"></i>' + p[0] + '</div><div class="row row-cols-2 row-cols-sm-3 row-cols-xl-4 g-2">'
                + list.map(function (s) {
                    var id = 'slot' + Number(s.id);
                    var left = Number(s.remaining_capacity);
                    return '<div class="col"><input type="radio" class="btn-check" name="booking_slot_id" id="' + id + '" value="' + Number(s.id) + '" data-bk-slot data-label="' + esc(s.time_label) + '"' + (String(s.id) === String(preferredSlot) ? ' checked' : '') + '>'
                        + '<label for="' + id + '" class="bk-slot w-100 rounded-3 text-center"><strong class="d-block">' + esc(s.time_label) + '</strong><span class="small bk-slot-sub">to ' + esc(s.end_label) + '</span>'
                        + (left <= 2 ? '<span class="bk-slot-left d-block small fw-semibold">Only ' + left + ' left</span>' : '') + '</label></div>';
                }).join('') + '</div></div>';
        }).join('');
    }

    var loadToken = 0;
    function loadSlots(date) {
        var mine = ++loadToken;
        slotsBox.innerHTML = '<div class="bk-muted small py-3"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Loading slots…</div>';
        var url = new URL(form.dataset.slotsUrl, window.location.origin);
        url.searchParams.set('date', date);
        fetch(url.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (res) { if (!res.ok) throw new Error('slots'); return res.json(); })
            .then(function (data) { if (mine === loadToken) { renderSlots(Array.isArray(data.slots) ? data.slots : []); updateWhen(); } })
            .catch(function () { if (mine === loadToken) slotsBox.innerHTML = '<div class="bk-empty rounded-4 p-3 text-center small">Could not load the slots. Please check your connection and pick the date again.</div>'; });
    }

    function pickDate(iso, scroll) {
        if (!iso) return;
        dateInput.value = iso;
        if (otherDate) otherDate.value = iso;
        preferredSlot = '';
        var active = null;
        $$('.bk-date').forEach(function (b) {
            var on = b.dataset.date === iso;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
            if (on) active = b;
        });
        if (active) {
            setAll('#bkMonth', active.dataset.month);
            if (scroll) active.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest', inline: 'center' });
        } else {
            setAll('#bkMonth', fmtDate(iso, { month: 'long', year: 'numeric' }));
        }
        updateWhen();
        loadSlots(iso);
    }

    $$('.bk-date').forEach(function (b) { b.addEventListener('click', function () { pickDate(b.dataset.date, false); }); });
    if (otherDate) otherDate.addEventListener('change', function () { if (otherDate.value && otherDate.value >= otherDate.min) pickDate(otherDate.value, true); });
    slotsBox.addEventListener('click', function (e) {
        var go = e.target.closest('[data-bk-goto]');
        if (go) pickDate(go.getAttribute('data-bk-goto'), true);
    });

    // ---------- Family members, add-ons ----------
    form.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('[data-bk-slot]')) { preferredSlot = t.value; updateWhen(); }
        if (t.matches('[data-bk-priest]')) { picked = { id: t.value, name: t.dataset.name }; priestNote.classList.add('d-none'); updatePriest(); }
        if (t.matches('[data-bk-pricing]')) updateSummary();
        if (t.matches('[data-bk-member-check]')) $$('[data-bk-member-field]', t.closest('[data-bk-member]')).forEach(function (f) { f.disabled = !t.checked; });
        if (t.matches('[data-bk-addon-check]')) {
            var card = t.closest('[data-bk-addon]');
            card.classList.toggle('is-picked', t.checked);
            $('[data-bk-qty-wrap]', card).classList.toggle('d-none', !t.checked);
            $('[data-bk-qty]', card).disabled = !t.checked;
            updateSummary();
        }
        if (t.matches('[data-bk-qty]')) { t.value = Math.max(1, Math.min(99, parseInt(t.value, 10) || 1)); updateSummary(); }
        if (t.matches('.is-invalid') && t.checkValidity()) t.classList.remove('is-invalid');
    });
    form.addEventListener('input', function (e) { if (e.target.matches('[data-bk-qty]')) updateSummary(); if (e.target.matches('.is-invalid') && e.target.checkValidity()) e.target.classList.remove('is-invalid'); });
    form.addEventListener('click', function (e) {
        var stepBtn = e.target.closest('[data-bk-step]');
        if (!stepBtn) return;
        var input = $('[data-bk-qty]', stepBtn.closest('[data-bk-addon]'));
        if (input.disabled) return;
        input.value = Math.max(1, Math.min(99, (parseInt(input.value, 10) || 1) + Number(stepBtn.dataset.bkStep)));
        updateSummary();
    });

    // ---------- Submit: check on the page, no pop-ups ----------
    function showError(name, on) { var el = $('[data-bk-error="' + name + '"]'); if (el) el.classList.toggle('d-none', !on); }
    form.addEventListener('submit', function (e) {
        var firstBad = null;
        if (!$('[data-bk-slot]:checked')) { showError('slot', true); firstBad = firstBad || $('#bkStepDate'); }
        if (!$('[data-bk-pricing]:checked')) { firstBad = firstBad || $('#bkStepPackage'); }
        ['#devoteeName', '#devoteePhone', '#devoteeEmail', '#bookingTerms'].forEach(function (sel) {
            var field = $(sel);
            if (field && !field.checkValidity()) { field.classList.add('is-invalid'); firstBad = firstBad || field; }
        });
        if (firstBad) {
            e.preventDefault();
            firstBad.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
            if (firstBad.focus && firstBad.matches('input')) setTimeout(function () { firstBad.focus({ preventScroll: true }); }, 300);
            return;
        }
        $$('[data-bk-submit]').forEach(function (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Opening secure payment…';
        });
    });
    // Back button from the payment page: let the buttons work again.
    window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

    // ---------- Progress dots follow the step in view ----------
    var progress = $$('[data-bk-progress]');
    if (progress.length && 'IntersectionObserver' in window) {
        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var reached = true;
                progress.forEach(function (li) {
                    li.classList.toggle('is-done', reached && li.dataset.bkProgress !== entry.target.id);
                    li.classList.toggle('is-current', li.dataset.bkProgress === entry.target.id);
                    if (li.dataset.bkProgress === entry.target.id) reached = false;
                });
            });
        }, { rootMargin: '-40% 0px -55% 0px' });
        $$('.bk-step').forEach(function (s) { spy.observe(s); });
    }

    // Start: chosen date visible in the strip, summary filled in.
    var activeDate = $('.bk-date.is-active');
    if (activeDate) activeDate.scrollIntoView({ block: 'nearest', inline: 'center' });
    window.scrollTo(0, 0);
    updateWhen();
    updateSummary();
})();
</script>
@endpush
