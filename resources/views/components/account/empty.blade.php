@props(['icon' => 'bi-flower1', 'title' => '', 'text' => ''])
<div {{ $attributes->class(['text-center px-3 py-5']) }}>
    <span class="ac-empty-icon d-inline-flex align-items-center justify-content-center rounded-circle mb-3" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    <h3 class="font-serif ac-h2 mb-2">{{ $title }}</h3>
    <p class="ac-muted mx-auto mb-4 pg-mw-720">{{ $text }}</p>
    @if (trim($slot) !== '')
        <div class="d-flex flex-wrap justify-content-center gap-2">{{ $slot }}</div>
    @endif
</div>
