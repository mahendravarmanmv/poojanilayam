@extends('layouts.app')

@section('title', 'Secure Payment | Pooja Go')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')

<section class="bg-pn-cream py-5">
    <div class="container">

        <div class="row justify-content-center">

            <div class="col-12 col-md-8 col-lg-6">

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">

                    <div class="card-body p-4 p-md-5 text-center">

                        <div class="mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success pg-size-72">

                                <i class="bi bi-shield-lock-fill fs-2"></i>

                            </div>
                        </div>

                        <h1 class="font-serif text-pn-brown h3 mb-2">
                            Secure Payment
                        </h1>

                        <p class="text-secondary mb-4">
                            Complete your pooja booking payment securely.
                        </p>

                        <div class="bg-light rounded-4 p-4 mb-4">

                            <div class="small text-secondary mb-2">
                                Booking Reference
                            </div>

                            <h5 class="fw-semibold mb-3">
                                {{ $payment->booking->booking_id }}
                            </h5>

                            <div class="small text-secondary mb-2">
                                Amount to Pay
                            </div>

                            <h2 class="text-pn-primary fw-bold mb-0">
                                ₹{{ number_format((float) $payment->amount, 2) }}
                            </h2>

                        </div>

                        <p class="small text-secondary mb-4">
                            You will be taken to PayU's secure page to pay by UPI, card or net banking,
                            then brought back here automatically.
                        </p>

                        @include('frontend.payments._payu-form', ['payuForm' => $payuForm])

                        <div class="small text-secondary mt-4">
                            <i class="bi bi-shield-check me-1"></i>
                            Secure payment powered by PayU
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</section>

@endsection
