@extends('layouts.app')

@php
    $state = match (true) {
        $donation->status === 'successful' => 'success',
        in_array($donation->status, ['failed', 'cancelled'], true) => 'failed',
        default => 'pending',
    };

    $copy = [
        'success' => [
            'title' => 'Thank you for your donation',
            'eyebrow' => 'Payment successful',
            'lead' => 'Your gift has been received. A child will smile because of you today.',
            'icon' => 'bi-check-lg',
            'status' => 'Paid',
        ],
        'pending' => [
            'title' => 'We are confirming your payment',
            'eyebrow' => 'Payment pending',
            'lead' => 'Your bank has not confirmed the payment yet. This usually takes a few minutes. Refresh this page to check again.',
            'icon' => 'bi-hourglass-split',
            'status' => 'Pending',
        ],
        'failed' => [
            'title' => 'Your payment did not go through',
            'eyebrow' => 'Payment not completed',
            'lead' => 'No money was taken. If an amount was debited, your bank will reverse it automatically. You can try again below.',
            'icon' => 'bi-x-lg',
            'status' => 'Not paid',
        ],
    ][$state];

    // $isDonor (DonationReceiptAccess): anyone else sees no name, amount, message, PAN or numbers.
    if (! $isDonor) {
        $copy = [
            'success' => ['title' => 'Donation received', 'lead' => 'Thank you. The payment for this donation is confirmed.'],
            'pending' => ['lead' => 'The bank has not confirmed the payment yet. This usually takes a few minutes. Refresh this page to check again.'],
            'failed' => ['title' => 'The payment did not go through', 'lead' => 'If an amount was debited, the bank will reverse it automatically.'],
        ][$state] + $copy;
    }
@endphp

@section('title', $copy['title'] . ' | Pooja Go')
@section('meta_description', 'Your donation status and receipt on Pooja Go.')

@push('head')
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
@endpush

@section('content')
<section class="don-page-head don-page-head--tall text-center">
    <div class="container">
        <div class="don-result__badge don-result__badge--{{ $state }}">
            <i class="bi {{ $copy['icon'] }}"></i>
        </div>
        <span class="don-eyebrow don-eyebrow--both d-inline-flex align-items-center fw-semibold text-uppercase">{{ $copy['eyebrow'] }}</span>
        <h1 class="don-title don-serif fw-bold">{{ $copy['title'] }}</h1>
        <p class="don-lead don-lead--narrow mx-auto mb-0">{{ $copy['lead'] }}</p>
    </div>
</section>

<section class="py-5 don-bg-ivory">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-7">
                @if($isDonor)
                <div class="don-receipt bg-white overflow-hidden">
                    <div class="don-receipt__head d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary d-block">{{ $donation->receipt ? 'Receipt number' : 'Reference' }}</small>
                            <strong class="text-pn-red fs-5">{{ $donation->receipt?->receipt_number ?? $donation->reference_id }}</strong>
                        </div>
                        <span class="don-status don-status--{{ $state }} d-inline-flex align-items-center rounded-pill fw-semibold">
                            <i class="bi {{ $state === 'success' ? 'bi-check-circle-fill' : ($state === 'failed' ? 'bi-x-circle-fill' : 'bi-clock-fill') }}"></i>
                            {{ $copy['status'] }}
                        </span>
                    </div>
                    <div class="don-receipt__body">
                        <dl>
                            <dt>Amount</dt>
                            <dd class="text-pn-red fs-5">₹{{ number_format((float) $donation->amount, 2) }}</dd>

                            <dt>Occasion</dt>
                            <dd>{{ $donation->donationType?->name ?? $donation->purpose ?? 'Donation' }}</dd>

                            @if($donation->donationCampaign)
                                <dt>Campaign</dt>
                                <dd>{{ $donation->donationCampaign->name }}</dd>
                            @endif

                            <dt>Donor</dt>
                            <dd>{{ $donation->donor_name }}</dd>

                            <dt>Donation ID</dt>
                            <dd>{{ $donation->donation_id }}</dd>

                            @if($donation->receipt)
                                <dt>Reference</dt>
                                <dd>{{ $donation->reference_id }}</dd>
                            @endif

                            @if($donation->payment_reference)
                                <dt>Payment ID</dt>
                                <dd>{{ $donation->payment_reference }}</dd>
                            @endif

                            <dt>{{ $donation->paid_at ? 'Paid on' : 'Date' }}</dt>
                            <dd>{{ $donation->receiptDate() }}</dd>

                            @if($donation->pan)
                                <dt>PAN</dt>
                                <dd>{{ $donation->maskedPan() }}</dd>
                            @endif

                            @if($donation->donor_message)
                                <dt>Dedication</dt>
                                <dd class="fw-normal fst-italic">“{{ $donation->donor_message }}”</dd>
                            @endif
                        </dl>
                    </div>
                </div>
                @else
                <div class="don-receipt bg-white overflow-hidden text-center p-4 p-md-5">
                    <span class="don-status don-status--{{ $state }} d-inline-flex align-items-center rounded-pill fw-semibold mb-3">{{ $copy['status'] }}</span>
                    <p class="mb-4">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>To protect the donor's privacy, the details are not shown here.
                        @if($emailed)
                            The receipt is emailed to the donor; the link in that email opens it in full.
                        @endif
                    </p>
                    <a href="{{ route('dashboard.donations') }}" class="don-btn don-btn--primary d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold" rel="nofollow">{{ auth()->check() ? 'Open My Donations' : 'Sign in to My Donations' }}</a>
                </div>
                @endif

                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4 don-no-print">
                    @if(! $isDonor && $state !== 'pending')
                        <a href="{{ route('donation.index') }}" class="don-btn don-btn--ghost d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">Back to donations</a>
                    @elseif($state === 'success')
                        <button type="button" class="don-btn don-btn--primary d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold" onclick="window.print()">
                            <i class="bi bi-printer"></i> Print receipt
                        </button>
                        <a href="{{ route('donation.index') }}" class="don-btn don-btn--ghost d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">Back to donations</a>
                    @elseif($state === 'failed')
                        <a href="{{ route('donation.donate', ['donation_type_id' => $donation->donation_type_id, 'amount' => (int) $donation->amount]) }}"
                           class="don-btn don-btn--primary d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                            <i class="bi bi-arrow-repeat"></i> Try again
                        </a>
                        <a href="{{ route('support.contact') }}" class="don-btn don-btn--ghost d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">Contact support</a>
                    @else
                        <a href="{{ request()->fullUrl() }}" class="don-btn don-btn--primary d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">
                            <i class="bi bi-arrow-clockwise"></i> Check status again
                        </a>
                        <a href="{{ route('donation.index') }}" class="don-btn don-btn--ghost d-inline-flex align-items-center justify-content-center rounded-pill fw-semibold">Back to donations</a>
                    @endif
                </div>

                @if($isDonor && $state === 'success')
                    <p class="text-center small text-secondary mt-4 mb-0">
                        A copy of these details is saved with your donation. Keep the receipt number for your records.
                    </p>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
