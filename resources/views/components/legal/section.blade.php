{{-- One numbered policy section. Number and title come from the page's $sections list, so the contents menu always matches. --}}
@props(['id', 'sections'])

@php
    $number = str_pad(array_search($id, array_keys($sections), true) + 1, 2, '0', STR_PAD_LEFT);
@endphp

<section id="{{ $id }}" class="lg-section bg-white rounded-4 p-3 p-sm-4 p-lg-5 mb-3 mb-lg-4" aria-labelledby="{{ $id }}-title">
    <div class="d-flex align-items-center gap-3 mb-3 mb-lg-4">
        <span class="lg-num rounded-circle d-inline-flex align-items-center justify-content-center fw-semibold flex-shrink-0" aria-hidden="true">{{ $number }}</span>
        <h2 id="{{ $id }}-title" class="font-serif h4 mb-0 lg-h2">{{ $sections[$id] }}</h2>
    </div>
    <div class="lg-prose">
        {{ $slot }}
    </div>
</section>
