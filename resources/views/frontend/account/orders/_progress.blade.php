{{-- Order progress tracker. Needs $order. --}}
@php $orderSteps = \App\Services\Account\CustomerAccount::orderSteps($order); @endphp
@if (in_array(strtolower((string) ($order->fulfillment_status ?: $order->status)), ['cancelled', 'canceled', 'returned', 'refunded'], true))
    <p class="small text-danger-emphasis bg-danger-subtle rounded-3 px-3 py-2 mb-0"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>This order was {{ strtolower(\App\Services\Account\CustomerAccount::orderStatus($order)[0]) }}{{ $order->cancelled_at ? ' on ' . $order->cancelled_at->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y') : '' }}.</p>
@else
    <ol class="ac-track list-unstyled d-flex mb-0" aria-label="Order progress">
        @foreach ($orderSteps as $step)
            <li @class(['ac-step flex-fill text-center d-flex flex-column align-items-center gap-1', 'is-done' => $step['done']]) @if ($step['done'] && (! isset($orderSteps[$loop->index + 1]) || ! $orderSteps[$loop->index + 1]['done'])) aria-current="step" @endif>
                <span class="ac-step-dot rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi {{ $step['done'] ? 'bi-check-lg' : $step['icon'] }}" aria-hidden="true"></i></span>
                <span>{{ $step['label'] }}</span>
                @if ($step['done'] && $step['at'])<span class="ac-muted fw-normal d-none d-sm-block">{{ $step['at']->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M') }}</span>@endif
            </li>
        @endforeach
    </ol>
@endif
