{{-- Shown where a priest has no photo. Needs $name and fills the box it is placed in.
     Round boxes get the gold seal with the priest's initials; $lotus = true adds the golden lotus, for card pictures.
     The page must include frontend.priests._mandala once. --}}
@php $initials = \App\Services\Priests\PriestProfilePage::initials($name); @endphp
<div class="pp-empty pp-monogram-box d-flex align-items-center justify-content-center overflow-hidden" role="img" aria-label="{{ $name }}">
    @if ($lotus ?? false)
        <svg class="pp-empty-halo position-absolute" aria-hidden="true"><use href="#ppMandala"/></svg>
        <svg class="pp-empty-lotus position-absolute" aria-hidden="true"><use href="#ppLotus"/></svg>
        <svg class="pp-empty-lotus pp-empty-front position-absolute" aria-hidden="true"><use href="#ppLotus"/></svg>
    @endif
    <span @class(['position-relative d-flex flex-column align-items-center justify-content-center rounded-circle lh-1', 'pp-empty-medal pp-monogram-box' => $lotus ?? false]) aria-hidden="true">
        <span class="pp-empty-om" lang="sa">ॐ</span>
        <span class="pp-empty-name font-serif">{{ $initials }}</span>
    </span>
</div>
