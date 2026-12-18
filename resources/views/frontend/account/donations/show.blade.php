@extends('frontend.account.layout')

@php
    $tz = \App\Services\Account\CustomerAccount::TZ;
    [$label, $tone] = \App\Services\Account\CustomerAccount::donationStatus($donation->status);
    $paid = \App\Services\Account\CustomerAccount::isDonationPaid($donation);
    $payment = $donation->payments->where('payment_status', 'paid')->sortByDesc('id')->first() ?? $donation->payments->sortByDesc('id')->first();
    $pan = $donation->pan ? str_repeat('•', max(0, strlen($donation->pan) - 4)) . substr($donation->pan, -4) : null;
    $amountWords = class_exists(\NumberFormatter::class)
        ? ucfirst((new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT))->format((int) $donation->amount)) . ' rupees only'
        : null;
@endphp

@section('account_nav', 'donations')
@section('account_title', 'Donation ' . $donation->donation_id)
@section('account_heading', $paid ? 'Donation receipt' : 'Donation details')
@section('account_lead', $donation->donationType?->name ?? 'Donation')

@section('account_actions')
    <a href="{{ route('dashboard.donations') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All donations</a>
@endsection

@section('account_content')
    <article class="ac-card rounded-4 overflow-hidden">
        <header class="ac-next p-4 p-md-5 text-center rounded-0 border-0">
            <div class="position-relative">
                <img src="{{ asset('images/favicon.png') }}" alt="" width="48" height="48" class="mb-2">
                <p class="ac-next-soft ac-kicker text-uppercase fw-semibold mb-1">{{ $paid ? 'Receipt of offering' : 'Offering' }}</p>
                <p class="ac-next-title font-serif mb-1 ac-num">₹{{ number_format((float) $donation->amount, 2) }}</p>
                @if ($paid && $amountWords)<p class="ac-next-soft small mb-0">{{ $amountWords }}</p>@endif
            </div>
        </header>

        <div class="p-3 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <p class="ac-muted small mb-0">{{ $donation->receipt?->receipt_number ? 'Receipt no.' : 'Donation ID' }}</p>
                    <p class="fw-semibold mb-0">{{ $donation->receipt?->receipt_number ?? $donation->donation_id }}</p>
                </div>
                <x-account.badge :tone="$tone" :label="$label" />
            </div>

            <dl class="ac-dl row g-3 mb-4">
                <div class="col-sm-6"><dt>Offering</dt><dd class="mb-0">{{ $donation->donationType?->name ?? 'Donation' }}</dd></div>
                @if ($donation->purpose && $donation->purpose !== $donation->donationType?->name)<div class="col-sm-6"><dt>Purpose</dt><dd class="mb-0">{{ $donation->purpose }}</dd></div>@endif
                @if ($donation->donationCampaign)<div class="col-sm-6"><dt>Campaign</dt><dd class="mb-0">{{ $donation->donationCampaign->name }}</dd></div>@endif
                @if ($donation->temple)<div class="col-sm-6"><dt>Temple</dt><dd class="mb-0">{{ $donation->temple->name }}</dd></div>@endif
                <div class="col-sm-6"><dt>Donor</dt><dd class="mb-0">{{ $donation->is_anonymous ? 'Anonymous (name hidden publicly)' : $donation->donor_name }}</dd></div>
                @if ($donation->is_anonymous)<div class="col-sm-6"><dt>Name on record</dt><dd class="mb-0">{{ $donation->donor_name }}</dd></div>@endif
                @if ($pan)<div class="col-sm-6"><dt>PAN</dt><dd class="mb-0">{{ $pan }}</dd></div>@endif
                <div class="col-sm-6"><dt>Date</dt><dd class="mb-0">{{ ($donation->paid_at ?? $donation->created_at)?->timezone($tz)->format('j M Y, g:i A') }} IST</dd></div>
                <div class="col-sm-6"><dt>Payment</dt><dd class="mb-0">Online (Cashfree){{ $payment?->gateway_payment_id ? ' · ' . $payment->gateway_payment_id : '' }}</dd></div>
                @if ($donation->receipt?->receipt_number)<div class="col-sm-6"><dt>Donation ID</dt><dd class="mb-0">{{ $donation->donation_id }}</dd></div>@endif
                @if ($donation->donor_message)<div class="col-12"><dt>Your message</dt><dd class="mb-0 fw-normal fst-italic">“{{ $donation->donor_message }}”</dd></div>@endif
            </dl>

            @if ($paid)
                <div class="ac-blessing rounded-4 p-3 p-md-4 text-center mb-4">
                    <p class="ac-shloka font-serif mb-1" lang="sa">ॐ सर्वे भवन्तु सुखिनः</p>
                    <p class="ac-muted small mb-0">Thank you for your generous offering. May it bring peace and blessings to you and your family.</p>
                </div>
            @else
                <p class="small ac-muted mb-4">This offering was not completed, so no receipt was issued. If money was deducted from your account, please contact us with the donation ID.</p>
            @endif

            <div class="d-flex flex-wrap gap-2 ac-no-print">
                @if ($paid)
                    <button type="button" class="btn ac-btn rounded-pill px-4" data-ac-print><i class="bi bi-printer me-1" aria-hidden="true"></i>Print receipt</button>
                    @if (\Illuminate\Support\Str::startsWith((string) $donation->receipt?->file_url, ['https://', 'http://']))
                        <a href="{{ $donation->receipt->file_url }}" class="btn ac-btn-outline rounded-pill px-4" target="_blank" rel="noopener"><i class="bi bi-download me-1" aria-hidden="true"></i>Download PDF</a>
                    @endif
                @endif
                {{-- TEMP-HIDDEN: astrology/donations
                <a href="{{ route('donation.index') }}" class="btn ac-btn-outline rounded-pill px-4"><i class="bi bi-gift me-1" aria-hidden="true"></i>Offer again</a>
                --}}
                <a href="{{ route('support.contact') }}" class="btn ac-btn-outline rounded-pill px-4"><i class="bi bi-headset me-1" aria-hidden="true"></i>Need help?</a>
            </div>
        </div>
    </article>
@endsection
