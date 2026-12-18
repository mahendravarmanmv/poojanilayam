@extends('frontend.account.layout')

@section('account_nav', 'dashboard')
@section('account_title', 'My Dashboard')
@section('account_heading', 'Your Sacred Space')
@section('account_lead', 'Your poojas, priest visits, offerings and orders, all gathered with care in one place.')

@section('account_actions')
    <a href="{{ route('pooja.index') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-flower1 me-1" aria-hidden="true"></i>Book a Pooja</a>
@endsection

@php
    $blessings = [
        ['ॐ सर्वे भवन्तु सुखिनः । सर्वे सन्तु निरामयाः ॥', 'May all beings be happy. May all be free from illness.'],
        ['ॐ असतो मा सद्गमय । तमसो मा ज्योतिर्गमय ॥', 'Lead me from the unreal to the real, from darkness to light.'],
        ['ॐ गं गणपतये नमः ॥', 'Salutations to Lord Ganesha, the remover of obstacles.'],
        ['कर्मण्येवाधिकारस्ते मा फलेषु कदाचन ।', 'Your right is to your actions alone, never to their fruits. (Bhagavad Gita 2.47)'],
        ['वसुधैव कुटुम्बकम् ॥', 'The whole world is one family.'],
        ['ॐ नमः शिवाय ॥', 'I bow to Lord Shiva, the auspicious one.'],
        ['ॐ शान्तिः शान्तिः शान्तिः ॥', 'Peace within, peace around, peace everywhere.'],
    ];
    $blessing = $blessings[now(\App\Services\Account\CustomerAccount::TZ)->dayOfYear % count($blessings)];

    $statTiles = [
        ['Upcoming rituals', $stats['upcoming'], 'bi-calendar2-heart', route('dashboard.bookings'), $stats['bookings'] . ' bookings in all'],
        ['Orders in progress', $stats['activeOrders'], 'bi-bag-heart', route('dashboard.orders'), $stats['orders'] . ' orders in all'],
        ['Offerings made', '₹' . number_format($stats['donated']), 'bi-gift', route('dashboard.donations'), $stats['donations'] . ' ' . \Illuminate\Support\Str::plural('donation', $stats['donations'])],
        ['Saved favourites', $stats['wishlist'], 'bi-heart', route('dashboard.wishlist'), 'Poojas, priests and items'],
    ];

    $quickActions = [
        ['Book a Pooja', 'bi-flower1', route('pooja.index')],
        ['Book a Priest', 'bi-person-heart', route('priest.index')],
        // TEMP-HIDDEN: astrology/donations
        // ['Astrology', 'bi-stars', route('astrology.index')],
        ['Pooja Store', 'bi-basket', route('store.index')],
        // TEMP-HIDDEN: astrology/donations
        // ['Donate', 'bi-gift', route('donation.index')],
        ['Get Help', 'bi-headset', route('support.contact')],
    ];

    // Keeps the quick-action grid even with 4 tiles (while astrology/donations are hidden) or the full 6.
    $acQuickCol = count($quickActions) === 4 ? 'col-6 col-md-3 col-xl-6' : 'col-4 col-md-2 col-xl-4';
@endphp

