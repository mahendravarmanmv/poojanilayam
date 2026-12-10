@extends('frontend.store.layout')

@section('title', 'Your cart | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@php
    $money = fn ($amount) => $cart['currency_symbol'] . number_format((float) $amount, 2);
    $hasProblems = ! empty($cart['problems']);
    $threshold = $cart['free_shipping_threshold'];
@endphp

@section('store')
<div class="container py-4 py-lg-5" data-cart-page>
    <div class="st-steps mb-4" aria-label="Checkout progress">
        <span class="st-step is-current"><span class="st-step-dot">1</span> Cart</span>
        <span class="st-step-line" aria-hidden="true"></span>
        <span class="st-step"><span class="st-step-dot">2</span> Address & payment</span>
        <span class="st-step-line" aria-hidden="true"></span>
        <span class="st-step"><span class="st-step-dot">3</span> Confirmation</span>
    </div>

    @if (empty($cart['lines']))
        <div class="st-card st-empty">
            <div class="st-empty-icon"><i class="bi bi-bag-heart" aria-hidden="true"></i></div>
            <h1 class="st-title h3">Your cart is empty</h1>
            <p class="st-muted mb-4">Browse our collection of pooja essentials and add what you need for your next ritual.</p>
            <a href="{{ route('store.index') }}" class="btn st-btn st-btn-primary px-4">Start shopping</a>
            @if (! empty($wishlistIds))
                <a href="{{ route('store.wishlist') }}" class="btn st-btn st-btn-outline px-4 ms-2">View wishlist</a>
            @endif
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="st-card p-3 p-md-4">
                    <div class="d-flex align-items-baseline justify-content-between mb-1">
                        <h1 class="st-title h3 mb-0">Your cart</h1>
                        <span class="small st-muted" data-cart-item-count>{{ $cart['item_count'] }} {{ \Illuminate\Support\Str::plural('item', $cart['item_count']) }}</span>
                    </div>

                    <div class="alert alert-warning border-0 small mt-3 mb-0 {{ $hasProblems ? '' : 'd-none' }}" data-problem-note role="alert">
                        Some items need your attention before you can check out.
                    </div>

                    @foreach ($cart['lines'] as $line)
                        <div class="st-line-item {{ $line['problem'] ? 'has-problem' : '' }}" data-cart-item="{{ $line['cart_item_id'] }}">
                            <a href="{{ route('store.product', $line['slug']) }}" class="st-line-thumb" tabindex="-1" aria-hidden="true">
                                @if ($line['image'])
                                    <img src="{{ asset($line['image']) }}" alt="" loading="lazy" width="104" height="104">
                                @else
                                    <span class="st-placeholder fs-4"><i class="bi bi-flower2"></i></span>
                                @endif
                            </a>
                            <div class="min-w-0">
                                <div class="d-flex justify-content-between gap-3">
                                    <div class="min-w-0">
                                        <div class="st-product-category">{{ $line['category'] }}</div>
                                        <h2 class="h6 st-serif mb-1 mt-1"><a href="{{ route('store.product', $line['slug']) }}" class="text-reset">{{ $line['name'] }}</a></h2>
                                        <div class="small">
                                            <span class="fw-semibold">{{ $money($line['unit_price']) }}</span>
                                            @if ($line['compare_at'])<span class="st-price-was">{{ $money($line['compare_at']) }}</span>@endif
                                            <span class="st-muted"> each</span>
                                        </div>
                                    </div>
                                    <div class="text-end fw-bold text-nowrap" data-line-subtotal>{{ $money($line['line_subtotal']) }}</div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-3">
                                    <div class="st-qty st-qty-sm">
                                        <button type="button" data-qty-step="-1" aria-label="Decrease quantity of {{ $line['name'] }}"><i class="bi bi-dash" aria-hidden="true"></i></button>
                                        <label class="visually-hidden" for="qty-{{ $line['cart_item_id'] }}">Quantity of {{ $line['name'] }}</label>
                                        <input type="number" id="qty-{{ $line['cart_item_id'] }}" data-cart-qty value="{{ $line['quantity'] }}" min="1" max="{{ min($line['available'] ?? $maxQuantity, $maxQuantity) ?: 1 }}" inputmode="numeric">
                                        <button type="button" data-qty-step="1" aria-label="Increase quantity of {{ $line['name'] }}"><i class="bi bi-plus" aria-hidden="true"></i></button>
                                    </div>
                                    <button type="button" class="btn btn-link btn-sm st-muted text-decoration-none" data-cart-remove>
                                        <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove<span class="visually-hidden"> {{ $line['name'] }}</span>
                                    </button>
                                </div>
                                <div class="small text-danger mt-2 {{ $line['problem'] ? '' : 'd-none' }}" data-line-problem role="alert">{{ $line['problem'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('store.index') }}" class="d-inline-block mt-3 small st-text-maroon"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Continue shopping</a>
            </div>

            <div class="col-lg-4">
                <aside class="st-card st-summary p-4" aria-label="Order summary">
                    <h2 class="st-title h5 mb-3">Order summary</h2>

                    @if ($threshold > 0 && $cart['has_physical_items'])
                        <div class="mb-3 {{ $cart['amount_to_free_shipping'] > 0 ? '' : 'd-none' }}" data-free-shipping-note>
                            <p class="small mb-2">Add <strong data-free-shipping-amount>{{ $money($cart['amount_to_free_shipping']) }}</strong> more for free delivery.</p>
                            <div class="st-progress" aria-hidden="true"><span style="width: {{ min(100, round($cart['subtotal'] / $threshold * 100)) }}%"></span></div>
                        </div>
                    @endif

                    <div class="st-summary-row"><span class="st-muted">Subtotal</span><span data-summary="subtotal">{{ $money($cart['subtotal']) }}</span></div>
                    @if ($cart['tax'] > 0 || ! empty($cart['tax_labels']))
                        <div class="st-summary-row"><span class="st-muted">Tax{{ $cart['tax_labels'] ? ' (' . implode(', ', array_keys($cart['tax_labels'])) . ')' : '' }}</span><span data-summary="tax">{{ $money($cart['tax']) }}</span></div>
                    @endif
                    <div class="st-summary-row"><span class="st-muted">Delivery</span><span data-summary="shipping">{{ $cart['shipping'] > 0 ? $money($cart['shipping']) : 'Free' }}</span></div>
                    <p class="small st-muted mb-0">Final delivery charge is confirmed for your pincode at checkout.</p>

                    <div class="st-summary-total">
                        <span class="fw-semibold">Total</span>
                        <span class="st-amount" data-summary="total">{{ $money($cart['total']) }}</span>
                    </div>

                    <a href="{{ route('store.checkout') }}"
                       class="btn st-btn st-btn-primary w-100 mt-4 {{ $hasProblems ? 'disabled' : '' }}"
                       aria-disabled="{{ $hasProblems ? 'true' : 'false' }}"
                       data-checkout-button>
                        Proceed to checkout <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>

                    <div class="d-flex justify-content-center gap-3 mt-3 small st-muted">
                        <span><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Secure checkout</span>
                        @if (app(\App\Services\Store\StoreSettings::class)->codEnabled())<span><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>COD available</span>@endif
                    </div>
                </aside>
            </div>
        </div>
    @endif
</div>
@endsection
