@extends('frontend.account.layout')

@section('account_nav', 'bookings')
@section('account_title', 'My Bookings')
@section('account_heading', 'My Bookings')
@section('account_lead', 'Every pooja, priest visit and consultation you have booked, with dates, payments and receipts.')

@section('account_actions')
    <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-flower1 me-1" aria-hidden="true"></i>Book a Pooja</a>
    <a href="{{ route('priest.index') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-person-heart me-1" aria-hidden="true"></i>Book a Priest</a>
@endsection

@section('account_content')
    @if (! $hasAny)
        <section class="ac-card ac-card-cream rounded-4">
            <x-account.empty icon="bi-calendar2-heart" title="Your first ritual awaits"
                text="You have not booked anything yet. Choose a pooja for health, prosperity or a special occasion, or invite a learned priest to your home.">
                <a href="{{ route('pooja.index') }}" class="btn ac-btn rounded-pill px-4">Explore Poojas</a>
                <a href="{{ route('priest.index') }}" class="btn ac-btn-outline rounded-pill px-4">Find a Priest</a>
            </x-account.empty>
        </section>
    @else
        {{-- ============================ FILTERS ============================ --}}
        <div class="ac-card rounded-4 p-3 mb-3">
            <nav class="ac-scroll-x d-flex gap-2 overflow-auto pb-1" aria-label="Booking status">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('dashboard.bookings', array_filter(['tab' => $key, 'type' => $type !== 'all' ? $type : null, 'q' => $search ?: null])) }}"
                       @class(['ac-tab d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 small text-nowrap text-decoration-none flex-shrink-0', 'active' => $tab === $key]) @if ($tab === $key) aria-current="true" @endif>
                        {{ $label }} <span class="ac-tab-count badge rounded-pill">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="d-flex flex-column flex-md-row gap-2 mt-3 align-items-md-center">
                @if ($types->count() > 2)
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Booking type">
                        @foreach ($types as $key => $label)
                            <a href="{{ route('dashboard.bookings', array_filter(['tab' => $tab, 'type' => $key !== 'all' ? $key : null, 'q' => $search ?: null])) }}"
                               @class(['btn btn-sm rounded-pill px-3', 'ac-btn' => $type === $key, 'ac-btn-outline' => $type !== $key]) @if ($type === $key) aria-pressed="true" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
                <form method="GET" action="{{ route('dashboard.bookings') }}" class="ms-md-auto flex-grow-1 flex-md-grow-0" role="search">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if ($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
                    <label for="acBookingSearch" class="visually-hidden">Search bookings</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white ac-input"><i class="bi bi-search ac-gold" aria-hidden="true"></i></span>
                        <input type="search" id="acBookingSearch" name="q" value="{{ $search }}" maxlength="60" class="form-control ac-input" placeholder="Search by pooja, priest or booking ID">
                        <button class="btn ac-btn px-3" type="submit">Search</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ============================ LIST ============================ --}}
        @forelse ($bookings as $booking)
            <article class="ac-card ac-lift rounded-4 p-3 p-md-4 mb-3">
                <div class="d-flex gap-3">
                    <div class="ac-date rounded-4 text-center py-2 flex-shrink-0 align-self-start">
                        <span class="ac-date-month d-block text-uppercase fw-semibold">{{ $booking['month'] ?? 'TBC' }}</span>
                        <span class="ac-date-day font-serif d-block">{{ $booking['day'] ?? '—' }}</span>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <p class="ac-kicker text-uppercase fw-semibold mb-1"><i class="bi {{ $booking['icon'] }} me-1" aria-hidden="true"></i>{{ $booking['type_label'] }} booking</p>
                                <h2 class="font-serif h5 ac-maroon mb-1"><a href="{{ $booking['url'] }}" class="text-reset text-decoration-none">{{ $booking['title'] }}</a></h2>
                                @if ($booking['subtitle'])<p class="ac-muted small mb-0">{{ $booking['subtitle'] }}</p>@endif
                            </div>
                            <x-account.badge :tone="$booking['tone']" :label="$booking['status_label']" />
                        </div>

                        <ul class="list-unstyled d-flex flex-wrap gap-3 small ac-muted mt-3 mb-0">
                            <li><i class="bi bi-calendar-event ac-gold me-1" aria-hidden="true"></i>{{ $booking['date_label'] }}</li>
                            @if ($booking['time_label'])<li><i class="bi bi-clock ac-gold me-1" aria-hidden="true"></i>{{ $booking['time_label'] }}</li>@endif
                            @if ($booking['bucket'] === 'upcoming' && $booking['relative'])<li class="fw-semibold ac-maroon"><i class="bi bi-hourglass ac-gold me-1" aria-hidden="true"></i>{{ $booking['relative'] }}</li>@endif
                            <li><i class="bi bi-hash ac-gold" aria-hidden="true"></i>{{ $booking['reference'] }}</li>
                        </ul>

                        <div class="d-flex flex-wrap align-items-center gap-2 border-top ac-sep pt-3 mt-3">
                            <span class="me-auto">
                                <span class="fw-semibold ac-num fs-5 ac-maroon">₹{{ number_format($booking['amount'], 2) }}</span>
                                <span class="small ac-muted ms-1">{{ $booking['paid'] ? '· Paid' : '· Not paid' }}</span>
                            </span>
                            @if ($booking['pay_url'])
                                <a href="{{ $booking['pay_url'] }}" class="btn ac-btn btn-sm rounded-pill px-3"><i class="bi bi-lock me-1" aria-hidden="true"></i>Complete payment</a>
                            @endif
                            <a href="{{ $booking['url'] }}" class="btn ac-btn-outline btn-sm rounded-pill px-3">{{ $booking['paid'] ? 'Details & receipt' : 'View details' }}</a>
                            {{-- TEMP-HIDDEN: astrology/donations : guard added so a missing again_url hides the button --}}
                            @if ($booking['again_url'] && in_array($booking['bucket'], ['past', 'cancelled'], true))
                                <a href="{{ $booking['again_url'] }}" class="btn ac-btn-outline btn-sm rounded-pill px-3"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Book again</a>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <section class="ac-card rounded-4">
                <x-account.empty icon="bi-search-heart" title="{{ $search !== '' ? 'No bookings match your search' : 'Nothing here right now' }}"
                    text="{{ $search !== '' ? 'Try another name or booking ID, or clear the search.' : 'Bookings in this list will appear here. You can see everything under All.' }}">
                    <a href="{{ route('dashboard.bookings', ['tab' => 'all']) }}" class="btn ac-btn-outline rounded-pill px-4">Show all bookings</a>
                </x-account.empty>
            </section>
        @endforelse

        @if ($bookings->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $bookings->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif

        <p class="small ac-muted mt-4 mb-0"><i class="bi bi-info-circle ac-gold me-1" aria-hidden="true"></i>Times are shown in Indian Standard Time. To cancel or reschedule, please <a href="{{ route('support.contact') }}" class="ac-link">contact our seva team</a> with your booking ID; see our <a href="{{ route('refund') }}" class="ac-link">cancellation &amp; refund policy</a>.</p>
    @endif
@endsection
