{{-- Centred section heading of the personal page: small label, title, lotus line. --}}
<div class="text-center mb-4 mb-lg-5">
    <span class="pg-kicker {{ ($light ?? false) ? 'pg-kicker-light' : '' }}">{{ $label }}</span>
    <h2 id="{{ $id }}" class="pp-site-title font-serif fw-bold mb-3 {{ ($light ?? false) ? 'text-white' : '' }}">{{ $title }}</h2>
    <div class="pp-lotus-line d-flex align-items-center justify-content-center gap-3 pd-gold" aria-hidden="true"><i class="bi bi-flower1"></i></div>
</div>
