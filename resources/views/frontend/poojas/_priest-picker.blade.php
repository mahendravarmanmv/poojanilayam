{{-- "Select priest" popup: everyone who offers this pooja, with experience, rating and packages --}}
<div class="modal fade" id="pdPriestPicker" tabindex="-1" aria-labelledby="pdPriestPickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5 font-serif fw-bold pd-ink" id="pdPriestPickerTitle">Select a priest for {{ $pooja['name'] }}</h2>
                    <p class="small pd-muted mb-0">Optional. If you skip this, we choose the lowest-priced priest who is free at your time.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body vstack gap-3">
                @foreach ($pooja['priests'] as $priest)
                    @php $from = collect($priest['packages'])->min('final'); @endphp
                    <article class="pp-service rounded-4 p-3">
                        <div class="d-flex align-items-start gap-3">
                            @if ($priest['photo'])
                                <img src="{{ $priest['photo'] }}" class="rounded-circle object-fit-cover flex-shrink-0 pp-rel-img" alt="{{ $priest['name'] }}" width="56" height="56" loading="lazy">
                            @else
                                <span class="bk-summary-img pp-site-initials rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $priest['initials'] }}</span>
                            @endif
                            <div class="flex-grow-1 pd-minw-0">
                                <h3 class="h6 fw-bold pd-ink mb-1">{{ $priest['name'] }}</h3>
                                <div class="small pd-muted d-flex flex-wrap column-gap-3 row-gap-1">
                                    @if ($priest['reviews'])<span><i class="bi bi-star-fill pd-stars me-1" aria-hidden="true"></i>{{ number_format($priest['rating'], 1) }} ({{ $priest['reviews'] }} {{ Str::plural('review', $priest['reviews']) }})</span>@else<span><i class="bi bi-star me-1" aria-hidden="true"></i>No reviews yet</span>@endif
                                    <span><i class="bi bi-clock me-1" aria-hidden="true"></i>Takes {{ $priest['time'] }}</span>
                                    @if ($priest['experience'])<span><i class="bi bi-award me-1" aria-hidden="true"></i>{{ $priest['experience'] }}+ years</span>@endif
                                    @if ($priest['location'])<span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $priest['location'] }}</span>@endif
                                    @if ($priest['languages'])<span><i class="bi bi-translate me-1" aria-hidden="true"></i>{{ $priest['languages'] }}</span>@endif
                                </div>
                            </div>
                            <button type="button" class="btn pg-btn-maroon btn-sm rounded-pill px-3 flex-shrink-0" data-bs-dismiss="modal" aria-pressed="false" data-pd-pick="{{ $priest['service_id'] }}" data-name="{{ $priest['name'] }}"
                                    data-about="{{ (count($priest['packages']) > 1 ? 'From ' : '') . $money($from) . ' · Takes ' . $priest['time'] }}" aria-label="Select {{ $priest['name'] }}">Select</button>
                        </div>
                        <ul class="list-unstyled small mb-0 mt-2 border-top pp-line pt-2 vstack gap-1">
                            @foreach ($priest['packages'] as $option)
                                <li class="d-flex justify-content-between gap-3">
                                    <span class="pd-minw-0">{{ $option['title'] }}@if ($option['includes_samagri'])<span class="pd-muted">, samagri included</span>@endif</span>
                                    <span class="text-nowrap">@if ($option['has_discount'])<span class="pd-was text-decoration-line-through me-1"><span class="visually-hidden">Was </span>{{ $money($option['amount']) }}</span>@endif<strong class="pd-ink">{{ $money($option['final']) }}</strong></span>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn pd-btn-soft rounded-pill px-4" data-bs-dismiss="modal" data-pd-pick="" data-name="" data-about="">Any available priest</button>
            </div>
        </div>
    </div>
</div>
