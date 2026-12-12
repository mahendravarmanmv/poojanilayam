@extends('layouts.app')


@section('title', 'Donate for Your Special Occasion | Pooja Go')

@section(
    'meta_description',
    'Celebrate birthdays, anniversaries and special days by supporting food, education and care for children in need. Secure online donations through Pooja Go.'
)

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
@endpush

@section('content')

@php
    $popularAmount = $suggestedAmounts[1] ?? $suggestedAmounts[0];
    $defaultTypeId = $donationTypes->count() === 1 ? $donationTypes->first()['id'] : null;
    // Occasion cards per row on large screens: up to 5 in one row; 6 sit as 3 + 3, then one row of 6 on extra-wide screens.
    $occasionCount = $donationTypes->count();
    $occasionColsXl = $occasionCount === 6 ? 3 : min(5, max(3, $occasionCount));
    $occasionColsXxl = $occasionCount === 6 ? 6 : $occasionColsXl;
@endphp

{{-- ============================================================
     HERO
============================================================ --}}
<section class="don-hero position-relative overflow-hidden d-flex align-items-center">
    <div class="container">
        <div class="don-hero__inner position-relative z-1">

            <span class="don-eyebrow d-inline-flex align-items-center fw-semibold text-uppercase">Celebrate with purpose</span>

            <h1 class="don-hero__title don-serif fw-bold">
                Your Special Occasion
                <em>can create smiles.</em>
            </h1>

            <p class="don-hero__text">
                Mark a birthday, anniversary or a day of remembrance by giving a child food,
                education and care. A small gift on your day becomes a big day for them.
            </p>

            <div class="don-hero__actions d-flex flex-wrap align-items-center gap-3">
                <a href="#quick-donate" class="don-btn don-btn--primary d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                    <i class="bi bi-heart-fill"></i> Donate now
                </a>
                <a href="#occasions" class="don-btn don-btn--ghost d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                    Choose an occasion <i class="bi bi-arrow-down-short fs-5"></i>
                </a>
            </div>

            <div class="don-trust d-grid" role="list">
                <div class="don-trust__item d-flex align-items-center" role="listitem">
                    <span class="don-trust__icon"><i class="bi bi-heart"></i></span>
                    <span>
                        <span class="don-trust__label d-block fw-semibold text-nowrap">Real impact</span>
                        <span class="don-trust__sub d-block">Meals, books &amp; care</span>
                    </span>
                </div>
                <div class="don-trust__item d-flex align-items-center" role="listitem">
                    <span class="don-trust__icon"><i class="bi bi-camera"></i></span>
                    <span>
                        <span class="don-trust__label d-block fw-semibold text-nowrap">Photos &amp; videos</span>
                        <span class="don-trust__sub d-block">Of your contribution</span>
                    </span>
                </div>
                <div class="don-trust__item d-flex align-items-center" role="listitem">
                    <span class="don-trust__icon"><i class="bi bi-patch-check"></i></span>
                    <span>
                        <span class="don-trust__label d-block fw-semibold text-nowrap">Donation receipt</span>
                        <span class="don-trust__sub d-block">Issued after payment</span>
                    </span>
                </div>
            </div>

            <div class="mt-3">
                <span class="don-secure-note d-inline-flex align-items-center">
                    <i class="bi bi-shield-lock-fill"></i>
                    Secure payments by Cashfree &middot; UPI, cards &amp; net banking
                </span>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     OCCASIONS (Donation Types managed in admin)
============================================================ --}}
<section class="don-section" id="occasions">
    <div class="container">

        <div class="don-heading mw-100 text-center">
            <h2 class="don-title don-serif fw-bold">Donate for Your Special Occasion</h2>
            <div class="don-ornament" aria-hidden="true"><span></span><i class="bi bi-flower1"></i><span></span></div>
            <p class="don-lead mb-0">
                Make your celebrations more meaningful. Support a noble cause and create a positive impact.
            </p>
        </div>

        @if($donationTypes->isEmpty())
            <div class="don-empty text-center bg-white">
                <i class="bi bi-flower1 fs-2 text-pn-gold d-block mb-2"></i>
                Donation occasions will appear here soon.
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 row-cols-xl-{{ $occasionColsXl }} row-cols-xxl-{{ $occasionColsXxl }} g-2 g-sm-3 g-xl-4 justify-content-center">
                @foreach($donationTypes as $type)
                    <div class="col">
                        <a href="{{ route('donation.donate', ['donation_type_id' => $type['id']]) }}"
                           class="don-occasion d-flex flex-column h-100 overflow-hidden text-center text-decoration-none"
                           aria-label="Donate for {{ $type['title'] }}">
                            <div class="don-occasion__media overflow-hidden">
                                @if($type['image'])
                                    <img src="{{ $type['image'] }}" alt="{{ $type['title'] }} donation" class="w-100 h-100 object-fit-cover" width="800" height="600" loading="lazy" decoding="async">
                                @endif
                            </div>
                            <div class="don-occasion__body position-relative d-flex flex-column align-items-center flex-grow-1">
                                <span class="don-occasion__badge position-absolute top-0 start-50 translate-middle d-grid rounded-circle" aria-hidden="true">
                                    <i class="bi {{ $type['icon'] }}"></i>
                                </span>
                                <h3 class="don-occasion__title don-serif fw-bold mb-2">{{ $type['title'] }}</h3>
                                @if($type['description'])
                                    <p class="don-occasion__desc overflow-hidden mb-3">{{ $type['description'] }}</p>
                                @endif
                                <span class="don-occasion__cta mt-auto" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- ============================================================
     QUICK DONATE (amount picker)
