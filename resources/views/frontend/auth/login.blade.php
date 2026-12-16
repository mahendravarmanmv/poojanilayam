@extends('frontend.auth._layout')

@section('title', 'Login to Your Account | Pooja Go')
@section('meta_description', 'Login to Pooja Go to book poojas and Vedic priests, track your store orders and donations, and manage your devotional services in one place.')

@section('auth_icon', 'bi-person-circle')
@section('auth_eyebrow', 'Welcome back')
@section('auth_heading', 'Login to Pooja Go')
@section('auth_subtitle', 'Continue your spiritual journey with us.')

@section('auth_form')
    @include('frontend.auth._messages', ['fields' => ['identifier', 'password']])
    @include('frontend.auth._google', ['from' => 'login'])

    <form method="POST" action="{{ route('auth.login.store') }}" class="pg-auth-form" data-pg-auth-form novalidate>
        @csrf

        <div class="mb-3">
            <label for="identifier" class="form-label fw-semibold small pg-auth-label">Email or mobile number</label>
            <div class="input-group input-group-lg has-validation">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}"
                       class="form-control @error('identifier') is-invalid @enderror"
                       placeholder="you@example.com or 98xxxxxxxx" autocomplete="username" maxlength="191" required autofocus
                       @error('identifier') aria-describedby="identifierError" @enderror>
                @error('identifier')<div id="identifierError" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-baseline">
                <label for="password" class="form-label fw-semibold small pg-auth-label">Password</label>
                <a href="{{ route('auth.forgot-password') }}" class="small pg-auth-link">Forgot password?</a>
            </div>
            <div class="input-group input-group-lg has-validation">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Your password" autocomplete="current-password" required
                       @error('password') aria-describedby="passwordError" @enderror>
                <button type="button" class="btn pg-auth-eye" data-pg-password-toggle="password" aria-label="Show password" aria-pressed="false">
                    <i class="bi bi-eye"></i>
                </button>
                @error('password')<div id="passwordError" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
            <label class="form-check-label small" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill" data-pg-busy-text="Signing in...">
            Login <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>
@endsection

@section('auth_footer')
    New to Pooja Go?
    <a href="{{ route('auth.register') }}" class="pg-auth-link fw-semibold">Create an account</a>
@endsection
