@extends('frontend.auth._layout')

@section('title', 'Forgot Password | Pooja Go')
@section('meta_description', 'Forgot your Pooja Go password? Enter your registered email and we will send you a secure link to set a new one.')
@section('auth_robots', 'noindex, follow')

@section('auth_icon', 'bi-key')
@section('auth_eyebrow', 'Account recovery')
@section('auth_heading', 'Forgot password?')
@section('auth_subtitle', 'Enter your registered email and we will send you a secure link to reset it.')
@section('auth_aside_heading', 'Lost your way? We will guide you back.')
@section('auth_aside_text', 'Reset links are valid for 60 minutes and can be used only once.')

@section('auth_form')
    @include('frontend.auth._messages', ['fields' => ['email']])

    <form method="POST" action="{{ route('auth.forgot-password.store') }}" class="pg-auth-form" data-pg-auth-form novalidate>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label fw-semibold small pg-auth-label">Email address</label>
            <div class="input-group input-group-lg has-validation">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="email" maxlength="191" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill" data-pg-busy-text="Sending...">
            Send Reset Link <i class="bi bi-send ms-1"></i>
        </button>
    </form>
@endsection

@section('auth_footer')
    <a href="{{ route('auth.login') }}" class="pg-auth-link fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
@endsection
