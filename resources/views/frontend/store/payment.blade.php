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

                <div class="small st-muted mb-4" id="paymentStatus" role="status" aria-live="polite">
                    <span class="spinner-border st-spinner me-2" aria-hidden="true"></span>Opening secure Cashfree checkout…
                </div>

                <button type="button" id="payButton" class="btn st-btn st-btn-primary w-100 d-none">
                    Pay {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                </button>

                @if ($order->payment_due_at)
                    <p class="small st-muted mt-3 mb-0">Your items are held until {{ $order->payment_due_at->timezone(config('app.timezone'))->format('h:i A') }}.</p>
                @endif

                <hr class="st-divider my-4">
                <div class="d-flex justify-content-center gap-3 small st-muted">
                    <span><i class="bi bi-lock me-1" aria-hidden="true"></i>256-bit encryption</span>
                    <span>Powered by Cashfree</span>
                </div>
                <a href="{{ route('store.payment.failed', $order->order_id) }}" class="d-inline-block small st-muted mt-3">Cancel and choose another way to pay</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
(() => {
    const sessionId = @json($paymentSessionId);
    const mode = @json($cashfreeMode);
    const status = document.getElementById('paymentStatus');
    const button = document.getElementById('payButton');

    const showButton = message => {
        status.textContent = message;
        button.classList.remove('d-none');
    };

    const open = async () => {
        if (!sessionId || typeof Cashfree !== 'function') {
            showButton('Could not load the payment window. Please try again.');
            return;
        }
        try {
            const cashfree = Cashfree({ mode });
            // Cashfree redirects back to our return URL, where the payment is verified server side.
            await cashfree.checkout({ paymentSessionId: sessionId, redirectTarget: '_self' });
        } catch (error) {
            console.error(error);
            showButton('The payment window was closed. You can try again.');
        }
    };

    button.addEventListener('click', open);
    open();
})();
</script>
@endpush
