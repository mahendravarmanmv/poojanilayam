                    @if ($services->isNotEmpty())
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            @foreach ($services as $service)
                                <div class="col">
                                    <article class="pp-service h-100 rounded-4 p-3 p-sm-4 d-flex flex-column position-relative">
                                        <div class="d-flex align-items-start gap-3 mb-2">
                                            <span class="pp-service-icon rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-flower2"></i></span>
                                            <div class="flex-grow-1 pd-minw-0">
                                                <h3 class="h6 fw-bold pd-ink mb-1">{{ $service['name'] }}</h3>
                                                <span class="pd-muted small"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service['duration_label'] }}</span>
                                            </div>
                                        </div>
                                        @if ($service['description'] !== '')
                                            <p class="small pd-muted mb-3">{{ Str::limit($service['description'], 160) }}</p>
                                        @endif
                                        @if ($service['packages'][0]['id'])
                                            <ul class="list-unstyled small vstack gap-1 mb-3">
                                                @foreach ($service['packages'] as $package)
                                                    <li class="d-flex justify-content-between gap-3">
                                                        <span>{{ $package['title'] }}@if ($package['includes_samagri']) <span class="pd-muted">(samagri included)</span>@endif</span>
                                                        <span class="text-nowrap">@if ($package['has_discount'])<span class="pd-was text-decoration-line-through me-1"><span class="visually-hidden">Was </span>{{ $money($package['amount']) }}</span>@endif<strong class="pd-ink">{{ $money($package['final']) }}</strong></span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        <div class="d-flex align-items-center justify-content-between gap-2 mt-auto pt-3 border-top pp-line">
                                            <strong class="pp-service-price font-serif">@if (count($service['packages']) > 1)<span class="small fw-normal pd-muted">From</span> @endif{{ $money($service['price']) }}</strong>
                                            <a href="{{ route('priest.book', ['slug' => $priest['slug'], 'service' => $service['id']]) }}" class="btn pg-btn-maroon btn-sm rounded-pill px-3 stretched-link" rel="nofollow"
                                               aria-label="Book {{ $service['name'] }} with {{ $priest['name'] }}">Book <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                        <p class="small pd-muted mt-3 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ $taxNote }}. Pooja samagri is not included unless the package says so.</p>
                    @else
                        <div class="bk-empty rounded-4 p-4 text-center">
                            <i class="bi bi-calendar-heart fs-2 d-block mb-2" aria-hidden="true"></i>
                            <h3 class="h6 fw-bold pd-ink mb-1">Online booking opens soon</h3>
                            <p class="small mb-3">{{ $firstName }}'s services are being set up. Our team can arrange a booking for you today.</p>
                            <a href="{{ route('support.contact') }}" class="btn pd-btn-soft rounded-pill px-4">Contact us to book</a>
                        </div>
                    @endif
