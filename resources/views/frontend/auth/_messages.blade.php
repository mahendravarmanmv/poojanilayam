{{--
    Flash + validation messages.
    Pass $fields (the input names the form shows its own inline errors for) to list only the other errors here;
    without $fields every error is listed (used by dashboard/profile-completion).
--}}
@if (session('success'))
    <div class="alert alert-success d-flex align-items-start gap-2 rounded-3" role="alert">
        <i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning d-flex align-items-start gap-2 rounded-3" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i><div>{{ session('warning') }}</div>
    </div>
@endif

@isset($fields)
    @php($otherErrors = collect($errors->getMessages())->except($fields)->flatten())
    @if ($otherErrors->isNotEmpty())
        <div class="alert alert-danger d-flex align-items-start gap-2 rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                @foreach ($otherErrors as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif
@else
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Please check the following:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@endisset
