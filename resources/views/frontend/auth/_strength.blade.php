{{-- Password strength meter; filled by resources/js/auth.js from the input carrying data-pg-strength="{{ $id }}". --}}
<div id="{{ $id }}" class="pg-auth-strength mt-2 d-none" aria-live="polite">
    <div class="progress" role="progressbar" aria-label="Password strength" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0">
        <div class="progress-bar"></div>
    </div>
    <div class="small mt-1 pg-auth-strength-label"></div>
</div>
