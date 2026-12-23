{{-- The priest's round photo at the heart of the golden lotus. Needs $name; optional $photo, $initials.
     The page must include frontend.priests._mandala once. --}}
<div class="pp-site-mandala position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
<div class="pp-lotus position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
<div class="pp-lotus pp-lotus-front position-absolute top-50 start-50 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppLotus"/></svg></div>
<div class="pp-medal position-relative overflow-hidden rounded-circle mx-auto">
    <div class="ratio ratio-1x1 rounded-circle overflow-hidden" data-pp-portrait>
        @if ($photo ?? null)
            <img src="{{ $photo }}" class="pp-rel-img w-100 h-100 object-fit-cover" alt="{{ $name }}" width="480" height="480" fetchpriority="high">
        @else
            <div class="pp-monogram-box d-flex align-items-center justify-content-center" role="img" aria-label="{{ $name }}">
                <svg class="pp-site-seal position-absolute pe-none" aria-hidden="true"><use href="#ppMandala"/></svg>
                <span class="pp-site-om position-relative text-center lh-1"><span class="d-block" lang="sa">ॐ</span>@if ($initials ?? null)<span class="pp-site-mono font-serif d-block mt-2">{{ $initials }}</span>@endif</span>
            </div>
        @endif
    </div>
</div>
