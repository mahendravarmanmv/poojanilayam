@extends('frontend.store.layout')

@section('title', 'Payment not completed | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@section('store')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="st-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="st-result-icon is-warning mb-3"><i class="bi bi-exclamation-lg" aria-hidden="true"></i></div>
                    <p class="st-eyebrow mb-1">Order {{ $order->order_id }}</p>
                    <h1 class="st-title h2 mb-2">{{ $confirming ? 'We are confirming your payment' : ($canRetry ? 'Your payment was not completed' : 'This order has been closed') }}</h1>
                    <p class="st-muted mb-0">
                        @if ($confirming)
                            Razorpay has accepted your payment and is confirming it with your bank. Please do not pay again. We will email you as soon as it is confirmed.
                        @elseif ($canRetry)
                            No money has been taken for this order. Your items are held
                            @if ($order->payment_due_at) until {{ $order->payment_due_at->timezone('Asia/Kolkata')->format('h:i A \I\S\T') }}@endif, so you can try again.
                        @else
                            The payment window has passed and the items were released. If money left your account, it will be refunded automatically by your bank or {{ $gateway }} within 5–7 business days.
                        @endif
                    </p>
                    @if ($reason)
                        <p class="small text-danger mt-2 mb-0">{{ $reason }}</p>
                    @endif
                </div>

                <div class="d-grid d-sm-flex flex-wrap justify-content-center gap-2 mb-4">
                    @if ($confirming)
                        <a href="{{ route('store.payment.return', $order->order_id) }}" class="btn st-btn st-btn-primary px-4"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Check again</a>
                    @else
                    @if ($canRetry)
                        <a href="{{ route('store.payment.pay', ['order' => $order->order_id, 'method' => $retryMethod]) }}" class="btn st-btn st-btn-primary px-4"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Try payment again</a>
                        @foreach ($otherMethods as $method)
                            <a href="{{ route('store.payment.pay', ['order' => $order->order_id, 'method' => $method]) }}" class="btn st-btn st-btn-outline px-4">Pay with {{ \App\Services\Store\StoreOrderService::gatewayName($method) }} instead</a>
                        @endforeach
                    @endif
                    <form method="post" action="{{ route('store.order.reorder', $order->order_id) }}">
                        @csrf
                        <button type="submit" class="btn st-btn st-btn-outline px-4 w-100">{{ $canRetry ? 'Change order or pay another way' : 'Add these items to cart again' }}</button>
                    </form>
                    @endif
                </div>

                <hr class="st-divider mb-4">
                @include('frontend.store.partials.order-summary', ['order' => $order])

                <p class="small st-muted text-center mt-4 mb-0">
                    Need help? <a href="{{ route('support.index') }}" class="st-text-maroon">Contact support</a> with your order number.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
