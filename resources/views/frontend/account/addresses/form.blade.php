@extends('frontend.account.layout')

@php
    $editing = $address->exists;
    $field = fn (string $name) => $errors->has($name) ? 'form-control is-invalid' : 'form-control';
    $select = fn (string $name) => $errors->has($name) ? 'form-select is-invalid' : 'form-select';
    $countryId = (int) old('country_id', $address->country_id);
    $stateId = (int) old('state_id', $address->state_id);
    $cityId = (int) old('city_id', $address->city_id);
    $type = old('address_type', $address->address_type ?: 'home');
    $typeIcons = ['home' => 'bi-house-heart', 'office' => 'bi-building', 'other' => 'bi-geo-alt'];
@endphp

@section('account_nav', 'addresses')
@section('account_title', $editing ? 'Edit Address' : 'Add Address')
@section('account_heading', $editing ? 'Edit Address' : 'Add a New Address')
@section('account_lead', 'Please give the full address with a nearby landmark so deliveries and priests reach you easily.')

@section('account_actions')
    <a href="{{ route('dashboard.addresses') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All addresses</a>
@endsection

@section('account_content')
    <form method="POST" action="{{ $editing ? route('dashboard.addresses.update', $address) : route('dashboard.addresses.store') }}" novalidate data-ac-address-form data-cities-url="{{ route('dashboard.addresses.cities') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-4 d-flex gap-2" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <div>Please correct the {{ $errors->count() === 1 ? 'highlighted field' : $errors->count() . ' highlighted fields' }} below.</div>
            </div>
        @endif

        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acAddrWhoTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">Contact</p>
            <h2 id="acAddrWhoTitle" class="font-serif ac-h2 mb-3">Who receives it</h2>

            <fieldset class="mb-3">
                <legend class="form-label mb-2">Save as</legend>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($addressTypes as $value => $label)
                        <input type="radio" class="btn-check" name="address_type" id="type_{{ $value }}" value="{{ $value }}" autocomplete="off" @checked($type === $value)>
                        <label class="btn ac-choice rounded-pill px-3" for="type_{{ $value }}"><i class="bi {{ $typeIcons[$value] }} me-1" aria-hidden="true"></i>{{ $label }}</label>
                    @endforeach
                </div>
                @error('address_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </fieldset>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Full name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $address->name) }}" class="{{ $field('name') }}" maxlength="150" autocomplete="name" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone number <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone', $address->phone) }}" class="{{ $field('phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" required>
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acAddrWhereTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">Location</p>
            <h2 id="acAddrWhereTitle" class="font-serif ac-h2 mb-3">Address</h2>
            <div class="row g-3">
                <div class="col-12">
                    <label for="address_line_1" class="form-label">House no., building, street <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" id="address_line_1" name="address_line_1" value="{{ old('address_line_1', $address->address_line_1) }}" class="{{ $field('address_line_1') }}" maxlength="255" autocomplete="address-line1" required>
                    @error('address_line_1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="address_line_2" class="form-label">Area, colony</label>
                    <input type="text" id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $address->address_line_2) }}" class="{{ $field('address_line_2') }}" maxlength="255" autocomplete="address-line2">
                    @error('address_line_2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="landmark" class="form-label">Landmark</label>
                    <input type="text" id="landmark" name="landmark" value="{{ old('landmark', $address->landmark) }}" class="{{ $field('landmark') }}" maxlength="255" placeholder="e.g. Opposite Sri Rama temple">
                    @error('landmark')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div @class(['col-md-6', 'd-none' => $countries->count() === 1])>
                    <label for="country_id" class="form-label">Country <span class="text-danger" aria-hidden="true">*</span></label>
                    <select id="country_id" name="country_id" class="{{ $select('country_id') }}" required data-ac-country>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected($countryId === $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                    @error('country_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="state_id" class="form-label">State <span class="text-danger" aria-hidden="true">*</span></label>
                    <select id="state_id" name="state_id" class="{{ $select('state_id') }}" required data-ac-state>
                        <option value="">Choose a state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state->id }}" data-country="{{ $state->country_id }}" @selected($stateId === $state->id)>{{ $state->name }}</option>
                        @endforeach
                    </select>
                    @error('state_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="city_id" class="form-label">City <span class="text-danger" aria-hidden="true">*</span></label>
                    <select id="city_id" name="city_id" class="{{ $select('city_id') }}" required data-ac-city @disabled($cities->isEmpty())>
                        <option value="">{{ $cities->isEmpty() ? 'Choose a state first' : 'Choose a city' }}</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected($cityId === $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                    @error('city_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text d-none" data-ac-city-note role="status"></div>
                </div>
                <div class="col-md-6">
                    <label for="postal_code" class="form-label">Pincode <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}" class="{{ $field('postal_code') }}" maxlength="10" inputmode="numeric" autocomplete="postal-code" required>
                    @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-check form-switch mt-4">
                <input type="hidden" name="is_default" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="is_default" name="is_default" value="1" @checked(old('is_default', $address->is_default || $isDefaultOnly)) @disabled($address->is_default)>
                <label class="form-check-label" for="is_default">Use as my default address</label>
                @if ($address->is_default)
                    <input type="hidden" name="is_default" value="1">
                    <div class="form-text">This is your default address. Make another address the default to change it.</div>
                @elseif ($isDefaultOnly)
                    <div class="form-text">Your first address becomes your default.</div>
                @endif
            </div>
        </section>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
            <a href="{{ route('dashboard.addresses') }}" class="btn ac-btn-outline rounded-pill px-4">Cancel</a>
            <button type="submit" class="btn ac-btn rounded-pill px-4"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ $editing ? 'Save changes' : 'Save address' }}</button>
        </div>
    </form>
@endsection
