@extends('frontend.store.layout')

@section('title', 'Your cart | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@php
    $money = fn ($amount) => $cart['currency_symbol'] . number_format((float) $amount, 2);
    $hasProblems = ! empty($cart['problems']);
    $threshold = $cart['free_shipping_threshold'];
    $isEmpty = empty($cart['lines']);
@endphp

@section('store')
@include('frontend.poojas._temple-art')
<div class="sc-page" data-cart-page>

    @if ($isEmpty)
        <div class="container py-4 py-lg-5">
            <div class="sc-empty rounded-4 text-center px-3 py-4 py-lg-5 mb-3 mb-lg-4">
                <span class="sc-lamp-big position-relative d-inline-block" aria-hidden="true">
                    <svg class="position-absolute top-0 start-0 w-100 h-100"><use href="#tsBowl"/></svg>
                    <span class="ts-flame position-absolute top-0 start-0 w-100 h-100"><svg class="w-100 h-100 d-block"><use href="#tsFlame"/></svg></span>
                </span>
                <h1 class="st-title h2 mt-2 mb-2">Your cart is empty</h1>
                <p class="sc-soft mb-4">Browse our pooja essentials and add what you need for your next ritual.</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('store.index') }}" class="btn ts-btn rounded-pill px-4 py-2">Start shopping <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    @if (! empty($wishlistIds))
                        <a href="{{ route('store.wishlist') }}" class="btn st-btn st-btn-outline rounded-pill d-inline-flex align-items-center px-4 py-2"><i class="bi bi-heart me-2" aria-hidden="true"></i>View wishlist</a>
                    @endif
                </div>
            </div>
            <div class="row g-3 g-lg-4 justify-content-center">
                @foreach ([
                    ['store.index', 'store-gift-bag', 'Pooja store', 'Samagri, diyas, idols and kits'],
                    ['pooja.index', 'poojas-temple', 'Book a pooja', 'Vedic rituals for every occasion'],
                    ['priest.index', 'priests-havan', 'Find a priest', 'Verified pandits near you'],
                ] as [$to, $art, $name, $hint])
                    <div class="col-md-4">
                        <a href="{{ route($to) }}" class="sc-door d-flex align-items-center gap-3 h-100 rounded-4 p-3 text-decoration-none">
                            <img src="{{ asset("images/menu/{$art}.webp") }}" alt="" width="84" height="84" class="object-fit-contain flex-shrink-0" loading="lazy">
                            <span class="min-w-0"><span class="d-block h5 font-serif mb-1">{{ $name }}</span><span class="d-block small sc-soft">{{ $hint }}</span></span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="container py-4 py-lg-5">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 mb-4">
                <div class="text-center text-md-start">
                    <h1 class="st-title h2 mb-1">Your cart</h1>
                    <p class="sc-soft mb-0"><span data-cart-item-count>{{ $cart['item_count'] }} {{ \Illuminate\Support\Str::plural('item', $cart['item_count']) }}</span> for your pooja</p>
                </div>
                @include('frontend.store.partials.steps', ['current' => 1])
            </div>
            <div class="row g-4">
                <div class="col-lg-8">
                    <h2 class="visually-hidden">Items in your cart</h2>
                    <div class="alert alert-warning border-0 rounded-4 small mb-3 {{ $hasProblems ? '' : 'd-none' }}" data-problem-note role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Some items need your attention before you can check out.
                    </div>

                    <div class="d-grid gap-3">
                        @foreach ($cart['lines'] as $line)
                            <div class="sc-item rounded-4 p-3 {{ $line['problem'] ? 'has-problem' : '' }}" data-cart-item="{{ $line['cart_item_id'] }}">
                                <a href="{{ route('store.product', $line['slug']) }}" class="sc-photo rounded-3 d-flex align-items-center justify-content-center overflow-hidden" tabindex="-1" aria-hidden="true">
                                    @if ($line['image'])
                                        <img src="{{ asset($line['image']) }}" alt="" class="w-100 h-100 object-fit-cover" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" width="104" height="104">
                                    @else
                                        <i class="bi bi-flower2 fs-3"></i>
                                    @endif
                                </a>

                                <div class="sc-info">
                                    <div class="sc-cat fw-semibold text-uppercase">{{ $line['category'] }}</div>
                                    <h3 class="h6 font-serif lh-sm my-1"><a href="{{ route('store.product', $line['slug']) }}" class="sc-name text-decoration-none text-break">{{ $line['name'] }}</a></h3>
                                    <div class="small sc-soft">
                                        <span class="fw-semibold">{{ $money($line['unit_price']) }}</span>
                                        @if ($line['compare_at'])<del class="ms-1">{{ $money($line['compare_at']) }}</del>@endif
                                        each
                                    </div>
                                </div>

                                <div class="st-qty sc-qty">
                                    <button type="button" data-qty-step="-1" aria-label="Decrease quantity of {{ $line['name'] }}"><i class="bi bi-dash" aria-hidden="true"></i></button>
                                    <label class="visually-hidden" for="qty-{{ $line['cart_item_id'] }}">Quantity of {{ $line['name'] }}</label>
                                    <input type="number" id="qty-{{ $line['cart_item_id'] }}" data-cart-qty value="{{ $line['quantity'] }}" min="1" max="{{ min($line['available'] ?? $maxQuantity, $maxQuantity) ?: 1 }}" inputmode="numeric">
                                    <button type="button" data-qty-step="1" aria-label="Increase quantity of {{ $line['name'] }}"><i class="bi bi-plus" aria-hidden="true"></i></button>
                                </div>

                                <div class="sc-total fw-bold text-nowrap" data-line-subtotal>{{ $money($line['line_subtotal']) }}</div>

                                <button type="button" class="sc-remove btn btn-sm rounded-pill" data-cart-remove aria-label="Remove {{ $line['name'] }}">
                                    <i class="bi bi-trash3" aria-hidden="true"></i><span class="d-none d-md-inline ms-1">Remove</span>
                                </button>

                                <div class="sc-note small {{ $line['problem'] ? '' : 'd-none' }}" data-line-problem role="alert">{{ $line['problem'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('store.index') }}" class="d-inline-block mt-3 py-2 small fw-semibold st-text-maroon"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Continue shopping</a>
                </div>

                <div class="col-lg-4">
                    <aside class="sc-plate ts-offer rounded-4" aria-label="Order summary">
                        <h2 class="ts-gold h4 font-serif text-center mb-3">Order summary</h2>

                        @if ($threshold > 0 && $cart['has_physical_items'])
                            <div class="mb-3 {{ $cart['amount_to_free_shipping'] > 0 ? '' : 'd-none' }}" data-free-shipping-note>
                                <p class="small mb-1">Add <strong class="ts-gold" data-free-shipping-amount>{{ $money($cart['amount_to_free_shipping']) }}</strong> more for free delivery.</p>
                                <progress class="sc-free w-100 d-block" max="{{ $threshold }}" value="{{ $cart['subtotal'] }}" data-free-shipping-bar aria-hidden="true"></progress>
                            </div>
                        @endif

                        <div class="sc-line d-flex justify-content-between gap-3 py-2"><span class="ts-soft">Subtotal</span><span data-summary="subtotal">{{ $money($cart['subtotal']) }}</span></div>
                        @if ($cart['tax'] > 0 || ! empty($cart['tax_labels']))
                            <div class="sc-line d-flex justify-content-between gap-3 py-2"><span class="ts-soft">Tax{{ $cart['tax_labels'] ? ' (' . implode(', ', array_keys($cart['tax_labels'])) . ')' : '' }}</span><span data-summary="tax">{{ $money($cart['tax']) }}</span></div>
                        @endif
                        <div class="sc-line d-flex justify-content-between gap-3 py-2"><span class="ts-soft">Delivery</span><span data-summary="shipping">{{ $cart['shipping'] > 0 ? $money($cart['shipping']) : 'Free' }}</span></div>
                        <p class="small ts-soft mt-2 mb-3">Final delivery charge is confirmed for your pincode at checkout.</p>

                        <div class="d-flex flex-wrap justify-content-between align-items-baseline column-gap-3">
                            <span class="fw-semibold">Total</span>
                            <span class="sc-sum font-serif fw-bold" data-summary="total">{{ $money($cart['total']) }}</span>
                        </div>

                        <a href="{{ route('store.checkout') }}"
                           class="btn ts-btn rounded-pill w-100 mt-3 py-3 {{ $hasProblems ? 'disabled' : '' }}"
                           aria-disabled="{{ $hasProblems ? 'true' : 'false' }}"
                           data-checkout-button>
                            Proceed to checkout <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>

                        <div class="d-flex flex-wrap justify-content-center column-gap-3 mt-3 small ts-soft">
                            <span><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Secure checkout</span>
                            @if (app(\App\Services\Store\StoreSettings::class)->codEnabled())<span><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>COD available</span>@endif
                        </div>
                    </aside>
                </div>
            </div>
        </div>

        {{-- Phones and tablets: total and checkout stay in reach until the summary scrolls into view --}}
        <div class="pd-bar fixed-bottom d-lg-none" data-cart-bar>
            <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
                <div class="lh-sm">
                    <div class="pd-bar-name">Total</div>
                    <strong class="pd-bar-price" data-summary="total">{{ $money($cart['total']) }}</strong>
                </div>
                <a href="{{ route('store.checkout') }}"
                   class="btn pg-btn-gold rounded-pill d-inline-flex align-items-center px-4 {{ $hasProblems ? 'disabled' : '' }}"
                   aria-disabled="{{ $hasProblems ? 'true' : 'false' }}"
                   data-checkout-button>Checkout <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
            </div>
        </div>
    @endif
</div>
@endsection
