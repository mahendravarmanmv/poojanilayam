                    @if ($reviews)
                        <div class="vstack gap-3 mt-4">
                            @foreach ($reviews as $review)
                                <article class="pd-review rounded-4 p-3 p-sm-4 {{ $loop->index >= 4 ? 'd-none' : '' }}" data-pd-review-more="{{ $loop->index >= 4 ? '1' : '0' }}">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <span class="pd-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $review['initial'] }}</span>
                                        <div class="flex-grow-1 lh-sm pd-minw-0">
                                            <strong class="pd-ink">{{ $review['name'] }}</strong>
                                            @if ($review['verified'])<span class="pd-verified small ms-1 text-nowrap"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified booking</span>@endif
                                            <div class="pd-muted small">{{ $review['date'] }}</div>
                                        </div>
                                        <span class="pd-stars small flex-shrink-0" role="img" aria-label="Rated {{ $review['rating'] }} out of 5">
                                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $review['rating'] >= $i ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                                        </span>
                                    </div>
                                    @if ($review['title'])<h3 class="h6 fw-bold pd-ink mb-1">{{ $review['title'] }}</h3>@endif
                                    @if ($review['text'])<p class="small mb-0 pd-review-text">{!! nl2br(e($review['text'])) !!}</p>@endif
                                </article>
                            @endforeach
                        </div>
                        @if (count($reviews) > 4)
                            <button type="button" class="btn pd-btn-soft rounded-pill px-4 mt-3" data-pd-more-reviews>Show all {{ count($reviews) }} reviews</button>
                        @endif
                    @endif
