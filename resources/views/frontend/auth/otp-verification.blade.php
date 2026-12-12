@extends('frontend.auth._layout')

@section('title', 'Verify Your Account | Pooja Go')
@section('meta_description', 'Enter the one-time code sent to your email or mobile to verify your Pooja Go account.')
@section('auth_robots', 'noindex, nofollow')

@section('auth_icon', 'bi-shield-check')
@section('auth_eyebrow', 'Verification')
@section('auth_heading', 'Verify your OTP')
@section('auth_subtitle')
    Enter the 6-digit code sent to <strong class="text-body text-break">{{ $destination ?: 'your registered contact' }}</strong>.
@endsection
@section('auth_aside_heading', 'One small step to keep your account safe.')
@section('auth_aside_text', 'Codes are valid for 10 minutes.')

@section('auth_form')
    @include('frontend.auth._messages', ['fields' => ['otp']])

    @if (app()->environment('local') && session('dev_otp'))
        <div class="alert alert-info rounded-3 text-center" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-tools me-1"></i>Development OTP</div>
            <div class="small mb-2">SMS/email delivery is not connected yet. Use this OTP for local development:</div>
            <div class="fs-3 fw-bold font-monospace">{{ session('dev_otp') }}</div>
            <div class="small text-secondary mt-2">This value is shown only when <code>APP_ENV=local</code>.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('auth.otp-verification.store') }}" class="pg-auth-form" data-pg-auth-form novalidate>
        @csrf
        <input type="hidden" name="destination" value="{{ $destination }}">
        <input type="hidden" name="purpose" value="{{ $purpose }}">

        <div class="mb-4">
            <label for="otp" class="form-label fw-semibold small pg-auth-label d-block text-center">6-digit code</label>
            <input type="text" id="otp" name="otp" value="{{ old('otp') }}"
                   class="form-control form-control-lg text-center fw-semibold pg-auth-otp mx-auto @error('otp') is-invalid @enderror"
                   placeholder="••••••" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required autofocus>
            @error('otp')<div class="invalid-feedback text-center">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill" data-pg-busy-text="Verifying...">
            Verify &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>
@endsection

@section('auth_footer')
    <a href="{{ route('auth.login') }}" class="pg-auth-link fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
@endsection
