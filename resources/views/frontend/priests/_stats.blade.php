{{-- The gold ribbon of key facts across the hero's lower edge. Needs $stats: [icon, value, label] rows. --}}
<div class="container position-relative pp-stats-wrap">
    <div class="pp-ribbon px-2 px-md-3 py-2">
        <ul class="row row-cols-2 row-cols-md-4 g-0 justify-content-center list-unstyled mb-0">
            @foreach ($stats as [$icon, $value, $label])
                <li class="col pp-ribbon-item position-relative d-flex align-items-center justify-content-md-center gap-2 gap-lg-3 px-2 py-2">
                    <span class="pp-ribbon-icon rounded-circle flex-shrink-0 d-inline-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                    <span class="lh-sm">
                        <strong class="pp-ribbon-value font-serif d-block">{{ $value }}</strong>
                        <span class="pp-ribbon-label">{{ $label }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
