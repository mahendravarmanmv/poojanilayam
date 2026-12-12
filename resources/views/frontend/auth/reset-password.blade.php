@extends('frontend.auth._layout')

@section('title', 'Set a New Password | Pooja Go')
@section('meta_description', 'Choose a new password for your Pooja Go account.')
@section('auth_robots', 'noindex, nofollow')

@push('head')
    {{-- Keep the reset token in this URL from leaking to other sites. --}}
    <meta name="referrer" content="same-origin">
@endpush

@section('auth_icon', 'bi-shield-lock')
@section('auth_eyebrow', 'Account recovery')
@section('auth_heading', 'Set a new password')
@section('auth_subtitle', $token ? 'Choose a strong password you have not used before.' : 'Open the reset link from your email, or paste the reset code below.')
@section('auth_aside_heading', 'A fresh start for your account.')
@section('auth_aside_text', 'After resetting, you will be signed out of other devices for your safety.')

@section('auth_form')
    @include('frontend.auth._messages', ['fields' => $token ? ['email', 'password'] : ['email', 'token', 'password']])

    @if (session('dev_reset_token'))
        <div class="alert alert-warning rounded-3" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-tools me-1"></i>Development reset code</div>
            <p class="small mb-2">Shown only in local development. Use it to fill the reset code field.</p>
            <div class="input-group">
                <input type="text" id="devResetToken" class="form-control font-monospace small" value="{{ session('dev_reset_token') }}" readonly aria-label="Development reset code">
                <button type="button" class="btn btn-outline-secondary" data-pg-fill-from="devResetToken" data-pg-fill-to="token">Use code</button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('auth.reset-password.store') }}" class="pg-auth-form" data-pg-auth-form novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold small pg-auth-label">Email address</label>
            <div class="input-group input-group-lg has-validation">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="email" maxlength="191" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($token)
            <input type="hidden" id="token" name="token" value="{{ $token }}">
        @else
            <div class="mb-3">
                <label for="token" class="form-label fw-semibold small pg-auth-label">Reset code</label>
                <div class="input-group input-group-lg has-validation">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input type="text" id="token" name="token" value="{{ old('token') }}"
                           class="form-control @error('token') is-invalid @enderror"
                           placeholder="Paste the code from your email" autocomplete="off" required>
                    @error('token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-12">
                <label for="password" class="form-label fw-semibold small pg-auth-label">New password</label>
                <div class="input-group input-group-lg has-validation">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Min. 8 characters" minlength="8" autocomplete="new-password" required
                           data-pg-strength="passwordStrength" @if ($token) autofocus @endif>
                    <button type="button" class="btn pg-auth-eye" data-pg-password-toggle="password" aria-label="Show password" aria-pressed="false">
                        <i class="bi bi-eye"></i>
                    </button>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @include('frontend.auth._strength', ['id' => 'passwordStrength'])
            </div>
            <div class="col-12">
                <label for="password_confirmation" class="form-label fw-semibold small pg-auth-label">Confirm password</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="form-control" placeholder="Re-enter password" minlength="8" autocomplete="new-password" required>
                    <button type="button" class="btn pg-auth-eye" data-pg-password-toggle="password_confirmation" aria-label="Show password" aria-pressed="false">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill" data-pg-busy-text="Saving...">
            Reset Password <i class="bi bi-check2-circle ms-1"></i>
        </button>
    </form>
@endsection

@section('auth_footer')
    Remembered it?
    <a href="{{ route('auth.login') }}" class="pg-auth-link fw-semibold">Back to Login</a>
    <span class="mx-1">·</span>
    <a href="{{ route('auth.forgot-password') }}" class="pg-auth-link">Send a new link</a>
@endsection
