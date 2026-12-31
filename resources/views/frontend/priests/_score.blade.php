                            @if ($hasReviews)
                            <div class="pd-score-box rounded-4 p-4 text-center h-100">
                                <span class="pd-score font-serif fw-bold d-block">{{ number_format($rating, 1) }}</span>
                                <span class="pd-stars d-block mb-1" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass($rating, $i) }}"></i>@endfor</span>
                                <span class="small">Based on {{ $priest['reviews'] }} {{ Str::plural('review', $priest['reviews']) }}</span>
                                <ul class="list-unstyled small mt-3 mb-0 text-start">
                                    @for ($s = 5; $s >= 1; $s--)
                                        @php $n = (int) ($ratingCounts[$s] ?? 0); $pct = $priest['reviews'] ? (int) round($n / $priest['reviews'] * 100) : 0; @endphp
                                        <li class="d-flex align-items-center gap-2 mb-1">
                                            <span class="pd-bar-label">{{ $s }} <i class="bi bi-star-fill" aria-hidden="true"></i></span>
                                            <div class="progress flex-grow-1 pd-progress" role="progressbar" aria-label="{{ $s }} star reviews" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar pd-progress-bar pd-w-{{ (int) (round($pct / 5) * 5) }}"></div>
                                            </div>
                                            <span class="pd-bar-count text-end">{{ $n }}</span>
                                        </li>
                                    @endfor
                                </ul>
                            </div>
                            @else
                            <div class="pd-score-box rounded-4 p-4 text-center h-100 d-flex flex-column justify-content-center">
                                <span class="font-serif fw-bold fs-4">No reviews yet</span>
                                <p class="small mt-2 mb-0 opacity-75">Booked {{ $firstName }}? Be the first to share your experience.</p>
                            </div>
                            @endif
