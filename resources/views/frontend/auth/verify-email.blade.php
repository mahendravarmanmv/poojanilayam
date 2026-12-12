@extends('frontend.auth._layout')

@section('title', 'Verify Your Contact | Pooja Go')
@section('meta_description', 'Verify your email or mobile number to start using your Pooja Go account.')
@section('auth_robots', 'noindex, nofollow')

@section('auth_icon', 'bi-envelope-check')
@section('auth_eyebrow', 'Verification')
@section('auth_heading', 'Verify your contact')
@section('auth_subtitle', 'Pooja Go uses a one-time code to verify new accounts. Continue to enter your code.')

@section('auth_form')
    <a href="{{ route('auth.otp-verification') }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill">
        Continue to OTP Verification <i class="bi bi-arrow-right ms-1"></i>
    </a>
@endsection

@section('auth_footer')
    <a href="{{ route('auth.login') }}" class="pg-auth-link fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
@endsection