@section('account_content')

    {{-- ============================ STATS ============================ --}}
    <div class="row g-3 mb-4">
        @foreach ($statTiles as [$label, $value, $icon, $url, $hint])
            <div class="col-6 col-md-3">
                <a href="{{ $url }}" class="ac-card ac-stat ac-lift rounded-4 p-3 p-md-4 d-block h-100 text-decoration-none">
                    <span class="ac-stat-icon rounded-3 d-inline-flex align-items-center justify-content-center mb-3"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                    <span class="ac-stat-value font-serif d-block ac-num">{{ $value }}</span>
                    <span class="d-block fw-semibold small mt-1">{{ $label }}</span>
                    <span class="d-block ac-muted small">{{ $hint }}</span>
                </a>
            </div>
        @endforeach
    </div>

    {{-- ============================ NEXT RITUAL ============================ --}}
    @if ($nextBooking)
        <section class="ac-next rounded-4 p-4 p-md-5 mb-4" aria-labelledby="acNextTitle">
            <div class="position-relative d-flex flex-column flex-md-row gap-4 align-items-md-center">
                <div class="ac-date rounded-4 text-center py-2 flex-shrink-0 align-self-start align-self-md-center">
                    <span class="ac-date-month d-block text-uppercase fw-semibold">{{ $nextBooking['month'] ?? '—' }}</span>
                    <span class="ac-date-day font-serif d-block">{{ $nextBooking['day'] ?? '—' }}</span>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <p class="ac-next-soft small text-uppercase fw-semibold mb-1 ac-kicker">Your next sacred ritual · {{ $nextBooking['relative'] }}</p>
                    <h2 id="acNextTitle" class="font-serif ac-next-title mb-2">{{ $nextBooking['title'] }}</h2>
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="ac-chip rounded-pill px-3 py-1"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ $nextBooking['date_label'] }}</span>
                        @if ($nextBooking['time_label'])
                            <span class="ac-chip rounded-pill px-3 py-1"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $nextBooking['time_label'] }}</span>
                        @endif
                        <span class="ac-chip rounded-pill px-3 py-1"><i class="bi {{ $nextBooking['icon'] }} me-1" aria-hidden="true"></i>{{ $nextBooking['type_label'] }} · {{ $nextBooking['status_label'] }}</span>
                    </div>
                    @if ($nextBooking['subtitle'])
                        <p class="ac-next-soft small mt-2 mb-0">{{ $nextBooking['subtitle'] }}</p>
                    @endif
                </div>
                <div class="d-flex flex-md-column align-items-center gap-3 flex-shrink-0">
                    <span class="ac-diya rounded-circle d-none d-md-inline-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi bi-fire ac-flame"></i></span>
                    <a href="{{ $nextBooking['url'] }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4">View details</a>
                </div>
            </div>
        </section>
    @else
        <section class="ac-card ac-card-cream rounded-4 mb-4">
            <x-account.empty icon="bi-flower1" title="No rituals scheduled yet"
                text="Invite blessings into your home. Book a pooja performed by experienced Vedic priests, or call a trusted priest for your family occasion.">
                <a href="{{ route('pooja.index') }}" class="btn ac-btn rounded-pill px-4">Explore Poojas</a>
                <a href="{{ route('priest.index') }}" class="btn ac-btn-outline rounded-pill px-4">Find a Priest</a>
            </x-account.empty>
        </section>
    @endif

    {{-- Bookings waiting for payment --}}
    @foreach ($awaitingPayment as $unpaid)
        <div class="ac-card rounded-4 p-3 mb-3 d-flex flex-wrap align-items-center gap-3 border-warning-subtle">
            <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
            <div class="flex-grow-1 min-w-0">
                <p class="fw-semibold mb-0 text-truncate">{{ $unpaid['title'] }} is waiting for payment</p>
                <p class="ac-muted small mb-0">{{ $unpaid['date_label'] }} · ₹{{ number_format($unpaid['amount'], 2) }}</p>
            </div>
            @if ($unpaid['pay_url'])
                <a href="{{ $unpaid['pay_url'] }}" class="btn ac-btn btn-sm rounded-pill px-3"><i class="bi bi-lock me-1" aria-hidden="true"></i>Complete payment</a>
            @else
                <a href="{{ $unpaid['url'] }}" class="btn ac-btn-outline btn-sm rounded-pill px-3">View</a>
            @endif
        </div>
    @endforeach

    <div class="row g-4">
        {{-- ============================ UPCOMING ============================ --}}
        <div class="col-xl-7">
            <section class="ac-card rounded-4 p-3 p-md-4 h-100" aria-labelledby="acUpcomingTitle">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                    <div>
                        <p class="ac-kicker text-uppercase fw-semibold mb-1">Bookings</p>
                        <h2 id="acUpcomingTitle" class="font-serif ac-h2 mb-0">Upcoming rituals</h2>
                    </div>
                    <a href="{{ route('dashboard.bookings') }}" class="ac-link small text-nowrap">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                @forelse ($upcoming as $booking)
                    <a href="{{ $booking['url'] }}" @class(['d-flex align-items-center gap-3 py-3 text-decoration-none ac-ink', 'border-top ac-sep' => ! $loop->first])>
                        <span class="ac-date rounded-3 text-center py-1 flex-shrink-0">
                            <span class="ac-date-month d-block text-uppercase fw-semibold">{{ $booking['month'] ?? '—' }}</span>
                            <span class="ac-date-day font-serif d-block">{{ $booking['day'] ?? '—' }}</span>
                        </span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold text-truncate">{{ $booking['title'] }}</span>
                            <span class="d-block ac-muted small text-truncate">{{ $booking['type_label'] }}{{ $booking['time_label'] ? ' · ' . $booking['time_label'] : '' }} · {{ $booking['relative'] }}</span>
                        </span>
                        <x-account.badge :tone="$booking['tone']" :label="$booking['status_label']" class="d-none d-sm-inline-flex" />
                    </a>
                @empty
                    <p class="ac-muted mb-0">Nothing scheduled. When you book a pooja or a priest, it will appear here with its date and time.</p>
                @endforelse
            </section>
        </div>

        {{-- ============================ QUICK ACTIONS ============================ --}}
        <div class="col-xl-5">
            <section class="ac-card rounded-4 p-3 p-md-4 h-100" aria-labelledby="acQuickTitle">
                <p class="ac-kicker text-uppercase fw-semibold mb-1">Quick actions</p>
                <h2 id="acQuickTitle" class="font-serif ac-h2 mb-3">What would you like to do?</h2>
                <div class="row g-2">
                    @foreach ($quickActions as [$label, $icon, $url])
                        <div class="{{ $acQuickCol }}">
                            <a href="{{ $url }}" class="ac-quick d-flex flex-column align-items-center gap-2 rounded-3 p-2 text-center text-decoration-none small fw-semibold h-100">
                                <span class="ac-quick-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                                {{ $label }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- ============================ RECENT ORDERS ============================ --}}
        <div class="col-xl-7">
            <section class="ac-card rounded-4 p-3 p-md-4 h-100" aria-labelledby="acOrdersTitle">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                    <div>
                        <p class="ac-kicker text-uppercase fw-semibold mb-1">Pooja store</p>
                        <h2 id="acOrdersTitle" class="font-serif ac-h2 mb-0">Recent orders</h2>
                    </div>
                    <a href="{{ route('dashboard.orders') }}" class="ac-link small text-nowrap">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                @forelse ($recentOrders as $order)
                    @php
                        [$orderLabel, $orderTone] = \App\Services\Account\CustomerAccount::orderStatus($order);
                        $firstItem = $order->items->first();
                        $thumb = $firstItem?->product?->images->first()?->file_path;
                    @endphp
                    <a href="{{ route('orders.show', $order->order_id) }}" @class(['d-flex align-items-center gap-3 py-3 text-decoration-none ac-ink', 'border-top ac-sep' => ! $loop->first])>
                        <span class="ac-thumb rounded-3 overflow-hidden d-inline-flex align-items-center justify-content-center">
                            @if ($thumb)
                                <img src="{{ asset($thumb) }}" alt="" class="w-100 h-100" width="52" height="52" loading="lazy">
                            @else
                                <i class="bi bi-basket" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold text-truncate">{{ $firstItem?->product_name ?? 'Order' }}{{ $order->items->count() > 1 ? ' + ' . ($order->items->count() - 1) . ' more' : '' }}</span>
                            <span class="d-block ac-muted small">{{ $order->order_id }} · {{ ($order->placed_at ?? $order->created_at)?->format('j M Y') }}</span>
                        </span>
                        <span class="text-end flex-shrink-0">
                            <span class="d-block fw-semibold ac-num">₹{{ number_format((float) $order->total_amount, 2) }}</span>
                            <x-account.badge :tone="$orderTone" :label="$orderLabel" class="mt-1" />
                        </span>
                    </a>
                @empty
                    <p class="ac-muted mb-3">No orders yet. Find diyas, kalash, samagri kits and more for your pooja room.</p>
                    <a href="{{ route('store.index') }}" class="btn ac-btn-outline btn-sm rounded-pill px-3">Visit the store</a>
                @endforelse
            </section>
        </div>

        {{-- ============================ DONATIONS ============================ --}}
        <div class="col-xl-5">
            <section class="ac-card rounded-4 p-3 p-md-4 h-100" aria-labelledby="acDonationsTitle">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                    <div>
                        <p class="ac-kicker text-uppercase fw-semibold mb-1">Seva</p>
                        <h2 id="acDonationsTitle" class="font-serif ac-h2 mb-0">Your offerings</h2>
                    </div>
                    <a href="{{ route('dashboard.donations') }}" class="ac-link small text-nowrap">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                @forelse ($recentDonations as $donation)
                    @php [$donationLabel, $donationTone] = \App\Services\Account\CustomerAccount::donationStatus($donation->status); @endphp
                    <a href="{{ route('dashboard.donations.show', $donation->donation_id) }}" @class(['d-flex align-items-center gap-3 py-3 text-decoration-none ac-ink', 'border-top ac-sep' => ! $loop->first])>
                        <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-gift" aria-hidden="true"></i></span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold text-truncate">{{ $donation->donationType?->name ?? $donation->purpose ?? 'Donation' }}</span>
                            <span class="d-block ac-muted small">{{ ($donation->paid_at ?? $donation->created_at)?->format('j M Y') }}</span>
                        </span>
                        <span class="text-end flex-shrink-0">
                            <span class="d-block fw-semibold ac-num">₹{{ number_format((float) $donation->amount) }}</span>
                            <x-account.badge :tone="$donationTone" :label="$donationLabel" class="mt-1" />
                        </span>
                    </a>
                @empty
                    {{-- TEMP-HIDDEN: astrology/donations
                    <p class="ac-muted mb-3">Giving is a quiet prayer. Support annadanam, festivals and temple seva with an offering of any size.</p>
                    <a href="{{ route('donation.index') }}" class="btn ac-btn-outline btn-sm rounded-pill px-3">Make an offering</a>
                    --}}
                    <p class="ac-muted mb-0">No offerings yet.</p>
                @endforelse
            </section>
        </div>

        {{-- ============================ PROFILE + BLESSING ============================ --}}
        <div class="col-md-6">
            <section class="ac-card rounded-4 p-3 p-md-4 h-100 d-flex align-items-center gap-4" aria-labelledby="acProfileTitle">
                <svg class="ac-ring flex-shrink-0" viewBox="0 0 36 36" role="img" aria-label="Profile {{ $completion['percent'] }}% complete">
                    <circle class="ac-ring-track" cx="18" cy="18" r="15.5" fill="none" stroke-width="3.2"></circle>
                    <circle class="ac-ring-fill" cx="18" cy="18" r="15.5" fill="none" stroke-width="3.2" pathLength="100" stroke-dasharray="{{ $completion['percent'] }} 100"></circle>
                    <text class="ac-ring-label font-serif" x="18" y="21" text-anchor="middle" font-size="8" fill="currentColor">{{ $completion['percent'] }}%</text>
                </svg>
                <div class="min-w-0">
                    <h2 id="acProfileTitle" class="font-serif ac-h2 mb-1">{{ $completion['percent'] === 100 ? 'Your profile is complete' : 'Complete your profile' }}</h2>
                    @if ($completion['missing'])
                        <p class="ac-muted small mb-2">Add your {{ \Illuminate\Support\Str::lower(implode(', ', array_slice($completion['missing'], 0, 3))) }} for faster bookings and a personal sankalpam.</p>
                        <a href="{{ in_array('Delivery address', $completion['missing'], true) && count($completion['missing']) === 1 ? route('dashboard.addresses.add') : route('dashboard.profile.edit') }}" class="ac-link small">Complete now <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    @else
                        <p class="ac-muted small mb-2">Thank you. Your details are ready for quick, personal bookings.</p>
                        <a href="{{ route('dashboard.profile') }}" class="ac-link small">View profile <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-md-6">
            <section class="ac-blessing rounded-4 p-3 p-md-4 h-100 text-center d-flex flex-column justify-content-center" aria-label="Today's blessing">
                <p class="ac-kicker text-uppercase fw-semibold mb-2">Today's blessing</p>
                <p class="ac-shloka font-serif mb-2" lang="sa">{{ $blessing[0] }}</p>
                <div class="ac-ornament mx-auto mb-2" aria-hidden="true"></div>
                <p class="ac-muted small fst-italic mb-0">{{ $blessing[1] }}</p>
            </section>
        </div>
    </div>
@endsection
