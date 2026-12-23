                    @if ($services->isNotEmpty() && $upcoming->sum('slots') > 0)
                        <div class="bk-dates d-flex gap-2 overflow-x-auto pb-2 mb-3" role="list">
                            @foreach ($upcoming as $day)
                                <div role="listitem">
                                    @if ($day['slots'] > 0)
                                        <a href="{{ route('priest.book', ['slug' => $priest['slug'], 'date' => $day['date']]) }}" rel="nofollow"
                                           class="bk-date is-open flex-shrink-0 rounded-4 d-flex flex-column align-items-center text-decoration-none"
                                           aria-label="{{ $day['label'] }}: {{ $day['slots'] }} open {{ Str::plural('slot', $day['slots']) }}">
                                            <span class="bk-date-dow small">{{ $day['dow'] }}</span>
                                            <span class="bk-date-day font-serif fw-bold">{{ $day['day'] }}</span>
                                            <span class="bk-date-mon small">{{ $day['month'] }}</span>
                                            <span class="bk-date-dot rounded-circle" aria-hidden="true"></span>
                                        </a>
                                    @else
                                        <span class="bk-date is-closed flex-shrink-0 rounded-4 d-flex flex-column align-items-center" aria-label="{{ $day['label'] }}: no open slots">
                                            <span class="bk-date-dow small">{{ $day['dow'] }}</span>
                                            <span class="bk-date-day font-serif fw-bold">{{ $day['day'] }}</span>
                                            <span class="bk-date-mon small">{{ $day['month'] }}</span>
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="small pd-muted mb-0"><span class="pp-dot-key rounded-circle d-inline-block me-1" aria-hidden="true"></span>Dates with a dot have open slots. Tap one to pick a time. All times are India time (IST).</p>
                    @else
                        <div class="bk-empty rounded-4 p-4 text-center">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2" aria-hidden="true"></i>
                            <p class="small mb-3">No open slots in the next two weeks. Ask us and we will check with {{ $firstName }} for your date.</p>
                            <a href="{{ route('support.contact') }}" class="btn pd-btn-soft rounded-pill px-4">Ask for a date</a>
                        </div>
                    @endif
