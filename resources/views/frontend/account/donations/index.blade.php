@extends('frontend.account.layout')

@section('account_nav', 'donations')
@section('account_title', 'My Donations')
@section('account_heading', 'My Offerings')
@section('account_lead', 'Every offering you have made for annadanam, festivals and temple seva, with receipts.')

@section('account_actions')
    {{-- TEMP-HIDDEN: astrology/donations
    <a href="{{ route('donation.index') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-gift me-1" aria-hidden="true"></i>Make an Offering</a>
    --}}
@endsection

@section('account_content')
    @if ($donations->total() === 0)
        <section class="ac-card ac-card-cream rounded-4">
            <x-account.empty icon="bi-gift" title="Your first offering awaits"
                text="A small offering can feed a devotee, light a temple lamp or support a festival. Every gift is received with gratitude and a receipt.">
                {{-- TEMP-HIDDEN: astrology/donations
                <a href="{{ route('donation.index') }}" class="btn ac-btn rounded-pill px-4">Make an offering</a>
                --}}
            </x-account.empty>
        </section>
    @else
        <section class="ac-next rounded-4 p-4 mb-4" aria-label="Your giving">
            <div class="position-relative d-flex flex-wrap align-items-center gap-4">
                <span class="ac-diya rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi bi-fire ac-flame"></i></span>
                <div class="flex-grow-1">
                    <p class="ac-next-soft ac-kicker text-uppercase fw-semibold mb-1">With gratitude</p>
                    <p class="ac-next-title font-serif mb-1 ac-num">₹{{ number_format($totalGiven, 2) }}</p>
                    <p class="ac-next-soft small mb-0">offered across {{ $paidCount }} {{ \Illuminate\Support\Str::plural('donation', $paidCount) }}{{ $firstGiven ? ' since ' . \Illuminate\Support\Carbon::parse($firstGiven)->format('F Y') : '' }}. Thank you for your seva.</p>
                </div>
            </div>
        </section>

        @foreach ($donations as $donation)
            @php
                [$label, $tone] = \App\Services\Account\CustomerAccount::donationStatus($donation->status);
                $paid = \App\Services\Account\CustomerAccount::isDonationPaid($donation);
            @endphp
            <article class="ac-card ac-lift rounded-4 p-3 p-md-4 mb-3 d-flex flex-wrap flex-sm-nowrap align-items-center gap-3">
                <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-gift" aria-hidden="true"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <h2 class="font-serif h5 ac-maroon mb-1">{{ $donation->donationType?->name ?? 'Donation' }}</h2>
                    <p class="ac-muted small mb-0">
                        {{ collect([$donation->purpose, $donation->donationCampaign?->name, $donation->temple?->name])->filter()->unique()->implode(' · ') ?: 'General seva' }}
                    </p>
                    <p class="ac-muted small mb-0"><i class="bi bi-calendar-event ac-gold me-1" aria-hidden="true"></i>{{ ($donation->paid_at ?? $donation->created_at)?->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y') }} · {{ $donation->donation_id }}</p>
                </div>
                <div class="text-sm-end flex-shrink-0">
                    <p class="fw-semibold fs-5 ac-maroon ac-num mb-1">₹{{ number_format((float) $donation->amount, 2) }}</p>
                    <x-account.badge :tone="$tone" :label="$label" />
                </div>
                <a href="{{ route('dashboard.donations.show', $donation->donation_id) }}" class="btn ac-btn-outline btn-sm rounded-pill px-3 flex-shrink-0">{{ $paid ? 'Receipt' : 'Details' }}</a>
            </article>
        @endforeach

        @if ($donations->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $donations->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
@endsection
