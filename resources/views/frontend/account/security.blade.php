@extends('frontend.account.layout')

@section('account_nav', 'security')
@section('account_title', 'Change Password')
@section('account_heading', 'Password & Security')
@section('account_lead', 'A strong password keeps your bookings, orders and offerings safe.')

@php
    $pwFields = [
        ['current_password', 'Current password', 'current-password', false],
        ['new_password', 'New password', 'new-password', true],
        ['new_password_confirmation', 'Confirm new password', 'new-password', false],
    ];
@endphp

@section('account_content')
    <div class="row g-4">
        <div class="col-xl-7">
            <section class="ac-card rounded-4 p-3 p-md-4" aria-labelledby="acPwTitle">
                <p class="ac-kicker text-uppercase fw-semibold mb-1">Security</p>
                <h2 id="acPwTitle" class="font-serif ac-h2 mb-3">Change your password</h2>

                <form method="POST" action="{{ route('dashboard.change-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    {{-- Helps password managers save the new password against this account. --}}
                    <input type="text" name="username" value="{{ $user->email }}" autocomplete="username" class="d-none" tabindex="-1" aria-hidden="true">

                    @foreach ($pwFields as [$name, $label, $autocomplete, $strength])
                        <div class="mb-3">
                            <label for="{{ $name }}" class="form-label">{{ $label }}</label>
                            <div class="input-group has-validation">
                                <input type="password" id="{{ $name }}" name="{{ $name }}" @class(['form-control', 'is-invalid' => $errors->has($name)]) autocomplete="{{ $autocomplete }}" required maxlength="128" @if ($strength) data-ac-strength aria-describedby="acPwRules" @endif>
                                <button type="button" class="btn ac-btn-outline" data-ac-toggle-pw="{{ $name }}" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                                @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @if ($strength)
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <div class="ac-meter rounded-pill flex-grow-1 overflow-hidden"><div class="ac-meter-bar h-100 rounded-pill" data-ac-meter data-level="0"></div></div>
                                    <span class="small fw-semibold ac-muted" data-ac-meter-label aria-live="polite"></span>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mt-4">
                        <a href="{{ route('auth.forgot-password') }}" class="ac-link small">Forgot your current password?</a>
                        <button type="submit" class="btn ac-btn rounded-pill px-4"><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Update password</button>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-xl-5">
            <section class="ac-card ac-card-cream rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acRulesTitle">
                <h2 id="acRulesTitle" class="font-serif ac-h2 mb-3">A strong password has</h2>
                <ul id="acPwRules" class="list-unstyled d-grid gap-2 mb-0 small">
                    @foreach (['length' => 'At least 8 characters', 'case' => 'Upper and lower case letters', 'number' => 'At least one number', 'symbol' => 'At least one symbol, like ! @ # $'] as $key => $text)
                        <li class="ac-rule d-flex align-items-center gap-2" data-ac-rule="{{ $key }}">
                            <i class="bi bi-circle" aria-hidden="true"></i><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ $text }}
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="ac-card rounded-4 p-3 p-md-4" aria-label="Safety tips">
                <div class="d-flex gap-3">
                    <span class="ac-quick-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                    <div class="small">
                        <p class="fw-semibold mb-1">Stay safe</p>
                        <p class="ac-muted mb-0">Pooja Go will never ask for your password, OTP or card details by phone, WhatsApp or email. Use a password you do not use on other websites.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
