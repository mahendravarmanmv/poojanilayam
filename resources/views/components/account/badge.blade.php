@props(['tone' => 'secondary', 'label' => '', 'icon' => null])
@php
    $toneClass = match ($tone) {
        'success' => 'text-success-emphasis bg-success-subtle border-success-subtle',
        'warning' => 'text-warning-emphasis bg-warning-subtle border-warning-subtle',
        'danger' => 'text-danger-emphasis bg-danger-subtle border-danger-subtle',
        'info' => 'text-info-emphasis bg-info-subtle border-info-subtle',
        default => 'text-secondary-emphasis bg-secondary-subtle border-secondary-subtle',
    };
    $icon ??= match ($tone) {
        'success' => 'bi-check-circle-fill',
        'warning' => 'bi-hourglass-split',
        'danger' => 'bi-x-circle-fill',
        'info' => 'bi-info-circle-fill',
        default => 'bi-dash-circle',
    };
@endphp
<span {{ $attributes->class(['badge rounded-pill border fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1', $toneClass]) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
</span>
