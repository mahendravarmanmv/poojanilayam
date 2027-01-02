@extends('frontend.auth._layout')

@section('title', 'Create Your Account | Pooja Go')
@section('meta_description', 'Create a free Pooja Go account to book poojas and verified Vedic priests, shop pooja essentials, donate for special occasions and track everything in one place.')

@section('auth_compact', '1')
@section('auth_heading', 'Create your account')
@section('auth_aside_heading', 'Begin your devotional journey with us.')

@section('auth_form')
    @include('frontend.auth._messages', ['fields' => ['name', 'email', 'mobile', 'password']])
    {{-- Who is registering? Priests have their own form. --}}
    <nav class="row g-2 mb-3" aria-label="Register as">
        <div class="col-6">
            <span class="pg-auth-choice is-active d-flex align-items-center justify-content-center gap-1 h-100 rounded-3 p-2 text-nowrap fw-semibold" aria-current="page">
                <i class="bi bi-person-heart" aria-hidden="true"></i>I am a devotee
            </span>
        </div>
        <div class="col-6">
            <a href="{{ route('priest.join') }}" class="pg-auth-choice d-flex align-items-center justify-content-center gap-1 h-100 rounded-3 p-2 text-nowrap fw-semibold text-decoration-none">
                <i class="bi bi-person-badge" aria-hidden="true"></i>I am a priest
            </a>
        </div>
    </nav>

    @include('frontend.auth._google', ['from' => 'register'])

    <form method="POST" action="{{ route('auth.register.store') }}" class="pg-auth-form" data-pg-auth-form novalidate>
        @csrf

        <div class="mb-2">
            <label for="name" class="form-label fw-semibold small mb-1 pg-auth-label">Full name <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror"
                       placeholder="Your full name" autocomplete="name" maxlength="150" required autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-12 col-sm-6">
                <label for="email" class="form-label fw-semibold small mb-1 pg-auth-label">Email <span class="text-danger">*</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="Your email" autocomplete="email" maxlength="191" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-text mt-1"><i class="bi bi-info-circle me-1"></i>We send your code to this email.</div>
            </div>
            <div class="col-12 col-sm-6">
                <label for="mobile" class="form-label fw-semibold small mb-1 pg-auth-label">Mobile <span class="text-secondary fw-normal">(optional)</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text small fw-semibold">+91</span>
                    <input type="tel" id="mobile" name="mobile" value="{{ old('mobile') }}"
                           class="form-control @error('mobile') is-invalid @enderror"
                           placeholder="10-digit number" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" autocomplete="tel-national">
                    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-12 col-sm-6">
                <label for="password" class="form-label fw-semibold small mb-1 pg-auth-label">Password <span class="text-danger">*</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="8+ characters" autocomplete="new-password" minlength="8" required
                           data-pg-strength="passwordStrength">
                    <button type="button" class="btn pg-auth-eye" data-pg-password-toggle="password" aria-label="Show password" aria-pressed="false">
                        <i class="bi bi-eye"></i>
                    </button>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @include('frontend.auth._strength', ['id' => 'passwordStrength'])
            </div>
            <div class="col-12 col-sm-6">
                <label for="password_confirmation" class="form-label fw-semibold small mb-1 pg-auth-label">Confirm password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="form-control" placeholder="Type it again" autocomplete="new-password" minlength="8" required>
                    <button type="button" class="btn pg-auth-eye" data-pg-password-toggle="password_confirmation" aria-label="Show password" aria-pressed="false">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <button type="submit" class="btn pg-btn-maroon btn-lg w-100 rounded-pill" data-pg-busy-text="Creating account...">
            Create Account <i class="bi bi-arrow-right ms-1"></i>
        </button>
        <p class="small text-secondary text-center mt-2 mb-0">We'll send a one-time code to verify your email.</p>
        <p class="small text-secondary text-center mt-1 mb-0">By creating an account you agree to our <a href="{{ route('terms') }}" class="pg-auth-link" target="_blank" rel="noopener">Terms &amp; Conditions</a> and <a href="{{ route('privacy') }}" class="pg-auth-link" target="_blank" rel="noopener">Privacy Policy</a>.</p>
    </form>
@endsection

@section('auth_footer')
    Already have an account?
    <a href="{{ route('auth.login') }}" class="pg-auth-link fw-semibold">Login</a>
@endsection
