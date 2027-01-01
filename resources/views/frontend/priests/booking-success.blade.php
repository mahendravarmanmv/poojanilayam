@extends('layouts.app')

{{-- $isOwner (PriestBookingController::success): anyone else sees no name, contact details, address, payment or link. --}}
@php
    $priest = $booking->pujariProfile;
    $priest->loadMissing('user.profile');
    $photoPath = $priest->user?->profile?->profile_photo;
    $photo = $photoPath ? (filter_var($photoPath, FILTER_VALIDATE_URL) ? $photoPath : asset($photoPath)) : null;
    $money = fn ($value) => '₹' . number_format((float) $value, 2);

    $tz = \App\Services\Priests\PriestSlotService::TIMEZONE;
    $date = $booking->booking_date->format('Y-m-d');
    $start = \Carbon\Carbon::parse($date . ' ' . $booking->start_time, $tz);
    $end = \Carbon\Carbon::parse($date . ' ' . $booking->end_time, $tz);
    $payment = $booking->payments->firstWhere('payment_status', 'success');
    $needsReview = $booking->booking_status === 'payment_review';

    $calendarUrl = 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE',
        'text' => $booking->service_name . ' with ' . $priest->display_name,
        'dates' => $start->copy()->utc()->format('Ymd\THis\Z') . '/' . $end->copy()->utc()->format('Ymd\THis\Z'),
        'details' => 'Pooja Go booking ' . $booking->booking_number,
    ]);
@endphp

@section('title', ($needsReview ? 'Payment Received' : 'Booking Confirmed') . ' | Pooja Go')
@section('meta_description', 'Your priest booking on Pooja Go is confirmed.')

@if ($isOwner && $meet) {{-- also while the link is being made: it appears on this page by itself --}}
    @section('private_link', 'yes')
