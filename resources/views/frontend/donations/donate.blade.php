@extends('layouts.app')

@section('title', 'Donate Now | Pooja Go')

@section('meta_description', 'Complete your donation securely through Pooja Go. Pay with UPI, cards or net banking via PayU.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
@endpush

@section('content')

@php
    $selectedType = $donationTypes->firstWhere('id', $selectedDonationTypeId);
    $isPreset = in_array((int) $selectedAmount, $suggestedAmounts, true);
@endphp

{{-- ============================================================
     PAGE HEADER
============================================================ --}}
<section class="don-page-head text-center">
    <div class="container">
        <h1 class="don-title don-serif fw-bold">Make a Donation</h1>
        <p class="don-lead mb-0">
            @if($selectedCampaign)
                Supporting <strong class="text-pn-red">{{ $selectedCampaign->name }}</strong>
            @else
                A few details and you are done. It takes less than a minute.
            @endif
        </p>
    </div>
</section>

{{-- ============================================================
     DONATION FORM
============================================================ --}}
<section class="py-5 don-bg-ivory">
    <div class="container">

        <div id="donationErrors" class="don-alert mb-4 {{ $errors->any() ? '' : 'd-none' }}" role="alert" aria-live="assertive">
            @if($errors->any())
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if($donationTypes->isEmpty())
            <div class="don-empty text-center bg-white">
                <i class="bi bi-flower1 fs-2 text-pn-gold d-block mb-2"></i>
                Donations are not open right now. Please check back soon.
            </div>
        @else
        <form
            id="donationForm"
            class="don-form"
            method="POST"
            action="{{ route('donation.submit') }}"
            novalidate
        >
            @csrf

            @if($selectedCampaign)
                <input type="hidden" name="donation_campaign_id" value="{{ $selectedCampaign->id }}">
            @endif

            <div class="row g-4 g-xl-5">

                {{-- ================= LEFT: steps ================= --}}
                <div class="col-12 col-lg-7">

                    {{-- 1. Occasion --}}
                    <div class="don-card bg-white">
                        <div class="don-card__head d-flex align-items-start">
                            <span class="don-step-num">1</span>
                            <div>
                                <h2 class="don-serif">Choose an occasion</h2>
                                <p>What would you like this donation to celebrate?</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            @foreach($donationTypes as $type)
                                <div class="col-12 col-md-6">
                                    <div class="don-purpose position-relative h-100">
                                        <input type="radio" name="donation_type_id" id="donationType{{ $type['id'] }}"
                                               value="{{ $type['id'] }}" data-label="{{ $type['title'] }}" required
                                               @checked((int) old('donation_type_id', $selectedDonationTypeId) === $type['id'])>
                                        <label for="donationType{{ $type['id'] }}">
                                            <span class="don-purpose__icon overflow-hidden">
                                                @if($type['image'])
                                                    <img src="{{ $type['image'] }}" alt="" loading="lazy">
                                                @else
                                                    <i class="bi {{ $type['icon'] }}"></i>
                                                @endif
                                            </span>
                                            <span class="min-w-0">
                                                <strong>{{ $type['title'] }}</strong>
                                                @if($type['description'])
                                                    <small>{{ $type['description'] }}</small>
                                                @endif
                                            </span>
                                            <span class="don-purpose__check ms-auto rounded-circle"><i class="bi bi-check-lg"></i></span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 2. Amount --}}
                    <div class="don-card bg-white">
                        <div class="don-card__head d-flex align-items-start">
                            <span class="don-step-num">2</span>
                            <div>
                                <h2 class="don-serif">Choose an amount</h2>
                                <p>Select a suggested amount or enter your own.</p>
                            </div>
                        </div>

                        <div class="don-amounts mb-3">
                            @foreach($suggestedAmounts as $amount)
                                <div class="don-amount position-relative">
                                    <input type="radio" name="preset_amount" id="presetAmount{{ $amount }}" value="{{ $amount }}"
                                           class="donation-amount-btn" @checked($isPreset && (int) $selectedAmount === $amount)>
                                    <label for="presetAmount{{ $amount }}">
                                        @if($loop->index === 1)
                                            <span class="don-amount__badge position-absolute start-50 translate-middle-x text-nowrap fw-bold text-uppercase rounded-pill">Most chosen</span>
                                        @endif
                                        <span class="don-amount__value fw-bold">₹{{ number_format($amount) }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <label for="donationAmount" class="form-label">Donation amount (₹)</label>
                        <div class="don-custom d-flex align-items-center">
                            <span class="don-custom__prefix fw-bold">₹</span>
                            <input type="number" id="donationAmount" name="amount" inputmode="numeric"
                                   min="{{ $minAmount }}" max="{{ $maxAmount }}" step="1" required
                                   value="{{ old('amount', $selectedAmount) }}" placeholder="Enter amount">
                        </div>
                        <div class="form-text">Minimum ₹{{ number_format($minAmount) }}. One-time donation in INR.</div>
                    </div>

                    {{-- 3. Donor details --}}
                    <div class="don-card bg-white">
                        <div class="don-card__head d-flex align-items-start">
                            <span class="don-step-num">3</span>
                            <div>
                                <h2 class="don-serif">Your details</h2>
                                <p>We send your receipt and updates to these details.</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="donorName" class="form-label">Full name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="donorName" name="donor_name" maxlength="191"
                                       autocomplete="name" required value="{{ $prefill['name'] }}" placeholder="As it should appear on the receipt">
                                <div class="invalid-feedback">Please enter your name.</div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="donorEmail" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="donorEmail" name="donor_email" maxlength="255"
                                       autocomplete="email" required value="{{ $prefill['email'] }}" placeholder="you@example.com">
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="donorMobile" class="form-label">Mobile number <span class="text-danger">*</span></label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text">+91</span>
                                    <input type="tel" class="form-control" id="donorMobile" name="donor_mobile" inputmode="numeric"
                                           pattern="[6-9][0-9]{9}" maxlength="10" autocomplete="tel-national" required
                                           value="{{ $prefill['mobile'] }}" placeholder="10-digit mobile">
                                    <div class="invalid-feedback">Please enter a valid 10-digit mobile number.</div>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="donorPan" class="form-label">PAN <span class="text-secondary fw-normal">(optional)</span></label>
                                <input type="text" class="form-control text-uppercase" id="donorPan" name="pan" maxlength="10"
                                       pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" value="{{ old('pan') }}" placeholder="ABCDE1234F">
                                <div class="invalid-feedback">Please enter a valid PAN, for example ABCDE1234F.</div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="donorAddress" class="form-label">Address <span class="text-secondary fw-normal">(optional)</span></label>
                                <input type="text" class="form-control" id="donorAddress" name="address" maxlength="500"
                                       autocomplete="street-address" value="{{ old('address') }}" placeholder="City, State">
                            </div>

                            <div class="col-12">
                                <label for="donationMessage" class="form-label">Dedication or message <span class="text-secondary fw-normal">(optional)</span></label>
                                <textarea class="form-control" id="donationMessage" name="donor_message" rows="3" maxlength="2000"
                                          placeholder="For example: On my daughter's 5th birthday">{{ old('donor_message') }}</textarea>
                            </div>

                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="isAnonymous" name="is_anonymous" value="1" @checked(old('is_anonymous'))>
                                    <label class="form-check-label small text-secondary" for="isAnonymous">
                                        Keep my name private in public acknowledgements
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Declaration --}}
                    <div class="don-card don-card--cream">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="donationConsent" name="consent" value="1" required>
                            <label class="form-check-label small" for="donationConsent">
                                I confirm that the information above is correct and I agree to proceed with this donation under the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms</a> and <a href="{{ route('refund') }}#donations" target="_blank" rel="noopener">Refund Policy</a>.
                                <span class="text-danger">*</span>
                            </label>
                            <div class="invalid-feedback">Please confirm to continue.</div>
                        </div>
                    </div>
                </div>

                {{-- ================= RIGHT: summary ================= --}}
                <div class="col-12 col-lg-5">
                    <div class="don-sticky position-sticky">
                        <div class="don-panel bg-white overflow-hidden">
                            <div class="don-summary position-relative h-100 text-white">
                                <span class="don-summary__label text-uppercase">Donation summary</span>
                                <div class="don-summary__amount don-serif fw-bold" id="summaryAmount">₹{{ number_format((float) old('amount', $selectedAmount)) }}</div>
                                <p class="text-white-50 small mb-4">One-time donation &middot; INR</p>

                                <div class="don-summary__row d-flex justify-content-between">
                                    <span>Occasion</span>
                                    <span id="summaryType">{{ $selectedType['title'] ?? 'Not selected' }}</span>
                                </div>
                                @if($selectedCampaign)
                                    <div class="don-summary__row d-flex justify-content-between">
                                        <span>Campaign</span>
                                        <span>{{ $selectedCampaign->name }}</span>
                                    </div>
                                @endif
                                <div class="don-summary__row d-flex justify-content-between">
                                    <span>Donor</span>
                                    <span id="summaryDonor">{{ $prefill['name'] ?: 'Not entered' }}</span>
                                </div>
                                <div class="don-summary__row d-flex justify-content-between">
                                    <span>Payment</span>
                                    <span>UPI, cards, net banking</span>
                                </div>

                                <button type="submit" id="continueDonationButton" class="don-btn don-btn--light mt-3 d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                                    <i class="bi bi-lock-fill"></i> Proceed to secure payment
                                </button>

                                <ul class="don-summary__list list-unstyled">
                                    <li><i class="bi bi-shield-check"></i> Payment handled by PayU. We never see your card or bank details.</li>
                                    <li><i class="bi bi-receipt"></i> Receipt issued instantly after successful payment.</li>
                                    <li><i class="bi bi-camera"></i> Photos &amp; videos of your contribution follow by email.</li>
                                </ul>
                            </div>
                        </div>

                        <p class="small text-secondary text-center mt-3 mb-0">
                            Need help? <a href="{{ route('support.contact') }}" class="text-pn-red">Contact us</a>
                        </p>
                    </div>
                </div>
            </div>

            {{-- Phones and tablets: amount and donate button stay in reach until the summary scrolls into view --}}
            <div class="pd-bar fixed-bottom d-lg-none" data-pay-bar="#continueDonationButton">
                <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
                    <div class="lh-sm">
                        <div class="pd-bar-name">Your donation</div>
                        <strong class="pd-bar-price" id="barAmount">₹{{ number_format((float) old('amount', $selectedAmount)) }}</strong>
                    </div>
                    <button type="submit" class="btn pg-btn-gold rounded-pill px-4" data-pay-bar-button>Donate securely</button>
                </div>
            </div>
        </form>
        @endif
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('donationForm');
    if (!form) return;

    const amountInput = document.getElementById('donationAmount');
    const donorName = document.getElementById('donorName');
    const mobile = document.getElementById('donorMobile');
    const pan = document.getElementById('donorPan');
    const presets = form.querySelectorAll('input[name="preset_amount"]');
    const summaryAmount = document.getElementById('summaryAmount');
    const barAmount = document.getElementById('barAmount');
    const barButton = form.querySelector('[data-pay-bar-button]');
    const summaryType = document.getElementById('summaryType');
    const summaryDonor = document.getElementById('summaryDonor');
    const button = document.getElementById('continueDonationButton');
    const errorBox = document.getElementById('donationErrors');

    const format = (value) => '₹' + Number(value || 0).toLocaleString('en-IN');

    function syncPresets() {
        const value = Number(amountInput.value);
        presets.forEach((radio) => { radio.checked = Number(radio.value) === value; });
        summaryAmount.textContent = format(value);
        barAmount.textContent = format(value);
    }

    presets.forEach((radio) => radio.addEventListener('change', function () {
        amountInput.value = this.value;
        syncPresets();
    }));

    amountInput.addEventListener('input', syncPresets);

    form.querySelectorAll('input[name="donation_type_id"]').forEach((radio) => radio.addEventListener('change', function () {
        summaryType.textContent = this.dataset.label;
    }));

    donorName.addEventListener('input', () => {
        summaryDonor.textContent = donorName.value.trim() || 'Not entered';
    });

    mobile.addEventListener('input', () => {
        mobile.value = mobile.value.replace(/\D+/g, '').slice(0, 10);
    });

    pan.addEventListener('input', () => {
        pan.value = pan.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
    });

    function showErrors(messages) {
        errorBox.innerHTML = '';
        const list = document.createElement('ul');
        list.className = 'mb-0 ps-3';
        messages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        errorBox.appendChild(list);
        errorBox.classList.remove('d-none');
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!form.querySelector('input[name="donation_type_id"]:checked')) {
            showErrors(['Please choose an occasion for your donation.']);
            return;
        }

        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            const firstInvalid = form.querySelector(':invalid');
            firstInvalid?.focus();
            return;
        }

        if (button.disabled) return;

        errorBox.classList.add('d-none');
        const original = button.innerHTML;
        button.disabled = true;
        barButton.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Starting secure payment...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });

            let result = {};
            try { result = await response.json(); } catch (e) { /* non-JSON error page */ }

            if (response.status === 419) {
                throw ['Your session expired. Please refresh the page and try again.'];
            }
            if (response.status === 429) {
                throw ['Too many attempts. Please wait a minute and try again.'];
            }
            if (!response.ok || !result.success) {
                throw result.errors ? Object.values(result.errors).flat() : [result.message || 'Unable to start the payment. Please try again.'];
            }

            // Post the signed PayU form the server returned; PayU sends the donor back to us afterwards.
            const payu = result.payu;
            if (!payu || !payu.action || !payu.fields) {
                throw ['Could not open the payment page. Please try again.'];
            }
            const payForm = document.createElement('form');
            payForm.method = 'POST';
            payForm.action = payu.action;
            payForm.className = 'd-none';
            Object.entries(payu.fields).forEach(([name, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                payForm.appendChild(input);
            });
            document.body.appendChild(payForm);
            payForm.submit();
        } catch (error) {
            console.error('Donation payment error:', error);
            showErrors(Array.isArray(error) ? error : [error.message || 'Something went wrong. Please try again.']);
            button.disabled = false;
            barButton.disabled = false;
            button.innerHTML = original;
        }
    });

    syncPresets();
});
</script>
@endpush
