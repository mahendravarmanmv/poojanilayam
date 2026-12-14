@extends('frontend.account.layout')

@php
    $editing = $familyMember->exists;
    $field = fn (string $name) => $errors->has($name) ? 'form-control is-invalid' : 'form-control';
    $select = fn (string $name) => $errors->has($name) ? 'form-select is-invalid' : 'form-select';
    $dob = $familyMember->date_of_birth ? \Illuminate\Support\Carbon::parse($familyMember->date_of_birth)->format('Y-m-d') : '';
    $nakshatras = ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purva Phalguni', 'Uttara Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'Purva Ashadha', 'Uttara Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'Purva Bhadrapada', 'Uttara Bhadrapada', 'Revati'];
    $rashis = ['Mesha (Aries)', 'Vrishabha (Taurus)', 'Mithuna (Gemini)', 'Karka (Cancer)', 'Simha (Leo)', 'Kanya (Virgo)', 'Tula (Libra)', 'Vrischika (Scorpio)', 'Dhanu (Sagittarius)', 'Makara (Capricorn)', 'Kumbha (Aquarius)', 'Meena (Pisces)'];
@endphp

@section('account_nav', 'family')
@section('account_title', $editing ? 'Edit Family Member' : 'Add Family Member')
@section('account_heading', $editing ? 'Edit ' . $familyMember->first_name : 'Add a Family Member')
@section('account_lead', 'These details are used in the sankalpam when you book poojas for your family.')

@section('account_actions')
    <a href="{{ route('dashboard.family-members') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>My family</a>
@endsection

@section('account_content')
    <form method="POST" action="{{ $editing ? route('dashboard.family-members.update', $familyMember) : route('dashboard.family-members.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-4 d-flex gap-2" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <div>Please correct the {{ $errors->count() === 1 ? 'highlighted field' : $errors->count() . ' highlighted fields' }} below.</div>
            </div>
        @endif

        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acMemberTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">Family member</p>
            <h2 id="acMemberTitle" class="font-serif ac-h2 mb-3">Personal details</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="first_name" class="form-label">First name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $familyMember->first_name) }}" class="{{ $field('first_name') }}" maxlength="100" required>
                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="last_name" class="form-label">Last name</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $familyMember->last_name) }}" class="{{ $field('last_name') }}" maxlength="100">
                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="relation_id" class="form-label">Relation</label>
                    <select id="relation_id" name="relation_id" class="{{ $select('relation_id') }}">
                        <option value="">Choose relation</option>
                        @foreach ($relations as $relation)
                            <option value="{{ $relation->id }}" @selected((int) old('relation_id', $familyMember->relation_id) === $relation->id)>{{ $relation->name }}</option>
                        @endforeach
                    </select>
                    @error('relation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 col-6">
                    <label for="gender" class="form-label">Gender</label>
                    <select id="gender" name="gender" class="{{ $select('gender') }}">
                        <option value="">Choose</option>
                        @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(strtolower((string) old('gender', $familyMember->gender)) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 col-6">
                    <label for="date_of_birth" class="form-label">Date of birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $dob) }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $field('date_of_birth') }}">
                    @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ac-card rounded-4 p-3 p-md-4 mb-4" aria-labelledby="acSankalpamTitle">
            <p class="ac-kicker text-uppercase fw-semibold mb-1">For the sankalpam</p>
            <h2 id="acSankalpamTitle" class="font-serif ac-h2 mb-1">Gotra and birth star</h2>
            <p class="ac-muted small mb-3">Not sure? Leave them blank. The priest will use the family name.</p>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="gotram" class="form-label">Gotra</label>
                    <input type="text" id="gotram" name="gotram" value="{{ old('gotram', $familyMember->gotram) }}" class="{{ $field('gotram') }}" maxlength="150" placeholder="e.g. Bharadwaja">
                    @error('gotram')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 col-6">
                    <label for="nakshatra" class="form-label">Nakshatra</label>
                    <input type="text" id="nakshatra" name="nakshatra" value="{{ old('nakshatra', $familyMember->nakshatra) }}" class="{{ $field('nakshatra') }}" maxlength="100" list="acNakshatras" autocomplete="off">
                    <datalist id="acNakshatras">@foreach ($nakshatras as $n)<option value="{{ $n }}"></option>@endforeach</datalist>
                    @error('nakshatra')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 col-6">
                    <label for="rashi" class="form-label">Rashi</label>
                    <input type="text" id="rashi" name="rashi" value="{{ old('rashi', $familyMember->rashi) }}" class="{{ $field('rashi') }}" maxlength="100" list="acRashis" autocomplete="off">
                    <datalist id="acRashis">@foreach ($rashis as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
                    @error('rashi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000" class="{{ $field('notes') }}" placeholder="Anything the priest should know, e.g. health prayers">{{ old('notes', $familyMember->notes) }}</textarea>
                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
            <a href="{{ route('dashboard.family-members') }}" class="btn ac-btn-outline rounded-pill px-4">Cancel</a>
            <button type="submit" class="btn ac-btn rounded-pill px-4"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ $editing ? 'Save changes' : 'Add to my family' }}</button>
        </div>
    </form>
@endsection