@endif

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="bk-page">
    <section class="pp-done-hero text-center position-relative overflow-hidden">
        <div class="container py-5">
            <span class="pp-done-seal rounded-circle d-inline-flex align-items-center justify-content-center mb-4" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
            <h1 class="bk-title font-serif fw-bold mb-2">{{ $needsReview ? 'Payment received' : 'Your booking is confirmed' }}</h1>
            <p class="bk-meta mb-0 mx-auto pg-mw-720">
                @if ($needsReview)
                    Thank you. The time you chose was taken at the same moment, so our team will call you shortly to confirm a slot or refund you in full.
                @else
                    {{ $isOwner ? 'Thank you, ' . $booking->first_name . '.' : 'Thank you.' }} {{ $priest->display_name }} will perform {{ $booking->service_name }} on {{ $start->format('l, d F Y') }}.
                @endif
            </p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <div class="col-12 col-lg-8">
                    <article class="pp-done-ticket rounded-4 overflow-hidden" aria-labelledby="ppTicketTitle">
                        <header class="pp-done-ticket-head p-3 p-sm-4 d-flex flex-wrap align-items-center gap-3">
                            @if ($photo)
                                <img src="{{ $photo }}" class="bk-summary-img rounded-circle object-fit-cover flex-shrink-0 pp-rel-img" alt="" width="56" height="56">
                            @else
                                <span class="bk-summary-img pp-site-initials rounded-circle d-none d-sm-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ \App\Services\Priests\PriestProfilePage::initials($priest->display_name) }}</span>
                            @endif
                            <div class="flex-grow-1 pd-minw-0 lh-sm">
                                <span class="bk-label text-uppercase fw-semibold d-block mb-1">Booking reference</span>
                                <strong id="ppTicketTitle" class="pp-done-ref font-serif fs-4">{{ $booking->booking_number }}</strong>
                            </div>
                            <span class="badge rounded-pill {{ $needsReview ? 'text-bg-warning' : 'text-bg-success' }} px-3 py-2">{{ $needsReview ? 'Awaiting slot' : 'Confirmed & paid' }}</span>
                        </header>

                        <div class="p-3 p-sm-4">
                            <div class="row g-4">
                                <div class="col-12 col-md-6">
                                    <dl class="bk-dl small mb-0 vstack gap-3">
                                        <div><dt class="bk-muted fw-normal"><i class="bi bi-person-badge me-2" aria-hidden="true"></i>Priest</dt><dd class="mb-0 fw-semibold"><a href="{{ route('priest.show', ['slug' => $priest->public_slug]) }}" class="bk-link">{{ $priest->display_name }}</a></dd></div>
                                        <div><dt class="bk-muted fw-normal"><i class="bi bi-flower1 me-2" aria-hidden="true"></i>Service</dt><dd class="mb-0 fw-semibold">{{ $booking->service_name }}</dd></div>
                                        <div><dt class="bk-muted fw-normal"><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>Date &amp; time (IST)</dt><dd class="mb-0 fw-semibold">{{ $start->format('D, d M Y') }} · {{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
                                    </dl>
                                </div>
                                @if ($isOwner)
                                <div class="col-12 col-md-6">
                                    <dl class="bk-dl small mb-0 vstack gap-3">
                                        <div><dt class="bk-muted fw-normal"><i class="bi bi-person me-2" aria-hidden="true"></i>Booked by</dt><dd class="mb-0 fw-semibold">{{ $booking->first_name }} {{ $booking->last_name }} · {{ $booking->mobile }}</dd></div>
                                        <div><dt class="bk-muted fw-normal"><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>Your address</dt><dd class="mb-0 fw-semibold">{{ $booking->address }}, {{ $booking->city }}, {{ $booking->state }} {{ $booking->pincode }}</dd></div>
                                        @if ($payment)
                                            <div><dt class="bk-muted fw-normal"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Payment</dt><dd class="mb-0 fw-semibold">Paid {{ $payment->paid_at?->timezone($tz)->format('d M Y, g:i A') }}@if ($payment->gateway_payment_id) <span class="bk-muted fw-normal">· Ref {{ $payment->gateway_payment_id }}</span>@endif</dd></div>
                                        @endif
                                    </dl>
                                </div>
                                @else
                                <div class="col-12 col-md-6">
                                    <p class="small mb-3"><i class="bi bi-shield-lock me-2" aria-hidden="true"></i>To protect your privacy, the other details are not shown here. They were sent to you by email.</p>
                                    <a href="{{ route('dashboard.bookings') }}" class="btn pg-btn-maroon rounded-pill px-4" rel="nofollow">{{ auth()->check() ? 'Open My Bookings' : 'Sign in to My Bookings' }}</a>
                                </div>
                                @endif
                            </div>

                            @if ($isOwner)
                            <div class="bk-divider my-4"></div>

                            <div class="small vstack gap-2 ms-md-auto pp-done-totals">
                                <div class="d-flex justify-content-between"><span class="bk-muted">Service fee</span><span>{{ $money($booking->service_amount) }}</span></div>
                                @foreach ((array) $booking->tax_details as $tax)
                                    <div class="d-flex justify-content-between"><span class="bk-muted">{{ $tax['name'] ?? 'Tax' }} ({{ rtrim(rtrim(number_format((float) ($tax['percentage'] ?? 0), 2), '0'), '.') }}%)</span><span>{{ $money($tax['amount'] ?? 0) }}</span></div>
                                @endforeach
                                <div class="bk-total d-flex align-items-end justify-content-between pt-3 mt-1">
                                    <span class="fw-semibold">Total paid</span>
                                    <strong class="bk-total-value font-serif">{{ $money($booking->total_amount) }}</strong>
                                </div>
                            </div>
                            @endif
                        </div>
                    </article>

                    @if ($meet && $isOwner)
                        <section class="bk-step rounded-4 p-3 p-sm-4 mt-4 d-print-none" aria-labelledby="ppMeetTitle">
                            <h2 id="ppMeetTitle" class="bk-h2 font-serif fw-bold mb-3">Join on Google Meet</h2>
                            @include('frontend.partials._meet', ['button' => 'pg-btn-maroon', 'muted' => 'bk-muted'])
                        </section>
                    @endif

                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4 d-print-none">
                        @unless ($needsReview)
                            <a href="{{ $calendarUrl }}" class="btn pg-btn-maroon rounded-pill px-4" target="_blank" rel="noopener nofollow"><i class="bi bi-calendar-plus me-2" aria-hidden="true"></i>Add to Google Calendar</a>
                        @endunless
                        <button type="button" class="btn pd-btn-soft rounded-pill px-4" data-pp-print><i class="bi bi-printer me-2" aria-hidden="true"></i>Print</button>
                        <a href="{{ route('priest.index') }}" class="btn pd-btn-soft rounded-pill px-4">Browse priests</a>
                    </div>

                    <section class="bk-step rounded-4 p-3 p-sm-4 mt-4 d-print-none" aria-labelledby="ppNextTitle">
                        <h2 id="ppNextTitle" class="bk-h2 font-serif fw-bold mb-3">What happens next</h2>
                        <ol class="pd-timeline list-unstyled mb-0">
                            @foreach ([
                                'Our team calls you before the day to confirm the samagri and any family traditions.',
                                $priest->display_name . ' performs your pooja online at ' . $start->format('g:i A') . ' IST.',
                                'After the ritual, you can rate and review ' . $priest->display_name . ' on the profile page.',
                            ] as $step)
                                <li class="d-flex gap-3 position-relative">
                                    <span class="pd-step-no rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold font-serif">{{ $loop->iteration }}</span>
                                    <span class="pd-step-text pt-2 {{ $loop->last ? '' : 'pb-4' }}">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <p class="small bk-muted mt-3 mb-0">Need to change something? <a href="{{ route('support.contact') }}" class="bk-link">Contact us</a> with your booking reference. See the <a href="{{ route('refund') }}" class="bk-link">cancellation &amp; refund policy</a>.</p>
                    </section>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var print = document.querySelector('[data-pp-print]');
        if (print) print.addEventListener('click', function () { window.print(); });
    })();
</script>
@endpush
