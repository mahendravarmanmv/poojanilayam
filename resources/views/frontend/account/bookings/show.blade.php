@extends('frontend.account.layout')

@section('account_nav', 'bookings')
@section('account_title', 'Booking ' . $booking['reference'])
@section('account_heading', $booking['title'])
@section('account_lead', $booking['type_label'] . ' booking · ' . $booking['reference'])

@section('account_actions')
    <a href="{{ route('dashboard.bookings') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All bookings</a>
@endsection

@php $subtotal = collect($lines)->sum(fn ($line) => $line[1]); @endphp

@section('account_content')
    {{-- Printed receipt header --}}
    <div class="d-none d-print-block mb-4">
        <img src="{{ asset('images/favicon.png') }}" alt="Pooja Go" width="48" height="48">
        <h1 class="h4 mt-2 mb-0">Pooja Go · Booking receipt</h1>
        <p class="mb-0">{{ $booking['title'] }} · {{ $booking['reference'] }}</p>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            {{-- ============================ SCHEDULE ============================ --}}
            <section class="ac-next rounded-4 p-4 mb-4" aria-label="Schedule">
                <div class="position-relative d-flex gap-3 align-items-center">
                    <div class="ac-date rounded-4 text-center py-2 flex-shrink-0">
                        <span class="ac-date-month d-block text-uppercase fw-semibold">{{ $booking['month'] ?? 'TBC' }}</span>
                        <span class="ac-date-day font-serif d-block">{{ $booking['day'] ?? '—' }}</span>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <p class="ac-next-soft small text-uppercase fw-semibold mb-1 ac-kicker"><i class="bi {{ $booking['icon'] }} me-1" aria-hidden="true"></i>{{ $booking['type_label'] }} booking{{ $booking['bucket'] === 'upcoming' && $booking['relative'] ? ' · ' . $booking['relative'] : '' }}</p>
                        <p class="ac-next-title font-serif h4 mb-2">{{ $booking['date_label'] }}</p>
                        <div class="d-flex flex-wrap gap-2 small">
                            @if ($booking['time_label'])<span class="ac-chip rounded-pill px-3 py-1"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $booking['time_label'] }}</span>@endif
                            <span class="ac-chip rounded-pill px-3 py-1">{{ $booking['status_label'] }}</span>
                        </div>
                    </div>
                    <span class="ac-diya rounded-circle d-none d-sm-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-fire ac-flame"></i></span>
                </div>
            </section>

            {{-- ============================ DETAILS ============================ --}}
            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acDetailsTitle">
                <p class="ac-kicker text-uppercase fw-semibold mb-1">Booking details</p>
                <h2 id="acDetailsTitle" class="font-serif ac-h2 mb-3">For whom and where</h2>
                <dl class="ac-dl row g-3 mb-0">
                    <div class="col-sm-6"><dt>Booking ID</dt><dd class="mb-0">{{ $booking['reference'] }}</dd></div>
                    <div class="col-sm-6"><dt>Status</dt><dd class="mb-0"><x-account.badge :tone="$booking['tone']" :label="$booking['status_label']" /></dd></div>
                    @foreach ($details as $label => $value)
                        <div @class(['col-sm-6' => mb_strlen($value) < 40, 'col-12' => mb_strlen($value) >= 40])><dt>{{ $label }}</dt><dd class="mb-0">{{ $value }}</dd></div>
                    @endforeach
                    @if ($members)
                        <div class="col-12"><dt>Sankalpam for</dt><dd class="mb-0">{{ implode(', ', $members) }}</dd></div>
                    @endif
                </dl>
            </section>

            {{-- ============================ TIMELINE ============================ --}}
            @if ($timeline)
                <section class="ac-card rounded-4 p-3 p-md-4" aria-labelledby="acTimelineTitle">
                    <p class="ac-kicker text-uppercase fw-semibold mb-1">Journey</p>
                    <h2 id="acTimelineTitle" class="font-serif ac-h2 mb-3">Booking updates</h2>
                    <ol class="ac-timeline list-unstyled mb-0">
                        @foreach ($timeline as $step)
                            <li>
                                <p class="fw-semibold mb-0">{{ $step['label'] }}</p>
                                <p class="ac-muted small mb-0">{{ \Illuminate\Support\Carbon::parse($step['at'])->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y, g:i A') }} IST</p>
                                @if ($step['note'])<p class="small mb-0 mt-1">{{ $step['note'] }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div class="col-xl-5">
            {{-- ============================ PAYMENT ============================ --}}
            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acPaymentTitle">
                <p class="ac-kicker text-uppercase fw-semibold mb-1">Payment</p>
                <h2 id="acPaymentTitle" class="font-serif ac-h2 mb-3">Summary</h2>
                <dl class="mb-0">
                    @foreach ($lines as [$label, $amount])
                        <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">{{ $label }}</dt><dd class="mb-0 ac-num">₹{{ number_format($amount, 2) }}</dd></div>
                    @endforeach
                    @if ($discount > 0)
                        <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Discount</dt><dd class="mb-0 ac-num text-success">− ₹{{ number_format($discount, 2) }}</dd></div>
                    @endif
                    @forelse ($taxLines as [$label, $amount])
                        <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">{{ $label }}</dt><dd class="mb-0 ac-num">₹{{ number_format($amount, 2) }}</dd></div>
                    @empty
                        @if ($tax > 0)
                            <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Taxes</dt><dd class="mb-0 ac-num">₹{{ number_format($tax, 2) }}</dd></div>
                        @endif
                    @endforelse
                    <div class="d-flex justify-content-between gap-3 border-top ac-sep pt-3 mt-3"><dt class="ac-total font-serif fs-5">Total</dt><dd class="mb-0 ac-total font-serif fs-5 ac-num">₹{{ number_format($total, 2) }}</dd></div>
                </dl>

                <div class="ac-card-cream rounded-3 p-3 mt-3 small">
                    @if ($payment)
                        <div class="d-flex justify-content-between gap-2 mb-1"><span class="ac-muted">Payment</span><x-account.badge :tone="$payment['status'][1]" :label="$payment['status'][0]" /></div>
                        <div class="d-flex justify-content-between gap-2 mb-1"><span class="ac-muted">Method</span><span class="fw-semibold">{{ $payment['method'] }}</span></div>
                        @if ($payment['reference'])<div class="d-flex justify-content-between gap-2 mb-1"><span class="ac-muted">Reference</span><span class="fw-semibold text-break text-end">{{ $payment['reference'] }}</span></div>@endif
                        @if ($payment['paid_at'])<div class="d-flex justify-content-between gap-2"><span class="ac-muted">Paid on</span><span class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($payment['paid_at'])->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y, g:i A') }}</span></div>@endif
                    @else
                        <span class="ac-muted">No payment has been recorded for this booking yet.</span>
                    @endif
                </div>
            </section>

            {{-- ============================ ACTIONS ============================ --}}
            <section class="ac-card rounded-4 p-3 p-md-4 ac-no-print" aria-label="Actions">
                <div class="d-grid gap-2">
                    @if ($booking['pay_url'])
                        <a href="{{ $booking['pay_url'] }}" class="btn ac-btn rounded-pill"><i class="bi bi-lock me-1" aria-hidden="true"></i>Complete payment</a>
                    @endif
                    @if ($booking['paid'])
                        <button type="button" class="btn ac-btn rounded-pill" data-ac-print><i class="bi bi-printer me-1" aria-hidden="true"></i>Print receipt</button>
                    @endif
                    @if ($priestUrl)
                        <a href="{{ $priestUrl }}" class="btn ac-btn-outline rounded-pill"><i class="bi bi-person-heart me-1" aria-hidden="true"></i>View priest profile</a>
                    @endif
                    <a href="{{ $booking['again_url'] }}" class="btn ac-btn-outline rounded-pill"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Book again</a>
                    <a href="{{ route('support.contact') }}" class="btn ac-btn-outline rounded-pill"><i class="bi bi-headset me-1" aria-hidden="true"></i>Need help or want to cancel?</a>
                </div>
                <p class="small ac-muted mt-3 mb-0">Cancellations and reschedules follow our <a href="{{ route('refund') }}" class="ac-link">cancellation &amp; refund policy</a>. Please quote booking ID <strong>{{ $booking['reference'] }}</strong>.</p>
            </section>
        </div>
    </div>
@endsection
