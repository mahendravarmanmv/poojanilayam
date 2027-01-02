{{-- Priests who perform this pooja and are free at the chosen slot, loaded into the "Choose your priest" step (BookingController::priests). --}}
@php $shown = 6; @endphp
@if ($priests->isEmpty())
    <div class="bk-empty rounded-4 p-3 text-center small">No priest for this pooja is free at this time. You can still book, and our team will arrange one for you.</div>
@else
    <div class="row row-cols-1 row-cols-md-2 g-2">
        @foreach ($priests as $priest)
            @php
                $photo = \App\Services\Priests\PriestProfilePage::imageUrl($priest->user?->profile?->profile_photo);
                $languages = $priest->languages->map(fn ($item) => $item->language?->name)->filter()->unique()->take(3)->implode(', ');
                $years = (int) $priest->experience_years;
                $isPicked = $picked === $priest->id;
                $minutes = \App\Services\Priests\PriestPoojas::minutes($pooja, $priest);
                $time = $minutes ? \App\Support\PoojaTime::label($minutes) : '';
            @endphp
            <div @class(['col', 'd-none' => $loop->index >= $shown && ! $isPicked]) data-bk-priest-col>
                <input type="radio" class="btn-check" name="priest_id" id="priest{{ $priest->id }}" value="{{ $priest->id }}" data-bk-priest data-time="{{ $time }}" data-name="{{ $priest->display_name }}" @checked($isPicked)>
                <label for="priest{{ $priest->id }}" class="bk-pkg d-flex align-items-center gap-3 w-100 h-100 rounded-4 p-3">
                    <span class="bk-radio rounded-circle flex-shrink-0" aria-hidden="true"></span>
                    <span class="bk-summary-img d-block rounded-circle overflow-hidden flex-shrink-0">
                        @if ($photo)
                            <img src="{{ $photo }}" class="w-100 h-100 object-fit-cover" alt="" width="56" height="56" loading="lazy">
                        @else
                            @include('frontend.priests._no-photo', ['name' => $priest->display_name])
                        @endif
                    </span>
                    <span class="flex-grow-1 pd-minw-0 lh-sm">
                        <strong class="d-block bk-ink text-break">{{ $priest->display_name }}</strong>
                        @if ($years || $priest->location)<span class="d-block small bk-muted mt-1">{{ collect([$years ? $years . ' ' . Str::plural('year', $years) . ' experience' : null, $priest->location])->filter()->implode(' · ') }}</span>@endif
                        @if ($time)<span class="d-block small bk-muted mt-1"><i class="bi bi-clock me-1" aria-hidden="true"></i>Takes {{ $time }}</span>@endif
                        @if ($languages)<span class="d-block small bk-muted mt-1">Speaks {{ $languages }}</span>@endif
                    </span>
                </label>
            </div>
        @endforeach
    </div>
    @if ($priests->count() > $shown)
        <button type="button" class="btn btn-link bk-link p-0 mt-3 small" data-bk-more-priests>Show all {{ $priests->count() }} priests</button>
    @endif
@endif
