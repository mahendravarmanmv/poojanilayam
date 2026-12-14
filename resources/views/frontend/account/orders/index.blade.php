@extends('frontend.account.layout')

@section('account_nav', 'orders')
@section('account_title', 'My Orders')
@section('account_heading', 'My Orders')
@section('account_lead', 'Your pooja essentials from the Pooja Go store: delivery progress, payments and invoices.')

@section('account_actions')
    <a href="{{ route('store.index') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-basket me-1" aria-hidden="true"></i>Visit the Store</a>
@endsection

@section('account_content')
    @if ($counts['all'] === 0)
        <section class="ac-card ac-card-cream rounded-4">
            <x-account.empty icon="bi-basket" title="Your pooja room awaits"
                text="You have not ordered anything yet. Discover brass diyas, copper kalash, puja samagri kits and sacred idols, delivered to your door.">
                <a href="{{ route('store.index') }}" class="btn ac-btn rounded-pill px-4">Shop pooja essentials</a>
            </x-account.empty>
        </section>
    @else
        {{-- ============================ SUMMARY ============================ --}}
        <div class="row g-3 mb-3">
            @foreach ([['Orders placed', $counts['all'], 'bi-receipt'], ['Items bought', $itemsBought, 'bi-box-seam'], ['Paid so far', '₹' . number_format($totalSpent), 'bi-wallet2']] as [$label, $value, $icon])
                <div class="col-4">
                    <div class="ac-card ac-stat rounded-4 p-3 h-100">
                        <i class="bi {{ $icon }} ac-gold fs-5" aria-hidden="true"></i>
                        <span class="ac-stat-value font-serif d-block ac-num mt-1">{{ $value }}</span>
                        <span class="d-block ac-muted small">{{ $label }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- ============================ FILTERS ============================ --}}
        <div class="ac-card rounded-4 p-3 mb-3 d-flex flex-column flex-md-row gap-3 align-items-md-center">
            <nav class="ac-scroll-x d-flex gap-2 overflow-auto pb-1" aria-label="Order status">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('dashboard.orders', array_filter(['tab' => $key !== 'all' ? $key : null, 'q' => $search ?: null])) }}"
                       @class(['ac-tab d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 small text-nowrap text-decoration-none flex-shrink-0', 'active' => $tab === $key]) @if ($tab === $key) aria-current="true" @endif>
                        {{ $label }} <span class="ac-tab-count badge rounded-pill">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('dashboard.orders') }}" class="ms-md-auto" role="search">
                @if ($tab !== 'all')<input type="hidden" name="tab" value="{{ $tab }}">@endif
                <label for="acOrderSearch" class="visually-hidden">Search orders</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white ac-input"><i class="bi bi-search ac-gold" aria-hidden="true"></i></span>
                    <input type="search" id="acOrderSearch" name="q" value="{{ $search }}" maxlength="60" class="form-control ac-input" placeholder="Order number or product">
                    <button class="btn ac-btn px-3" type="submit">Search</button>
                </div>
            </form>
        </div>

        {{-- ============================ ORDERS ============================ --}}
        @forelse ($orders as $order)
            @php
                [$statusLabel, $statusTone] = \App\Services\Account\CustomerAccount::orderStatus($order);
                [$payLabel, $payTone] = \App\Services\Account\CustomerAccount::paymentStatus($order->payment_method === 'cod' && $order->payment_status !== 'paid' ? 'cod_pending' : $order->payment_status);
                $awaitingPayment = $order->status === 'awaiting_payment' && $order->payment_status !== 'paid';
                $tracking = $order->shipments->sortByDesc('id')->first()?->tracking_number;
            @endphp
            <article class="ac-card rounded-4 mb-3 overflow-hidden">
                <header class="ac-card-cream d-flex flex-wrap align-items-center gap-2 gap-md-4 px-3 px-md-4 py-3 border-bottom ac-sep small">
                    <div><span class="ac-muted d-block">Order</span><span class="fw-semibold">{{ $order->order_id }}</span></div>
                    <div><span class="ac-muted d-block">Placed on</span><span class="fw-semibold">{{ ($order->placed_at ?? $order->created_at)?->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y') }}</span></div>
                    <div class="d-none d-sm-block"><span class="ac-muted d-block">Total</span><span class="fw-semibold ac-num">₹{{ number_format((float) $order->total_amount, 2) }}</span></div>
                    <x-account.badge :tone="$statusTone" :label="$statusLabel" class="ms-auto" />
                </header>

                <div class="p-3 p-md-4">
                    <ul class="list-unstyled d-grid gap-3 mb-4">
                        @foreach ($order->items->take(3) as $item)
                            @php $image = $item->product?->images->first()?->file_path; @endphp
                            <li class="d-flex align-items-center gap-3">
                                <span class="ac-thumb rounded-3 overflow-hidden d-inline-flex align-items-center justify-content-center">
                                    @if ($image)
                                        <img src="{{ asset($image) }}" alt="" class="w-100 h-100" width="52" height="52" loading="lazy">
                                    @else
                                        <i class="bi bi-basket" aria-hidden="true"></i>
                                    @endif
                                </span>
                                <span class="flex-grow-1 min-w-0">
                                    @if ($item->product?->slug)
                                        <a href="{{ route('store.product', $item->product->slug) }}" class="d-block fw-semibold text-truncate ac-ink text-decoration-none">{{ $item->product_name }}</a>
                                    @else
                                        <span class="d-block fw-semibold text-truncate">{{ $item->product_name }}</span>
                                    @endif
                                    <span class="d-block ac-muted small">Qty {{ $item->quantity }} × ₹{{ number_format((float) $item->unit_price, 2) }}</span>
                                </span>
                                <span class="fw-semibold ac-num small">₹{{ number_format((float) $item->line_total, 2) }}</span>
                            </li>
                        @endforeach
                        @if ($order->items->count() > 3)
                            <li class="small ac-muted">+ {{ $order->items->count() - 3 }} more {{ \Illuminate\Support\Str::plural('item', $order->items->count() - 3) }}</li>
                        @endif
                    </ul>

                    @include('frontend.account.orders._progress')

                    <div class="d-flex flex-wrap align-items-center gap-2 border-top ac-sep pt-3 mt-4">
                        <div class="me-auto small">
                            <span class="ac-muted">{{ \App\Services\Account\CustomerAccount::paymentMethodLabel($order->payment_method) }}</span>
                            <x-account.badge :tone="$payTone" :label="$payLabel" class="ms-1" />
                            @if ($tracking)<span class="d-block ac-muted mt-1">Tracking no. <span class="fw-semibold ac-ink">{{ $tracking }}</span></span>@endif
                        </div>
                        @if ($awaitingPayment)
                            <a href="{{ route('store.payment.pay', $order->order_id) }}" class="btn ac-btn btn-sm rounded-pill px-3"><i class="bi bi-lock me-1" aria-hidden="true"></i>Complete payment</a>
                        @endif
                        <a href="{{ route('orders.show', $order->order_id) }}" class="btn ac-btn-outline btn-sm rounded-pill px-3">Details</a>
                        <a href="{{ route('orders.track', $order->order_id) }}" class="btn ac-btn-outline btn-sm rounded-pill px-3"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Track</a>
                        @unless ($awaitingPayment)
                            <a href="{{ route('orders.invoice', $order->order_id) }}" class="btn ac-btn-outline btn-sm rounded-pill px-3"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Invoice</a>
                            <form method="POST" action="{{ route('store.order.reorder', $order->order_id) }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn ac-btn-outline btn-sm rounded-pill px-3"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Buy again</button>
                            </form>
                        @endunless
                    </div>
                </div>
            </article>
        @empty
            <section class="ac-card rounded-4">
                <x-account.empty icon="bi-search-heart" title="No orders found" text="No orders match this view. Try another tab or clear the search.">
                    <a href="{{ route('dashboard.orders') }}" class="btn ac-btn-outline rounded-pill px-4">Show all orders</a>
                </x-account.empty>
            </section>
        @endforelse

        @if ($orders->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $orders->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
@endsection
