@php
    /** @var \App\Models\Order $order */
    $money = fn ($amount) => '₹' . number_format((float) $amount, 2);
    $address = $order->addresses->firstWhere('address_type', 'shipping');
@endphp
<div class="row g-4 text-start">
    <div class="col-md-7">
        <h2 class="h6 fw-semibold mb-3">Items</h2>
        <ul class="list-unstyled mb-0">
            @foreach ($order->items as $item)
                @php $image = data_get($item->product_snapshot, 'image'); $slug = data_get($item->product_snapshot, 'slug'); @endphp
                <li class="d-flex gap-3 align-items-center mb-3">
                    <span class="st-line-thumb flex-shrink-0 st-thumb-sm">
                        @if ($image)<img src="{{ asset($image) }}" alt="" width="56" height="56" loading="lazy">@endif
                    </span>
                    <span class="flex-grow-1 small min-w-0">
                        @if ($slug)
                            <a href="{{ route('store.product', $slug) }}" class="d-block text-truncate fw-semibold text-reset">{{ $item->product_name }}</a>
                        @else
                            <span class="d-block text-truncate fw-semibold">{{ $item->product_name }}</span>
                        @endif
                        <span class="st-muted">{{ $item->quantity }} × {{ $money($item->unit_price) }}</span>
                    </span>
                    <span class="small fw-semibold text-nowrap">{{ $money($item->unit_price * $item->quantity) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="col-md-5">
        <h2 class="h6 fw-semibold mb-3">Delivering to</h2>
        @if ($address)
            <address class="small st-muted mb-4">
                <strong class="text-body">{{ $address->name }}</strong><br>
                {{ collect([$address->address_line_1, $address->address_line_2, $address->landmark])->filter()->implode(', ') }}<br>
                {{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}<br>
                {{ $address->phone }}
            </address>
        @endif
        <div class="st-summary-row small"><span class="st-muted">Subtotal</span><span>{{ $money($order->subtotal) }}</span></div>
        @if ((float) $order->tax_amount > 0)
            <div class="st-summary-row small"><span class="st-muted">Tax</span><span>{{ $money($order->tax_amount) }}</span></div>
        @endif
        <div class="st-summary-row small"><span class="st-muted">Delivery</span><span>{{ (float) $order->shipping_amount > 0 ? $money($order->shipping_amount) : 'Free' }}</span></div>
        <div class="st-summary-total"><span class="fw-semibold">Total</span><span class="st-amount fs-5">{{ $money($order->total_amount) }}</span></div>
    </div>
</div>
