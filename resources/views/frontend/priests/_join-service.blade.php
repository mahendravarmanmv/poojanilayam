{{-- One pooja row on the priest registration form. $index is a number, or __INDEX__ in the template JavaScript copies. --}}
@php
    $value = fn (string $key) => is_scalar($row[$key] ?? null) ? (string) $row[$key] : '';
    $error = fn (string $key) => $rowErrors?->first("services.{$index}.{$key}") ?: null;
@endphp
<div class="pj-service rounded-4 p-3" data-pj-service>
    @if ($value('id'))<input type="hidden" name="services[{{ $index }}][id]" value="{{ $value('id') }}">@endif
    <div class="row g-3">
        <div class="col-12 col-md-5">
            <label for="joinService{{ $index }}Name" class="form-label">Pooja name <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" id="joinService{{ $index }}Name" name="services[{{ $index }}][name]" value="{{ $value('name') }}" maxlength="150" list="joinPoojas" @class(['form-control ct-input', 'is-invalid' => $error('name')]) placeholder="e.g. Ganapathi Homam" autocomplete="off" required>
            <div class="invalid-feedback">{{ $error('name') ?: 'Please enter the pooja name.' }}</div>
        </div>
        <div class="col-6 col-md-3">
            <label for="joinService{{ $index }}Price" class="form-label">Price (₹) <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="number" id="joinService{{ $index }}Price" name="services[{{ $index }}][price]" value="{{ $value('price') }}" min="1" max="999999" step="{{ str_contains($value('price'), '.') ? '0.01' : '1' }}" inputmode="numeric" @class(['form-control ct-input', 'is-invalid' => $error('price')]) placeholder="e.g. 3100" required>
            <div class="invalid-feedback">{{ $error('price') ?: 'Please enter your price in whole rupees.' }}</div>
        </div>
        <div class="col-6 col-md-4">
            <label for="joinService{{ $index }}Duration" class="form-label">Time needed <span class="text-danger" aria-hidden="true">*</span></label>
            <select id="joinService{{ $index }}Duration" name="services[{{ $index }}][duration]" @class(['form-select ct-input', 'is-invalid' => $error('duration')]) required>
                <option value="">Choose</option>
                @foreach ($durations as $minutes => $label)
                    <option value="{{ $minutes }}" @selected($value('duration') === (string) $minutes)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback">{{ $error('duration') ?: 'Please choose how long it takes.' }}</div>
        </div>
    </div>
    <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0 mt-2 d-none" data-pj-remove>
        <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove this pooja
    </button>
</div>
