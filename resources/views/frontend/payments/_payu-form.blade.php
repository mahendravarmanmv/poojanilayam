{{--
    Signed PayU hosted-checkout form. $payuForm = PayuPaymentService::checkoutForm(...).
    The button posts the devotee to PayU's secure page; no card or bank details touch our site.
--}}
<form method="POST" action="{{ $payuForm['action'] }}" class="{{ $formClass ?? '' }}" data-payu-form>
    @foreach ($payuForm['fields'] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <button type="submit" class="{{ $buttonClass ?? 'btn btn-pn-primary btn-lg w-100 rounded-3' }}">
        <i class="bi bi-lock-fill me-2" aria-hidden="true"></i>{{ $buttonLabel ?? 'Pay Now' }}
    </button>
</form>
