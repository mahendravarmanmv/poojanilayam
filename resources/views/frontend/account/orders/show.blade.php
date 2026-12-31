@extends('frontend.account.layout')

@php
    $tz = \App\Services\Account\CustomerAccount::TZ;
    [$statusLabel, $statusTone] = \App\Services\Account\CustomerAccount::orderStatus($order);
    [$payLabel, $payTone] = \App\Services\Account\CustomerAccount::paymentStatus($order->payment_method === 'cod' && $order->payment_status !== 'paid' ? 'cod_pending' : $order->payment_status);
    $address = $order->addresses->firstWhere('address_type', 'shipping') ?? $order->addresses->first();
    $addressParts = collect([$address?->address_line_1, $address?->address_line_2, $address?->landmark, $address?->city, $address?->state, $address?->postal_code, $address?->country])->filter();
    $awaitingPayment = $order->status === 'awaiting_payment' && $order->payment_status !== 'paid';
    $order->loadMissing(['items.product.images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);
@endphp

@section('account_nav', 'orders')
@section('account_title', 'Order ' . $order->order_id)
@section('account_heading', 'Order ' . $order->order_id)
@section('account_lead', 'Placed on ' . ($order->placed_at ?? $order->created_at)?->timezone($tz)->format('j M Y, g:i A') . ' IST')

@section('account_actions')
    <a href="{{ route('dashboard.orders') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All orders</a>
@endsection

@section('account_content')
    <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acOrderStatus">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h2 id="acOrderStatus" class="font-serif ac-h2 mb-0">Delivery progress</h2>
            <x-account.badge :tone="$statusTone" :label="$statusLabel" />
        </div>
        @include('frontend.account.orders._progress')
    </section>

    <div class="row g-4">
        <div class="col-xl-7">
            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acItemsTitle">
                <h2 id="acItemsTitle" class="font-serif ac-h2 mb-3">Items ordered</h2>
                <ul class="list-unstyled d-grid gap-3 mb-0">
                    @forelse ($order->items as $item)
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
                                <span class="d-block fw-semibold">{{ $item->product_name }}</span>
                                <span class="d-block ac-muted small">{{ $item->product_sku }} · Qty {{ $item->quantity }} × ₹{{ number_format((float) $item->unit_price, 2) }}</span>
                                @if ($reviewSlug = $reviewable[$item->product_id] ?? null)
                                    <a href="{{ route('store.product.reviews.write', $reviewSlug) }}" class="d-inline-block small fw-semibold ac-ink text-decoration-underline py-1">Write a review<span class="visually-hidden"> of {{ $item->product_name }}</span></a>
                                @endif
                            </span>
                            <span class="fw-semibold ac-num">₹{{ number_format((float) $item->line_total, 2) }}</span>
                        </li>
                    @empty
                        <li class="ac-muted">No items found for this order.</li>
                    @endforelse
                </ul>
            </section>

            <section class="ac-card rounded-4 p-3 p-md-4" aria-labelledby="acUpdatesTitle">
                <h2 id="acUpdatesTitle" class="font-serif ac-h2 mb-3">Order updates</h2>
                @if ($order->statusHistories->isNotEmpty())
                    <ol class="ac-timeline list-unstyled mb-0">
                        @foreach ($order->statusHistories as $history)
                            <li>
                                <p class="fw-semibold mb-0">{{ str($history->to_status)->replace('_', ' ')->title() }}</p>
                                <p class="ac-muted small mb-0">{{ optional($history->changed_at)->timezone($tz)?->format('j M Y, g:i A') }} IST</p>
                                @if ($history->remarks)<p class="small mb-0 mt-1">{{ $history->remarks }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="ac-muted mb-0">{{ $statusLabel }}. Further updates will appear here.</p>
                @endif
                @foreach ($order->shipments as $shipment)
                    @if ($shipment->tracking_number)
                        <p class="small mt-3 mb-0"><i class="bi bi-truck ac-gold me-1" aria-hidden="true"></i>Tracking number <strong>{{ $shipment->tracking_number }}</strong></p>
                    @endif
                @endforeach
            </section>
        </div>

        <div class="col-xl-5">
            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acSummaryTitle">
                <h2 id="acSummaryTitle" class="font-serif ac-h2 mb-3">Order summary</h2>
                <dl class="mb-0">
                    <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Subtotal</dt><dd class="mb-0 ac-num">₹{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Discount</dt><dd class="mb-0 ac-num text-success">− ₹{{ number_format((float) $order->discount_amount, 2) }}</dd></div>
                    @endif
                    <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Tax</dt><dd class="mb-0 ac-num">₹{{ number_format((float) $order->tax_amount, 2) }}</dd></div>
                    <div class="d-flex justify-content-between gap-3 mb-2"><dt class="fw-normal ac-muted">Delivery</dt><dd class="mb-0 ac-num">{{ (float) $order->shipping_amount > 0 ? '₹' . number_format((float) $order->shipping_amount, 2) : 'Free' }}</dd></div>
                    <div class="d-flex justify-content-between gap-3 border-top ac-sep pt-3 mt-3"><dt class="ac-total font-serif fs-5">Total</dt><dd class="mb-0 ac-total font-serif fs-5 ac-num">₹{{ number_format((float) $order->total_amount, 2) }}</dd></div>
                </dl>
                <div class="ac-card-cream rounded-3 p-3 mt-3 small">
                    <div class="d-flex justify-content-between gap-2 mb-1"><span class="ac-muted">Payment method</span><span class="fw-semibold">{{ \App\Services\Account\CustomerAccount::paymentMethodLabel($order->payment_method) }}</span></div>
                    <div class="d-flex justify-content-between gap-2"><span class="ac-muted">Payment status</span><x-account.badge :tone="$payTone" :label="$payLabel" /></div>
                </div>
            </section>

            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acAddressTitle">
                <h2 id="acAddressTitle" class="font-serif ac-h2 mb-3">Delivery address</h2>
                @if ($address)
                    <p class="fw-semibold mb-1">{{ $address->name }}</p>
                    <p class="small ac-muted mb-1">{{ $addressParts->implode(', ') }}</p>
                    @if ($address->phone)<p class="small mb-0"><i class="bi bi-telephone ac-gold me-1" aria-hidden="true"></i>{{ $address->phone }}</p>@endif
                @else
                    <p class="ac-muted mb-0">Shipping address is not available.</p>
                @endif
            </section>

            <div class="d-grid gap-2 ac-no-print">
                @if ($awaitingPayment)
                    <a class="btn ac-btn rounded-pill" href="{{ route('store.payment.pay', $order->order_id) }}"><i class="bi bi-lock me-1" aria-hidden="true"></i>Complete payment</a>
                @endif
                <a class="btn ac-btn rounded-pill" href="{{ route('orders.track', ['order' => $order->order_id]) }}"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Track order</a>
                @unless ($awaitingPayment)
                    <a class="btn ac-btn-outline rounded-pill" href="{{ route('orders.invoice', ['order' => $order->order_id]) }}"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>View invoice</a>
                    <form method="POST" action="{{ route('store.order.reorder', $order->order_id) }}" class="d-grid m-0">
                        @csrf
                        <button type="submit" class="btn ac-btn-outline rounded-pill"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Buy again</button>
                    </form>
                @endunless
                <a class="btn ac-btn-outline rounded-pill" href="{{ route('support.contact') }}"><i class="bi bi-headset me-1" aria-hidden="true"></i>Need help with this order?</a>
            </div>
        </div>
    </div>
@endsection
