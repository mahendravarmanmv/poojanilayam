@extends('frontend.account.layout')

@section('account_nav', 'profile')
@section('account_title', 'Edit Profile')
@section('account_heading', 'Edit Profile')
@section('account_lead', 'Keep your details current so bookings, sankalpam and deliveries are always right.')

@section('account_actions')
    <a href="{{ route('dashboard.profile') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to profile</a>
@endsection

@php
    $photo = $account->photoUrl();
    $prefs = $notificationPreferences + ['booking' => true, 'order' => true, 'offers' => false];
    $field = fn (string $name) => $errors->has($name) ? 'form-control is-invalid' : 'form-control';
    $select = fn (string $name) => $errors->has($name) ? 'form-select is-invalid' : 'form-select';
@endphp

@section('account_content')
    <form method="POST" action="{{ route('dashboard.profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="alert alert-danger rounded-4 d-flex gap-2" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <div>Please correct the {{ $errors->count() === 1 ? 'highlighted field' : $errors->count() . ' highlighted fields' }} below.</div>
            </div>
        @endif

        {{-- ============================ PHOTO ============================ --}}
        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acPhotoTitle">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4">
                <div class="position-relative align-self-start">
                    <span class="ac-avatar ac-avatar-lg rounded-circle d-inline-flex">
                        <img @if ($photo) src="{{ $photo }}" @endif alt="Profile photo preview" @class(['w-100 h-100 rounded-circle object-fit-cover', 'd-none' => ! $photo]) width="112" height="112" data-ac-photo-preview>
                        <span @class(['ac-avatar-inner font-serif rounded-circle w-100 h-100 d-inline-flex align-items-center justify-content-center', 'd-none' => $photo]) data-ac-photo-initials>{{ $account->initials() }}</span>
                    </span>
                    <label for="profile_photo" class="ac-photo-btn rounded-circle position-absolute bottom-0 end-0 d-inline-flex align-items-center justify-content-center" title="Choose a photo">
                        <i class="bi bi-camera-fill" aria-hidden="true"></i><span class="visually-hidden">Choose a profile photo</span>
                    </label>
                </div>
                <div>
                    <h2 id="acPhotoTitle" class="font-serif ac-h2 mb-1">Profile photo</h2>
                    <p class="ac-muted small mb-2">JPG, PNG or WebP, up to 2 MB.</p>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" @class(['form-control form-control-sm', 'is-invalid' => $errors->has('profile_photo')]) data-ac-photo>
                    <input type="hidden" name="remove_profile_photo" value="0" data-ac-photo-remove-flag>
                    @error('profile_photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <p class="small ac-muted mt-2 mb-0" data-ac-photo-note aria-live="polite"></p>
                    <button type="button" @class(['btn btn-link btn-sm text-danger p-0 mt-1', 'd-none' => ! $photo]) data-ac-photo-remove><i class="bi bi-trash me-1" aria-hidden="true"></i>Remove photo</button>
                </div>
            </div>
        </section>

        {{-- ============================ PERSONAL ============================ --}}
        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acPersonalTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">About you</p>
            <h2 id="acPersonalTitle" class="font-serif ac-h2 mb-3">Personal details</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="first_name" class="form-label">First name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $profile?->first_name) }}" class="{{ $field('first_name') }}" maxlength="100" autocomplete="given-name" required>
                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="last_name" class="form-label">Last name</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $profile?->last_name) }}" class="{{ $field('last_name') }}" maxlength="100" autocomplete="family-name">
                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="display_name" class="form-label">Display name</label>
                    <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $profile?->display_name) }}" class="{{ $field('display_name') }}" maxlength="150" autocomplete="nickname" aria-describedby="displayNameHelp">
                    <div id="displayNameHelp" class="form-text">How we greet you. Leave blank to use your full name.</div>
                    @error('display_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3 col-6">
                    <label for="gender" class="form-label">Gender</label>
                    <select id="gender" name="gender" class="{{ $select('gender') }}">
                        <option value="">Prefer not to say</option>
                        @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('gender', $profile?->gender) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3 col-6">
                    <label for="date_of_birth" class="form-label">Date of birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth ? \Illuminate\Support\Carbon::parse($profile->date_of_birth)->format('Y-m-d') : '') }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $field('date_of_birth') }}" autocomplete="bday">
                    @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        {{-- ============================ CONTACT ============================ --}}
        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acContactTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">Stay in touch</p>
            <h2 id="acContactTitle" class="font-serif ac-h2 mb-3">Contact details</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="email" class="form-label">Email <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="{{ $field('email') }}" maxlength="255" autocomplete="email" required aria-describedby="emailHelp">
                    <div id="emailHelp" class="form-text">If you change it, we will ask you to confirm the new email with a code next time you sign in.</div>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="mobile" class="form-label">Mobile number <span class="text-danger" aria-hidden="true">*</span></label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-white">+91</span>
                        <input type="tel" id="mobile" name="mobile" value="{{ old('mobile', $user->mobile) }}" class="{{ $field('mobile') }}" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel-national" required>
                        @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================ PREFERENCES ============================ --}}
        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acPrefTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">Preferences</p>
            <h2 id="acPrefTitle" class="font-serif ac-h2 mb-3">Language and updates</h2>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="preferred_language_id" class="form-label">Preferred language <span class="text-danger" aria-hidden="true">*</span></label>
                    <select id="preferred_language_id" name="preferred_language_id" class="{{ $select('preferred_language_id') }}" required>
                        <option value="">Choose a language</option>
                        @foreach ($languages as $language)
                            <option value="{{ $language->id }}" @selected((string) old('preferred_language_id', $customerProfile?->preferred_language_id ?? $profile?->preferred_language_id) === (string) $language->id)>{{ $language->name }}{{ $language->native_name ? ' (' . $language->native_name . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('preferred_language_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @if ($timezones->isNotEmpty())
                    <div class="col-md-6">
                        <label for="timezone_id" class="form-label">Time zone</label>
                        <select id="timezone_id" name="timezone_id" class="{{ $select('timezone_id') }}">
                            <option value="">India Standard Time (default)</option>
                            @foreach ($timezones as $timezone)
                                <option value="{{ $timezone->id }}" @selected((string) old('timezone_id', $profile?->timezone_id) === (string) $timezone->id)>{{ $timezone->name }}</option>
                            @endforeach
                        </select>
                        @error('timezone_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @else
                    <input type="hidden" name="timezone_id" value="{{ $profile?->timezone_id }}">
                @endif
            </div>

            <div class="d-grid gap-2">
                @foreach ([
                    ['booking_notifications', 'booking', 'Booking reminders', 'Confirmations and a reminder before your pooja or priest booking.'],
                    ['order_notifications', 'order', 'Order updates', 'When your store order is packed, shipped and delivered.'],
                    ['offer_notifications', 'offers', 'Festivals & offers', 'Festival poojas, special muhurtams and occasional offers.'],
                ] as [$name, $key, $title, $text])
                    <div class="ac-card-cream rounded-3 p-3 d-flex justify-content-between align-items-center gap-3">
                        <label for="{{ $name }}" class="mb-0">
                            <span class="d-block fw-semibold">{{ $title }}</span>
                            <span class="d-block ac-muted small">{{ $text }}</span>
                        </label>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="{{ $name }}" value="0">
                            <input class="form-check-input fs-5" type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $prefs[$key] ? '1' : '0') === '1')>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
            <a href="{{ route('dashboard.profile') }}" class="btn ac-btn-outline rounded-pill px-4">Cancel</a>
            <button type="submit" class="btn ac-btn rounded-pill px-4"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save changes</button>
        </div>
    </form>
@endsection
