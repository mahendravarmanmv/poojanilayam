@extends('frontend.store.layout')

@section('title', 'Order confirmed | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@php
    $paid = $order->payment_status === 'paid';
    $cod = $order->payment_method === 'cod';
    $cancelled = $order->status === 'cancelled';
@endphp

@section('store')
<div class="container py-4 py-lg-5">
    <div class="st-steps mb-4 justify-content-center" aria-label="Checkout progress">
        <span class="st-step is-done"><span class="st-step-dot"><i class="bi bi-check" aria-hidden="true"></i></span> Cart</span>
        <span class="st-step-line" aria-hidden="true"></span>
        <span class="st-step is-done"><span class="st-step-dot"><i class="bi bi-check" aria-hidden="true"></i></span> Address & payment</span>
        <span class="st-step-line" aria-hidden="true"></span>
        <span class="st-step is-current" aria-current="step"><span class="st-step-dot">3</span> Confirmation</span>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="st-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="st-result-icon {{ $cancelled ? 'is-warning' : 'is-success' }} mb-3">
                        <i class="bi {{ $cancelled ? 'bi-exclamation-lg' : 'bi-check-lg' }}" aria-hidden="true"></i>
                    </div>
                    <p class="st-eyebrow mb-1">Order {{ $order->order_id }}</p>
                    <h1 class="st-title h2 mb-2">
                        {{ $cancelled ? 'This order was cancelled' : 'Thank you, your order is confirmed' }}
                    </h1>
                    <p class="st-muted mb-0">
                        @if ($cancelled)
                            Your payment was received after the order closed. Our team will contact you about delivery or a refund.
                        @elseif ($cod)
                            Please keep {{ '₹' . number_format((float) $order->total_amount, 2) }} ready in cash or UPI when it arrives.
                        @else
                            We have received your payment of {{ '₹' . number_format((float) $order->total_amount, 2) }}.
                        @endif
                        We will let you know when it ships.
                    </p>
                </div>

                <div class="row g-3 text-center small mb-4">
                    <div class="col-6 col-md-3"><div class="st-muted">Placed on</div><div class="fw-semibold">{{ optional($order->placed_at ?? $order->created_at)->timezone('Asia/Kolkata')?->format('d M Y') }}</div></div>
                    <div class="col-6 col-md-3"><div class="st-muted">Payment</div><div class="fw-semibold">{{ $cod ? 'Cash on delivery' : 'Paid online' }}</div></div>
                    <div class="col-6 col-md-3"><div class="st-muted">Status</div><div class="fw-semibold">{{ $paid ? 'Paid' : 'Due on delivery' }}</div></div>
                    <div class="col-6 col-md-3"><div class="st-muted">Total</div><div class="fw-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</div></div>
                </div>

                <hr class="st-divider mb-4">

                @include('frontend.store.partials.order-summary', ['order' => $order])

                <div class="d-flex flex-wrap justify-content-center gap-2 mt-5">
                    <a href="{{ route('orders.track', $order->order_id) }}" class="btn st-btn st-btn-primary"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Track order</a>
                    <a href="{{ route('orders.show', $order->order_id) }}" class="btn st-btn st-btn-outline">Order details</a>
                    <a href="{{ route('store.index') }}" class="btn st-btn st-btn-outline">Continue shopping</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
