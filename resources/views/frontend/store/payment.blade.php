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

                @isset($razorpay)
                    <p class="small st-muted mb-4">Pay by UPI, card, net banking or wallet in Razorpay's secure window.</p>

                    <form method="post" action="{{ route('store.payment.verify', $order->order_id) }}" data-razorpay-form>
                        @csrf
                        <input type="hidden" name="razorpay_payment_id">
                        <input type="hidden" name="razorpay_order_id">
                        <input type="hidden" name="razorpay_signature">
                        <button type="submit" class="btn st-btn st-btn-primary w-100">
                            <i class="bi bi-lock-fill me-2" aria-hidden="true"></i><span data-pay-label>Pay {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }} securely</span>
                        </button>
                    </form>
                    <p class="small text-danger mt-3 mb-0 d-none" role="alert" data-pay-message></p>
                @else
                <p class="small st-muted mb-4">You will pay on PayU's secure page by UPI, card or net banking, then come straight back here.</p>

                @include('frontend.payments._payu-form', [
                    'payuForm' => $payuForm,
                    'buttonClass' => 'btn st-btn st-btn-primary w-100',
                    'buttonLabel' => 'Pay ' . $currencySymbol . number_format((float) $order->total_amount, 2) . ' securely',
                ])
                @endisset

                @if ($order->payment_due_at)
                    <p class="small st-muted mt-3 mb-0">Your items are held until {{ $order->payment_due_at->timezone('Asia/Kolkata')->format('h:i A') }} IST.</p>
                @endif

                <hr class="st-divider my-4">
                <div class="d-flex justify-content-center gap-3 small st-muted">
                    <span><i class="bi bi-lock me-1" aria-hidden="true"></i>256-bit encryption</span>
                    <span>Powered by {{ isset($razorpay) ? 'Razorpay' : 'PayU' }}</span>
                </div>
                <a href="{{ route('store.payment.failed', $order->order_id) }}" class="d-inline-block small st-muted mt-3">Cancel and choose another way to pay</a>
            </div>
        </div>
    </div>
</div>
@endsection

@isset($razorpay)
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(() => {
    const form = document.querySelector('[data-razorpay-form]');
    const button = form.querySelector('button');
    const label = form.querySelector('[data-pay-label]');
    const message = document.querySelector('[data-pay-message]');
    const payText = label.textContent;
    const options = @json($razorpay);
    let paid = false;

    const show = text => {
        message.textContent = text;
        message.classList.toggle('d-none', !text);
    };

    // Razorpay hands the signed result here; our server checks it before the order is confirmed.
    options.handler = result => {
        paid = true;
        ['razorpay_payment_id', 'razorpay_order_id', 'razorpay_signature'].forEach(name => { form.elements[name].value = result[name] || ''; });
        label.textContent = 'Confirming your payment…';
        button.disabled = true;
        form.submit();
    };
    options.modal = {
        confirm_close: true,
        ondismiss: () => {
            if (paid) return;
            button.disabled = false;
            label.textContent = payText;
        },
    };

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (typeof window.Razorpay === 'undefined') {
            show('The payment window could not load. Please check your connection and refresh this page.');
            return;
        }
        show('');
        button.disabled = true;
        label.textContent = 'Opening secure payment…';
        const checkout = new window.Razorpay(options);
        checkout.on('payment.failed', response => show(response.error?.description || 'The payment did not go through. Please try again.'));
        checkout.open();
    });
})();
</script>
@endpush
@endisset
