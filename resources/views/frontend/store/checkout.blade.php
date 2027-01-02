@extends('frontend.store.layout')

@section('title', 'Checkout | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@php
    $money = fn ($amount) => $cart['currency_symbol'] . number_format((float) $amount, 2);
    $selectedServiceable = $serviceability['serviceable'] ?? false;
    $methods = [...$paymentOptions['online'], ...($paymentOptions['cod'] ? ['cod'] : [])];
    $defaultMethod = in_array(old('payment_method'), $methods, true) ? old('payment_method') : ($methods[0] ?? null);
    $online = count($paymentOptions['online']);
    $gatewayNames = ['payu' => 'PayU', 'razorpay' => 'Razorpay'];
    $noAddresses = $addresses->isEmpty();
@endphp

@section('store')
@include('frontend.poojas._temple-art')
<div class="sc-page">
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 mb-4">
        <div class="text-center text-md-start">
            <h1 class="st-title h2 mb-1">Checkout</h1>
            <p class="sc-soft mb-0">Choose where to deliver and how to pay</p>
        </div>
        @include('frontend.store.partials.steps', [
            'current' => 2,
            'first' => $buyNowCartId ? 'Product' : 'Cart',
            'firstUrl' => $buyNowCartId ? route('store.product', $cart['lines'][0]['slug']) : route('store.cart'),
        ])
    </div>

    <form method="post" action="{{ route('store.checkout.store') }}" id="checkoutForm" novalidate>
        @csrf
        <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
        <input type="hidden" name="expected_total" value="{{ number_format($cart['total'], 2, '.', '') }}">

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Address --}}
                <section class="sc-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="addressHeading">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="st-title h4 mb-0 d-flex align-items-center" id="addressHeading"><span class="sc-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 me-2">1</span>Delivery address</h2>
                        <button class="btn btn-sm st-btn st-btn-outline" type="button" data-bs-toggle="collapse" data-bs-target="#newAddress" aria-expanded="{{ $noAddresses ? 'true' : 'false' }}" aria-controls="newAddress">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add address
                        </button>
                    </div>

                    @if ($noAddresses)
                        <p class="st-muted small">Add the address where you would like your order delivered.</p>
                    @else
                        <div class="row g-3" role="radiogroup" aria-labelledby="addressHeading">
                            @foreach ($addresses as $address)
                                <div class="col-md-6">
                                    <label class="st-option {{ $address['serviceable'] ? '' : 'is-disabled' }}">
                                        <input class="form-check-input" type="radio" name="delivery_address" value="{{ $address['id'] }}" data-address-url="{{ $address['url'] }}" @checked($address['selected']) @disabled(! $address['serviceable'])>
                                        <span class="d-flex justify-content-between align-items-start gap-2">
                                            <strong>{{ $address['name'] }}</strong>
                                            <span class="badge rounded-pill text-bg-light border">{{ $address['type'] }}</span>
                                        </span>
                                        <span class="d-block small st-muted mt-1">{{ $address['line'] }}</span>
                                        <span class="d-block small st-muted">{{ $address['city'] }}, {{ $address['state'] }} {{ $address['pincode'] }}</span>
                                        <span class="d-block small mt-1">{{ $address['phone'] }}</span>
                                        @unless ($address['serviceable'])
                                            <span class="d-block small text-danger mt-2">{{ $address['serviceability_message'] }}</span>
                                        @endunless
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- New address --}}
                    <div class="collapse {{ $noAddresses ? 'show' : '' }} mt-4" id="newAddress">
                        <div class="sc-inset rounded-3 p-3 p-md-4" data-address-form>
                            <h3 class="h6 fw-semibold mb-3">New address</h3>
                            <div class="alert alert-danger small d-none" data-address-error role="alert"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="addrName" class="form-label small fw-semibold">Full name</label>
                                    <input type="text" id="addrName" data-field="name" class="form-control" value="{{ $customer['name'] }}" autocomplete="name" maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label for="addrPhone" class="form-label small fw-semibold">Mobile number</label>
                                    <input type="tel" id="addrPhone" data-field="phone" class="form-control" value="{{ $customer['phone'] }}" autocomplete="tel" inputmode="tel" maxlength="16" placeholder="10-digit mobile">
                                </div>
                                <div class="col-12">
                                    <label for="addrLine1" class="form-label small fw-semibold">House / flat, street</label>
                                    <input type="text" id="addrLine1" data-field="address_line_1" class="form-control" autocomplete="address-line1" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label for="addrLine2" class="form-label small fw-semibold">Area / locality <span class="st-muted fw-normal">(optional)</span></label>
                                    <input type="text" id="addrLine2" data-field="address_line_2" class="form-control" autocomplete="address-line2" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label for="addrLandmark" class="form-label small fw-semibold">Landmark <span class="st-muted fw-normal">(optional)</span></label>
                                    <input type="text" id="addrLandmark" data-field="landmark" class="form-control" maxlength="255">
                                </div>
                                <div class="col-md-4">
                                    <label for="addrPincode" class="form-label small fw-semibold">Pincode</label>
                                    <input type="text" id="addrPincode" data-field="postal_code" class="form-control" inputmode="numeric" maxlength="6" autocomplete="postal-code">
                                </div>
                                <div class="col-md-4">
                                    <label for="addrCity" class="form-label small fw-semibold">City</label>
                                    <input type="text" id="addrCity" data-field="city" class="form-control" autocomplete="address-level2" maxlength="100">
                                </div>
                                <div class="col-md-4">
                                    <label for="addrState" class="form-label small fw-semibold">State</label>
                                    <select id="addrState" data-field="state" class="form-select" autocomplete="address-level1">
                                        <option value="">Choose…</option>
                                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <span class="form-label small fw-semibold d-block">Save as</span>
                                    @foreach (['home' => 'Home', 'office' => 'Office', 'other' => 'Other'] as $value => $label)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="new_address_type" id="type-{{ $value }}" value="{{ $value }}" @checked($value === 'home')>
                                            <label class="form-check-label" for="type-{{ $value }}">{{ $label }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <button type="button" class="btn st-btn st-btn-primary mt-4" data-save-address data-url="{{ route('store.checkout.address.store', array_filter(['buy' => $buyNowCartId])) }}">Save and deliver here</button>
                        </div>
                    </div>
                </section>

                {{-- Payment --}}
                <section class="sc-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="paymentHeading">
                    <h2 class="st-title h4 mb-3 d-flex align-items-center" id="paymentHeading"><span class="sc-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 me-2">2</span>Payment method</h2>
                    @if (! $paymentOptions['online'] && ! $paymentOptions['cod'])
                        <div class="alert alert-warning mb-0">Payments are temporarily unavailable. Please try again later or contact support.</div>
                    @else
                        <div class="row g-3" role="radiogroup" aria-labelledby="paymentHeading">
                            @foreach ($paymentOptions['online'] as $method)
                                <div class="{{ $online > 1 || $paymentOptions['cod_shown'] ? 'col-md-6' : 'col-12' }}">
                                    <label class="st-option">
                                        <input class="form-check-input" type="radio" name="payment_method" value="{{ $method }}" @checked($defaultMethod === $method)>
                                        <strong class="d-block">{{ $online > 1 ? 'Pay with ' . $gatewayNames[$method] : 'Pay online' }}</strong>
                                        <span class="small st-muted">UPI, cards, net banking and wallets{{ $online > 1 ? '' : ' via ' . $gatewayNames[$method] }}</span>
                                        <span class="d-block mt-2 st-text-gold"><i class="bi bi-phone me-1"></i><i class="bi bi-credit-card me-1"></i><i class="bi bi-bank"></i></span>
                                    </label>
                                </div>
                            @endforeach
                            @if ($paymentOptions['cod_shown'])
                            <div class="{{ $online > 1 ? 'col-12' : 'col-md-6' }}">
                                <label class="st-option {{ $paymentOptions['cod'] ? '' : 'is-disabled' }}">
                                    <input class="form-check-input" type="radio" name="payment_method" value="cod" @checked($defaultMethod === 'cod') @disabled(! $paymentOptions['cod'])>
                                    <strong class="d-block">Cash on delivery</strong>
                                    <span class="small st-muted">{{ $paymentOptions['cod'] ? 'Pay in cash or UPI when your order arrives' : 'Not available for this address' }}</span>
                                </label>
                            </div>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4">
                        <label for="orderNotes" class="form-label small fw-semibold">Delivery instructions <span class="st-muted fw-normal">(optional)</span></label>
                        <textarea id="orderNotes" name="order_notes" class="form-control" rows="2" maxlength="1000" placeholder="For example: call before delivery">{{ old('order_notes') }}</textarea>
                    </div>
                </section>
            </div>

            {{-- Summary --}}
            <div class="col-lg-4">
                <aside class="sc-plate ts-offer rounded-4" aria-label="Order summary">
                    <h2 class="ts-gold h4 font-serif text-center mb-3">Order summary</h2>
                    <ul class="sc-lines list-unstyled mb-2">
                        @foreach ($cart['lines'] as $line)
                            <li class="d-flex gap-3 align-items-center mb-3 pe-1">
                                <span class="sc-thumb rounded-3 overflow-hidden flex-shrink-0">
                                    @if ($line['image'])<img src="{{ asset($line['image']) }}" alt="" class="w-100 h-100 object-fit-cover" width="56" height="56" loading="lazy">@endif
                                </span>
                                <span class="flex-grow-1 small min-w-0">
                                    <span class="d-block text-truncate fw-semibold">{{ $line['name'] }}</span>
                                    <span class="ts-soft">Qty {{ $line['quantity'] }}</span>
                                </span>
                                <span class="small fw-semibold text-nowrap">{{ $money($line['line_subtotal']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="sc-line d-flex justify-content-between gap-3 py-2"><span class="ts-soft">Subtotal</span><span>{{ $money($cart['subtotal']) }}</span></div>
                    @if ($cart['tax'] > 0)
                        <div class="sc-line d-flex justify-content-between gap-3 py-2"><span class="ts-soft">Tax{{ $cart['tax_labels'] ? ' (' . implode(', ', array_keys($cart['tax_labels'])) . ')' : '' }}</span><span>{{ $money($cart['tax']) }}</span></div>
                    @endif
                    <div class="sc-line d-flex justify-content-between gap-3 py-2">
                        <span class="ts-soft">Delivery{{ $serviceability ? ' to ' . $serviceability['pincode'] : '' }}</span>
                        <span>{{ $cart['shipping'] > 0 ? $money($cart['shipping']) : 'Free' }}</span>
                    </div>
                    @if ($selectedServiceable)
                        @php [$dMin, $dMax] = $serviceability['days']; @endphp
                        <p class="small ts-open mt-2 mb-0"><i class="bi bi-truck me-1" aria-hidden="true"></i>Arrives by {{ now('Asia/Kolkata')->addWeekdays($dMax)->format('D, d M') }}</p>
                    @endif
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline column-gap-3 mt-3">
                        <span class="fw-semibold">Total</span>
                        <span class="sc-sum font-serif fw-bold">{{ $money($cart['total']) }}</span>
                    </div>

                    <button type="submit" class="btn ts-btn rounded-pill w-100 mt-3 py-3" data-place-order @disabled($noAddresses || ! $selectedServiceable || (! $paymentOptions['online'] && ! $paymentOptions['cod']))>
                        <span data-label-online @class(['d-none' => ! in_array($defaultMethod, $paymentOptions['online'], true)])>Pay {{ $money($cart['total']) }} securely</span>
                        <span data-label-cod @class(['d-none' => in_array($defaultMethod, $paymentOptions['online'], true)])>Place order</span>
                    </button>
                    @if ($noAddresses)
                        <p class="small ts-soft text-center mt-2 mb-0">Add a delivery address to continue.</p>
                    @elseif (! $selectedServiceable)
                        <p class="small sc-warn text-center mt-2 mb-0">{{ $serviceability['message'] ?? 'Choose an address we deliver to.' }}</p>
                    @endif
                    <p class="small ts-soft text-center mt-3 mb-0">By placing your order you agree to our <a href="{{ route('terms') }}" class="ts-link" target="_blank" rel="noopener">terms</a>, <a href="{{ route('privacy') }}" class="ts-link" target="_blank" rel="noopener">privacy policy</a> and <a href="{{ route('refund') }}" class="ts-link" target="_blank" rel="noopener">refund policy</a>.</p>
                </aside>
            </div>
        </div>

        {{-- Phones and tablets: total and pay button stay in reach until the order summary scrolls into view --}}
        @if (! $noAddresses && $selectedServiceable && ($paymentOptions['online'] || $paymentOptions['cod']))
        <div class="pd-bar fixed-bottom d-lg-none" data-pay-bar="[data-place-order]">
            <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
                <div class="lh-sm">
                    <div class="pd-bar-name">Total</div>
                    <strong class="pd-bar-price">{{ $money($cart['total']) }}</strong>
                </div>
                <button type="submit" class="btn pg-btn-gold rounded-pill px-4" data-pay-bar-button>
                    <span data-label-online @class(['d-none' => ! in_array($defaultMethod, $paymentOptions['online'], true)])>Pay securely</span>
                    <span data-label-cod @class(['d-none' => in_array($defaultMethod, $paymentOptions['online'], true)])>Place order</span>
                </button>
            </div>
        </div>
        @endif
    </form>
</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('checkoutForm');
    if (!form) return;

    // Choosing another address reloads totals for that pincode.
    form.querySelectorAll('input[name="delivery_address"]').forEach(input => {
        input.addEventListener('change', () => { window.location.href = input.dataset.addressUrl; });
    });

    form.querySelectorAll('input[name="payment_method"]').forEach(input => {
        input.addEventListener('change', () => {
            const online = input.value !== 'cod';
            form.querySelectorAll('[data-label-online]').forEach(label => label.classList.toggle('d-none', !online));
            form.querySelectorAll('[data-label-cod]').forEach(label => label.classList.toggle('d-none', online));
        });
    });

    // One submit only.
    form.addEventListener('submit', event => {
        const button = form.querySelector('[data-place-order]');
        if (!form.querySelector('input[name="payment_method"]:checked')) {
            event.preventDefault();
            alert('Please choose a payment method.');
            return;
        }
        button.disabled = true;
        form.querySelector('[data-pay-bar-button]')?.setAttribute('disabled', '');
        button.innerHTML = '<span class="spinner-border st-spinner me-2" aria-hidden="true"></span>Placing your order…';
    });

    // Save a new address.
    const box = form.querySelector('[data-address-form]');
    box?.querySelector('[data-save-address]')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        const error = box.querySelector('[data-address-error]');
        const payload = { address_type: form.querySelector('input[name="new_address_type"]:checked')?.value || 'home' };
        box.querySelectorAll('[data-field]').forEach(el => { payload[el.dataset.field] = el.value.trim(); el.classList.remove('is-invalid'); });
        error.classList.add('d-none');
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                Object.keys(data.errors || {}).forEach(field => box.querySelector(`[data-field="${field}"]`)?.classList.add('is-invalid'));
                error.textContent = data.message || 'Please check the highlighted fields.';
                error.classList.remove('d-none');
                return;
            }
            window.location.href = data.redirect;
        } catch (e) {
            error.textContent = 'Could not save the address. Please try again.';
            error.classList.remove('d-none');
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
@endpush