============================================================ --}}
<section class="don-section don-section--cream" id="quick-donate">
    <div class="container">

        <div class="don-heading text-center">
            <span class="don-eyebrow don-eyebrow--both d-inline-flex align-items-center fw-semibold text-uppercase">Quick donate</span>
            <h2 class="don-title don-serif fw-bold">Choose Your Donation Amount</h2>
            <p class="don-lead mb-0">Pick a suggested amount or enter your own. You will add your details on the next step.</p>
        </div>

        <form action="{{ route('donation.donate') }}" method="GET" class="don-panel bg-white overflow-hidden" id="quickDonateForm">
            <div class="row g-0">
                <div class="col-12 col-lg-7">
                    <div class="don-panel__body">

                        @if($donationTypes->isNotEmpty())
                            <div class="mb-4">
                                <div class="don-step-label d-flex align-items-center fw-bold"><span class="don-step-num">1</span> Occasion</div>
                                <div class="don-chips d-flex flex-wrap">
                                    @foreach($donationTypes as $type)
                                        <div class="don-chip">
                                            <input type="radio" name="donation_type_id" id="qdType{{ $type['id'] }}" value="{{ $type['id'] }}"
                                                   data-label="{{ $type['title'] }}" @checked($defaultTypeId === $type['id'])>
                                            <label for="qdType{{ $type['id'] }}"><i class="bi {{ $type['icon'] }}"></i>{{ $type['title'] }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="don-step-label d-flex align-items-center fw-bold">
                            <span class="don-step-num">{{ $donationTypes->isNotEmpty() ? 2 : 1 }}</span> Amount
                        </div>

                        <div class="don-amounts mb-3">
                            @foreach($suggestedAmounts as $amount)
                                <div class="don-amount position-relative">
                                    <input type="radio" name="preset" id="qdAmount{{ $amount }}" value="{{ $amount }}" @checked($amount === $popularAmount)>
                                    <label for="qdAmount{{ $amount }}">
                                        @if($amount === $popularAmount)
                                            <span class="don-amount__badge position-absolute start-50 translate-middle-x text-nowrap fw-bold text-uppercase rounded-pill">Most chosen</span>
                                        @endif
                                        <span class="don-amount__value fw-bold">₹{{ number_format($amount) }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <label for="qdCustom" class="small fw-semibold text-secondary mb-2 d-block">Or enter a custom amount</label>
                        <div class="don-custom d-flex align-items-center">
                            <span class="don-custom__prefix fw-bold">₹</span>
                            <input type="number" id="qdCustom" inputmode="numeric" min="{{ $minAmount }}" max="{{ $maxAmount }}" step="1" placeholder="Enter amount">
                        </div>

                        <input type="hidden" name="amount" id="qdAmount" value="{{ $popularAmount }}">
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="don-summary d-flex flex-column position-relative h-100 text-white">
                        <span class="don-summary__label text-uppercase">Your gift</span>
                        <div class="don-summary__amount don-serif fw-bold" id="qdSummaryAmount">₹{{ number_format($popularAmount) }}</div>
                        <p class="text-white-50 small mb-4">One-time donation &middot; INR</p>

                        <div class="don-summary__row d-flex justify-content-between">
                            <span>Occasion</span>
                            <span id="qdSummaryType">{{ $defaultTypeId ? $donationTypes->first()['title'] : 'Choose on next step' }}</span>
                        </div>
                        <div class="don-summary__row d-flex justify-content-between">
                            <span>Payment</span>
                            <span>UPI, cards, net banking</span>
                        </div>

                        <button type="submit" class="don-btn don-btn--light mt-3 d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                            Continue to donate <i class="bi bi-arrow-right"></i>
                        </button>

                        <ul class="don-summary__list list-unstyled">
                            <li><i class="bi bi-shield-check"></i> Secure checkout powered by Cashfree</li>
                            <li><i class="bi bi-receipt"></i> Receipt issued as soon as payment succeeds</li>
                            <li><i class="bi bi-envelope-heart"></i> Updates on your contribution</li>
                        </ul>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

{{-- ============================================================
     HOW IT WORKS
============================================================ --}}
<section class="don-section">
    <div class="container">
        <div class="don-heading text-center">
            <span class="don-eyebrow don-eyebrow--both d-inline-flex align-items-center fw-semibold text-uppercase">How it works</span>
            <h2 class="don-title don-serif fw-bold">Three simple steps</h2>
        </div>

        <div class="row g-3 g-lg-4 don-steps">
            <div class="col-12 col-md-4">
                <div class="don-stepcard position-relative h-100 text-center bg-white">
                    <span class="don-stepcard__num position-absolute fw-bold lh-1">01</span>
                    <div class="don-stepcard__icon mx-auto mb-3"><i class="bi bi-calendar-heart"></i></div>
                    <h3>Pick your occasion</h3>
                    <p>Birthday, anniversary, a festival or in memory of a loved one.</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="don-stepcard position-relative h-100 text-center bg-white">
                    <span class="don-stepcard__num position-absolute fw-bold lh-1">02</span>
                    <div class="don-stepcard__icon mx-auto mb-3"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>Donate securely</h3>
                    <p>Choose an amount and pay with UPI, card or net banking through Cashfree.</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="don-stepcard position-relative h-100 text-center bg-white">
                    <span class="don-stepcard__num position-absolute fw-bold lh-1">03</span>
                    <div class="don-stepcard__icon mx-auto mb-3"><i class="bi bi-emoji-smile"></i></div>
                    <h3>See the smiles</h3>
                    <p>Get your receipt instantly, followed by photos of your contribution.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     CLOSING CTA
============================================================ --}}
<section class="pb-5">
    <div class="container">
        <div class="don-cta position-relative overflow-hidden text-center text-white">
            <span class="don-eyebrow don-eyebrow--both don-eyebrow--light d-inline-flex align-items-center fw-semibold text-uppercase">Your contribution matters</span>
            <h2 class="don-serif mt-3">Turn your special day into theirs</h2>
            <p>Your donation helps provide food, education and essential support to children in need.</p>
            <a href="#quick-donate" class="don-btn don-btn--light d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                Continue to donate <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('quickDonateForm');
    if (!form) return;

    const amountField = document.getElementById('qdAmount');
    const custom = document.getElementById('qdCustom');
    const presets = form.querySelectorAll('input[name="preset"]');
    const summaryAmount = document.getElementById('qdSummaryAmount');
    const summaryType = document.getElementById('qdSummaryType');
    const min = Number(custom.min), max = Number(custom.max);

    const format = (value) => '₹' + Number(value || 0).toLocaleString('en-IN');

    function setAmount(value) {
        amountField.value = value;
        summaryAmount.textContent = format(value);
    }

    presets.forEach((radio) => radio.addEventListener('change', function () {
        custom.value = '';
        setAmount(this.value);
    }));

    custom.addEventListener('input', function () {
        if (this.value === '') {
            const checked = form.querySelector('input[name="preset"]:checked');
            setAmount(checked ? checked.value : '');
            return;
        }
        presets.forEach((radio) => { radio.checked = false; });
        setAmount(Math.round(Number(this.value)));
    });

    form.querySelectorAll('input[name="donation_type_id"]').forEach((radio) => radio.addEventListener('change', function () {
        summaryType.textContent = this.dataset.label;
    }));

    form.addEventListener('submit', function (event) {
        const value = Number(amountField.value);
        if (!value || value < min || value > max) {
            event.preventDefault();
            custom.focus();
            custom.setCustomValidity('Please enter an amount between ₹' + min.toLocaleString('en-IN') + ' and ₹' + max.toLocaleString('en-IN') + '.');
            custom.reportValidity();
            setTimeout(() => custom.setCustomValidity(''), 2500);
            return;
        }
        // Keep the URL clean: only type and amount are sent.
        presets.forEach((radio) => radio.disabled = true);
    });

    // Coming back with the browser's Back button restores the page from cache.
    window.addEventListener('pageshow', () => presets.forEach((radio) => radio.disabled = false));
});
</script>
@endpush
