{{--
    One pooja row on the priest forms: a pooja from the central list (or a request for a missing one) and the
    priest's own packages. $index is a number, or __INDEX__ in the template JavaScript copies.
    Values and names: App\Services\Priests\PriestPoojas::formRow(). Script: resources/js/pooja-rows.js.
--}}
@php
    $value = fn (string $key) => is_scalar($row[$key] ?? null) ? (string) $row[$key] : '';
    $error = fn (string $key) => $rowErrors?->first("services.{$index}.{$key}") ?: null;
    $isNew = $value('pooja') === 'new';
    $packages = array_values(array_filter((array) ($row['packages'] ?? []), 'is_array')) ?: [[]];
    $listed = $value('pooja') === '' || $isNew || $value('pooja') === 'keep' || collect($choices)->contains(fn ($names) => isset($names[$value('pooja')]));
@endphp
<div class="pj-service rounded-4 p-3" data-pr-row>
    @if ($value('id'))<input type="hidden" name="services[{{ $index }}][id]" value="{{ $value('id') }}">@endif
    @if ($value('name'))<input type="hidden" name="services[{{ $index }}][name]" value="{{ $value('name') }}">@endif
    <div class="row g-3">
        <div class="col-12 col-md-8">
            <label for="joinService{{ $index }}Pooja" class="form-label">Pooja <span class="text-danger" aria-hidden="true">*</span></label>
            <select id="joinService{{ $index }}Pooja" name="services[{{ $index }}][pooja]" @class(['form-select ct-input', 'is-invalid' => $error('pooja')]) data-pr-pooja required>
                <option value="">Choose a pooja</option>
                @if ($value('pooja') === 'keep' || ! $listed)
                    <option value="{{ $value('pooja') }}" selected>{{ $value('name') }}</option>
                @endif
                @foreach ($choices as $category => $names)
                    <optgroup label="{{ $category }}">
                        @foreach ($names as $id => $name)
                            <option value="{{ $id }}" @selected($value('pooja') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
                <option value="new" @selected($isNew)>My pooja is not in this list</option>
            </select>
            <div class="invalid-feedback">{{ $error('pooja') ?: 'Please choose a pooja from the list.' }}</div>
            <button type="button" class="btn btn-link btn-sm pd-link p-0 mt-1" data-pr-new-link data-pr-list-text="Choose from the list instead" data-pr-new-text="Pooja not listed? Add it">{{ $isNew ? 'Choose from the list instead' : 'Pooja not listed? Add it' }}</button>
        </div>
        <div class="col-12 col-md-4">
            <label for="joinService{{ $index }}Duration" class="form-label">Time needed <span class="text-danger" aria-hidden="true">*</span></label>
            <select id="joinService{{ $index }}Duration" name="services[{{ $index }}][duration]" @class(['form-select ct-input', 'is-invalid' => $error('duration')]) required>
                <option value="">Choose</option>
                @foreach ($durations as $minutes => $label)
                    <option value="{{ $minutes }}" @selected($value('duration') === (string) $minutes)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback">{{ $error('duration') ?: 'Please choose how long it takes.' }}</div>
        </div>
        <div @class(['col-12', 'd-none' => ! $isNew]) data-pr-new>
            <label for="joinService{{ $index }}New" class="form-label">Name of the new pooja <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" id="joinService{{ $index }}New" name="services[{{ $index }}][new_name]" value="{{ $value('new_name') }}" minlength="3" maxlength="150" @class(['form-control ct-input', 'is-invalid' => $error('new_name')]) placeholder="e.g. Ayusha Homam" autocomplete="off" required @disabled(! $isNew)>
            <div class="invalid-feedback">{{ $error('new_name') ?: 'Please enter the pooja name.' }}</div>
            <div class="alert alert-warning d-flex gap-2 rounded-3 small mt-3 mb-0" role="note">
                <i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>{{ \App\Services\Priests\PriestPoojas::NOTICE }}</span>
            </div>
        </div>
    </div>

    <h3 class="h6 fw-bold pj-ink mt-4 mb-2">Pricing Packages &amp; Tiers</h3>
    @if ($error('packages'))<div class="text-danger small mb-2">{{ $error('packages') }}</div>@endif
    <div class="d-grid gap-3" data-pr-packages>
        @foreach ($packages as $package)
            @include('frontend.priests._join-package', ['number' => $loop->index])
        @endforeach
    </div>
    <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
        <button type="button" class="btn pg-btn-outline btn-sm rounded-pill px-3" data-pr-add-package><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add another package</button>
        <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0 d-none" data-pr-remove>
            <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove this pooja
        </button>
    </div>
</div>
