@extends('frontend.account.layout')

@section('account_nav', 'profile')
@section('account_title', 'My Profile')
@section('account_heading', 'My Profile')
@section('account_lead', 'Your personal details, used for bookings, sankalpam and deliveries.')

@section('account_actions')
    <a href="{{ route('dashboard.profile.edit') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit Profile</a>
@endsection

@php
    $photo = $account->photoUrl();
    $notProvided = 'Not added yet';
@endphp

@section('account_content')
    <div class="row g-4">
        {{-- ============================ IDENTITY ============================ --}}
        <div class="col-xl-4">
            <section class="ac-card rounded-4 p-4 text-center" aria-label="Your profile">
                <span class="ac-avatar ac-avatar-lg rounded-circle d-inline-flex mb-3">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="Profile photo of {{ $account->displayName() }}" class="w-100 h-100 rounded-circle object-fit-cover" width="112" height="112">
                    @else
                        <span class="ac-avatar-inner font-serif rounded-circle w-100 h-100 d-inline-flex align-items-center justify-content-center">{{ $account->initials() }}</span>
                    @endif
                </span>
                <h2 class="font-serif ac-h2 mb-1">{{ $account->displayName() }}</h2>
                <p class="ac-muted small mb-3">Devotee since {{ $user->created_at?->timezone('Asia/Kolkata')->format('F Y') ?? '—' }}</p>
                @if ($user->customerProfile?->customer_number)
                    <p class="small mb-3"><span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">ID {{ $user->customerProfile->customer_number }}</span></p>
                @endif

                <div class="ac-card-cream rounded-4 p-3 text-start">
                    <div class="d-flex justify-content-between small fw-semibold mb-2"><span>Profile completeness</span><span class="ac-maroon">{{ $completion['percent'] }}%</span></div>
                    <svg class="d-block w-100" height="8" viewBox="0 0 100 8" preserveAspectRatio="none" role="img" aria-label="Profile {{ $completion['percent'] }}% complete"><rect width="100" height="8" rx="4" class="ac-ring-track" fill="#fdf6ea"></rect><rect width="{{ max(4, $completion['percent']) }}" height="8" rx="4" fill="#c8962e"></rect></svg>                    @if ($completion['missing'])
                        <p class="ac-muted small mt-2 mb-0">Still to add: {{ \Illuminate\Support\Str::lower(implode(', ', $completion['missing'])) }}.</p>
                    @endif
                </div>
            </section>
        </div>

        {{-- ============================ DETAILS ============================ --}}
        <div class="col-xl-8">
            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acPersonalTitle">
                <div class="d-flex justify-content-between align-items-end gap-2 mb-3">
                    <div>
                        <p class="ac-kicker text-uppercase fw-semibold mb-1">About you</p>
                        <h2 id="acPersonalTitle" class="font-serif ac-h2 mb-0">Personal details</h2>
                    </div>
                    <a href="{{ route('dashboard.profile.edit') }}" class="ac-link small text-nowrap"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
                </div>
                <dl class="ac-dl row g-3 mb-0">
                    @foreach ([
                        ['bi-person', 'Full name', trim(($profile?->first_name ?? '') . ' ' . ($profile?->last_name ?? '')) ?: $user->name],
                        ['bi-person-badge', 'Display name', $profile?->display_name ?: $user->name],
                        ['bi-gender-ambiguous', 'Gender', $profile?->gender ? ucfirst($profile->gender) : null],
                        ['bi-cake2', 'Date of birth', $profile?->date_of_birth ? \Illuminate\Support\Carbon::parse($profile->date_of_birth)->format('j F Y') : null],
                        ['bi-translate', 'Preferred language', $profile?->preferredLanguage?->name],
                    ] as [$icon, $label, $value])
                        <div class="col-sm-6 d-flex gap-3">
                            <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                            <div class="min-w-0"><dt>{{ $label }}</dt><dd @class(['mb-0', 'ac-muted fw-normal fst-italic' => blank($value)])>{{ $value ?: $notProvided }}</dd></div>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acContactTitle">
                <p class="ac-kicker text-uppercase fw-semibold mb-1">Stay in touch</p>
                <h2 id="acContactTitle" class="font-serif ac-h2 mb-3">Contact details</h2>
                <dl class="ac-dl row g-3 mb-0">
                    <div class="col-sm-6 d-flex gap-3">
                        <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                        <div class="min-w-0"><dt>Email</dt><dd class="mb-1">{{ $user->email ?: $notProvided }}</dd>
                            @if ($user->email)
                                <x-account.badge :tone="$user->email_verified_at ? 'success' : 'warning'" :label="$user->email_verified_at ? 'Verified' : 'Not verified'" />
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex gap-3">
                        <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-phone" aria-hidden="true"></i></span>
                        <div class="min-w-0"><dt>Mobile</dt><dd class="mb-1">{{ $user->mobile ? '+91 ' . $user->mobile : $notProvided }}</dd>
                            @if ($user->mobile && $user->mobile_verified_at)
                                <x-account.badge tone="success" label="Verified" />
                            @endif
                        </div>
                    </div>
                </dl>
            </section>

            {{-- ============================ MORE ============================ --}}
            <div class="row g-3">
                @foreach ([
                    ['bi-geo-alt', 'Addresses', $defaultAddress ? collect([$defaultAddress->address_line_1, $defaultAddress->city?->name, $defaultAddress->postal_code])->filter()->implode(', ') : 'Add a delivery address for store orders and home poojas', route('dashboard.addresses'), $addressCount ? $addressCount . ' saved' : null],
                    ['bi-people', 'Family members', 'Save names for sankalpam so every booking includes your loved ones', route('dashboard.family-members'), $familyCount ? $familyCount . ' added' : null],
                    ['bi-shield-lock', 'Password & security', 'Change your password to keep your account safe', route('dashboard.change-password'), null],
                    ['bi-bell', 'Notifications', 'Booking reminders, order updates and festival wishes', route('dashboard.notifications'), null],
                ] as [$icon, $title, $text, $url, $meta])
                    <div class="col-md-6">
                        <a href="{{ $url }}" class="ac-card ac-lift rounded-4 p-3 d-flex gap-3 align-items-start text-decoration-none ac-ink h-100">
                            <span class="ac-quick-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-flex justify-content-between gap-2"><span class="fw-semibold">{{ $title }}</span>@if ($meta)<span class="small ac-gold fw-semibold text-nowrap">{{ $meta }}</span>@endif</span>
                                <span class="d-block ac-muted small">{{ $text }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
