{{-- Priests who perform this pooja, each with their own packages. The customer books with the priest directly. --}}
<section id="priests" class="pd-section ts-section" aria-labelledby="pdPriestsTitle">
    <div class="container">
        <div class="ts-head text-center mx-auto">
            <span class="pg-kicker">Choose your priest</span>
            <h2 id="pdPriestsTitle" class="ts-h2 font-serif fw-bold mb-3">Priests who perform {{ $pooja['name'] }}</h2>
            <div class="pg-rule mx-auto mb-3" aria-hidden="true"></div>
            <p class="small pd-muted mb-4">Each priest sets their own packages. Book one directly here, or choose a day and time above and we find the lowest-priced priest who is free.</p>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach ($pooja['priests'] as $priest)
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="pp-service h-100 rounded-4 p-3 p-sm-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($priest['photo'])
                                <img src="{{ $priest['photo'] }}" class="rounded-circle object-fit-cover flex-shrink-0 pp-rel-img" alt="{{ $priest['name'] }}" width="64" height="64" loading="lazy">
                            @else
                                <span class="bk-summary-img pp-site-initials rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $priest['initials'] }}</span>
                            @endif
                            <div class="pd-minw-0 lh-sm">
                                <h3 class="h6 fw-bold mb-1"><a href="{{ $priest['url'] }}" class="pd-ink">{{ $priest['name'] }}</a></h3>
                                <span class="small pd-muted">{{ implode(' · ', array_filter([$priest['reviews'] ? '★ ' . number_format($priest['rating'], 1) . ' (' . $priest['reviews'] . ')' : '', $priest['experience'] ? $priest['experience'] . '+ years' : '', $priest['location']])) }}</span>
                                <span class="d-block small pd-muted mt-1"><i class="bi bi-clock me-1" aria-hidden="true"></i>Takes {{ $priest['time'] }}</span>
                                @if ($priest['languages'])<span class="d-block small pd-muted mt-1">Speaks {{ $priest['languages'] }}</span>@endif
                            </div>
                        </div>
                        <ul class="list-unstyled vstack gap-2 mb-0">
                            @foreach ($priest['packages'] as $option)
                                <li class="d-flex align-items-center justify-content-between gap-3 border-top pp-line pt-2">
                                    <div class="pd-minw-0">
                                        <strong class="pd-ink">{{ $option['title'] }}</strong>
                                        @if ($option['includes_samagri'])<span class="pd-tag rounded-pill d-inline-block"><i class="bi bi-basket2 me-1" aria-hidden="true"></i>Samagri included</span>@endif
                                        @if ($option['description'])<span class="d-block small pd-muted">{{ $option['description'] }}</span>@endif
                                        <span class="d-block"><strong class="pp-service-price font-serif">{{ $money($option['final']) }}</strong>
                                            @if ($option['has_discount'])<span class="pd-was small text-decoration-line-through ms-1"><span class="visually-hidden">Was </span>{{ $money($option['amount']) }}</span>@endif</span>
                                    </div>
                                    <a href="{{ $option['url'] }}" class="btn pg-btn-maroon btn-sm rounded-pill px-3 flex-shrink-0" rel="nofollow" aria-label="Book the {{ $option['title'] }} package with {{ $priest['name'] }}">Book</a>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                </div>
            @endforeach
        </div>
        <p class="small pd-muted text-center mt-4 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ $taxNote }}</p>
    </div>
</section>
