{{-- The pooja rows with the empty row and package that JavaScript copies. Needs $rows, $rowErrors, $choices, $durations, $min, $max, $addText. --}}
<div data-pr-list data-pr-min="{{ $min }}" data-pr-max="{{ $max }}" data-pr-max-packages="{{ \App\Services\Priests\PriestPoojas::MAX_PACKAGES }}">
    <div class="d-grid gap-3" data-pr-rows>
        @foreach ($rows as $row)
            @include('frontend.priests._join-service', ['index' => $loop->index, 'row' => is_array($row) ? $row : []])
        @endforeach
    </div>
    <template data-pr-row-template>
        @include('frontend.priests._join-service', ['index' => '__INDEX__', 'row' => [], 'rowErrors' => null])
    </template>
    <template data-pr-package-template>
        @include('frontend.priests._join-package', ['index' => '__INDEX__', 'number' => '__PACKAGE__', 'package' => [], 'rowErrors' => null])
    </template>
    <button type="button" class="btn pg-btn-outline btn-sm rounded-pill px-3 mt-3 d-none" data-pr-add><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ $addText }}</button>
</div>
