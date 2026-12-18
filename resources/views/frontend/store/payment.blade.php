@extends('frontend.store.layout')

@section('title', 'Secure payment | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@section('store')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="st-card p-4 p-md-5 text-center">
                <div class="st-result-icon is-warning mb-3"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
                <h1 class="st-title h3">Complete your payment</h1>
                <p class="st-muted mb-4">
                    Order <strong>{{ $order->order_id }}</strong> ·
                    {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                </p>

                <p class="small st-muted mb-4">You will pay on PayU's secure page by UPI, card or net banking, then come straight back here.</p>

                @include('frontend.payments._payu-form', [
                    'payuForm' => $payuForm,
                    'buttonClass' => 'btn st-btn st-btn-primary w-100',
                    'buttonLabel' => 'Pay ' . $currencySymbol . number_format((float) $order->total_amount, 2) . ' securely',
                ])

                @if ($order->payment_due_at)
                    <p class="small st-muted mt-3 mb-0">Your items are held until {{ $order->payment_due_at->timezone(config('app.timezone'))->format('h:i A') }}.</p>
                @endif

                <hr class="st-divider my-4">
                <div class="d-flex justify-content-center gap-3 small st-muted">
                    <span><i class="bi bi-lock me-1" aria-hidden="true"></i>256-bit encryption</span>
                    <span>Powered by PayU</span>
                </div>
                <a href="{{ route('store.payment.failed', $order->order_id) }}" class="d-inline-block small st-muted mt-3">Cancel and choose another way to pay</a>
            </div>
        </div>
    </div>
</div>
@endsection
