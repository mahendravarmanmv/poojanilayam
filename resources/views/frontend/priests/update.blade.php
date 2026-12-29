@extends('layouts.app')

{{--
    Private page behind the link the team sends to a registered priest (/priest-update/...).
    $state: closed (link ended), confirm (asks the registered mobile number) or form.
    Looks and behaves like the registration page: styles priest-join.css, script priest-join.js.
--}}

@php
    $puErrors = $errors->getBag('priest');
    $puPhoneLink = preg_replace('/[^0-9+]/', '', $support['phone']);
    $puTitle = 'Update your priest details | Pooja Go';
    $puDescription = 'Your private link to update your priest profile on Pooja Go.';
@endphp

@section('title', $puTitle)
@section('meta_description', $puDescription)

@push('head')
    <meta name="robots" content="noindex, nofollow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $puTitle }}">
    <meta property="og:description" content="{{ $puDescription }}">
    <meta property="og:image" content="{{ asset('images/home/join-as-priest.jpg') }}">
@endpush

@section('content')
<div class="pd-page ct-page">
    @include('frontend.priests._mandala')

    <section class="pt-3 pt-md-4 pb-4 pb-md-5">
        <div class="container">
            <div class="row g-4 g-xl-5 justify-content-center">
                <div class="col-lg-8">
                    <div id="join-form" class="pj-form ct-card rounded-4 overflow-hidden">
                        <div class="pp-hero position-relative overflow-hidden text-center px-3 py-3">
                            <div class="pj-band-mandala pp-gold position-absolute top-50 start-0 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
                            <div class="pj-band-mandala pp-gold position-absolute top-50 start-100 pe-none" aria-hidden="true"><svg class="d-block w-100 h-100"><use href="#ppMandala"/></svg></div>
                            <div class="position-relative">
                                <h1 class="pj-band-title font-serif mb-0">{{ $state === 'closed' ? 'This link has ended' : 'Update your details' }}</h1>
                                <p class="pp-soft mb-0">{{ $state === 'closed' ? 'Your saved details are safe.' : 'Your private page on Pooja Go.' }}</p>
                            </div>
                        </div>

                        <div class="p-3 p-sm-4 px-lg-5">
                        @if ($state === 'closed')
                            <div class="text-center py-3 py-md-4">
                                <span class="pj-medal rounded-circle d-inline-flex align-items-center justify-content-center mb-3"><i class="bi bi-link-45deg" aria-hidden="true"></i></span>
                                <p class="col-md-10 mx-auto mb-4">Links work for a few days only, to keep your details private. Please call us and we will send you a new one.</p>
                                <a href="tel:{{ $puPhoneLink }}" class="btn btn-pn btn-lg rounded-pill px-4"><i class="bi bi-telephone-fill me-2" aria-hidden="true"></i>{{ $support['phone'] }}</a>
                            </div>
                        @elseif ($state === 'confirm')
                            <form method="POST" action="{{ route('priest.update.confirm', $token) }}" class="col-md-9 mx-auto py-2 py-md-4">
                                @csrf
                                <p class="mb-3">Namaste. To keep your details private, please enter the mobile number you registered with.</p>
                                <label for="updateMobile" class="form-label">Registered mobile number</label>
                                <div class="input-group input-group-lg has-validation">
                                    <span class="input-group-text pj-icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" id="updateMobile" name="mobile" maxlength="16" @class(['form-control ct-input', 'is-invalid' => $puErrors->has('mobile')]) placeholder="10-digit mobile number" autocomplete="tel" inputmode="tel" required autofocus>
                                    <div class="invalid-feedback">{{ $puErrors->first('mobile') }}</div>
                                </div>
                                <button type="submit" class="btn btn-pn btn-lg rounded-pill w-100 mt-4">Continue</button>
                            </form>
                        @else
                            @php
                                $puMissing = fn (string $key) => in_array($key, $missing, true);
                                $puOld = $puErrors->any();
                                $puRows = $puOld ? array_values(array_filter((array) old('services', []), 'is_array')) : array_map([\App\Services\Priests\PriestPoojas::class, 'formRow'], $values['services']);
                                $puLanguages = array_map('intval', array_filter($puOld ? (array) old('languages', []) : $values['languages'], 'is_scalar'));
                                $puDays = array_map('intval', array_filter($puOld ? (array) old('days', []) : ($values['times']['days'] ?? []), 'is_scalar'));
                                $puTime = fn (string $key, int $window, int $side) => $puOld ? old($key) : ($values['times']['windows'][$window][$side] ?? '');
                                $puResult = session('priest_update_result');
                                $puFields = [
                                    ['location', 'City or area', 'bi-geo-alt', 'text', ['maxlength' => 150, 'placeholder' => 'e.g. Hyderabad'], 'Please enter your city or area.'],
                                    ['experience_years', 'Years of experience', 'bi-award', 'number', ['min' => 0, 'max' => 70, 'step' => 1, 'inputmode' => 'numeric', 'placeholder' => 'e.g. 12'], 'Please enter your years of experience (0 to 70).'],
                                    ['specialization', 'Main specialization', 'bi-flower1', 'text', ['maxlength' => 150, 'list' => 'updateSpecializations', 'placeholder' => 'e.g. Vedic Poojas'], 'Please enter your main specialization.'],
                                ];
                            @endphp

                            @if ($puResult === 'sent' || $puResult === 'same')
                                <div class="alert alert-success rounded-4 d-flex gap-3" role="status">
                                    <i class="bi bi-check-circle-fill fs-4 lh-1" aria-hidden="true"></i>
                                    <div><strong class="d-block">Thank you. We have received your details.</strong>Our team will check them, and then they appear on your profile. You can still change them here until {{ $expires->format('j M, g:i A') }}.</div>
                                </div>
                            @elseif ($puResult === 'removed')
                                <div class="alert alert-success rounded-4" role="status">Your changes are taken back. Your saved details stay as they are.</div>
                            @elseif ($puResult === 'nothing')
                                <div class="alert alert-warning rounded-4" role="status">You have not changed anything yet.</div>
                            @elseif ($puResult === 'refreshed')
                                <div class="alert alert-warning rounded-4" role="status">Our team updated your details while this page was open. Please check them below, then make your changes again.</div>
                            @elseif ($waiting)
                                <div class="alert alert-info rounded-4" role="status">Waiting for our team to check: {{ implode(', ', $waiting) }}.</div>
                            @endif

                            <div id="joinError" @class(['alert alert-danger d-flex align-items-start gap-2 rounded-4 small', 'd-none' => ! $puErrors->any()]) role="alert">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>Please check the highlighted fields.@if ($puErrors->any()) If you had chosen a photo, please choose it again.@endif</span>
                            </div>

                            <form method="POST" action="{{ route('priest.update.store', $token) }}" enctype="multipart/form-data" novalidate data-pj-form data-pj-start="1">
                                @csrf
                                <input type="hidden" name="seen" value="{{ $seen }}">

                                <div data-pj-step>
                                    {{-- Locked: only the team changes these --}}
                                    <h2 class="pj-legend font-serif mb-3">About you</h2>
                                    <div class="row g-3">
                                        @foreach ($locked as [$puIcon, $puLabel, $puValue])
                                            <div class="col-md-6">
                                                <label for="updateLocked{{ $loop->index }}" class="form-label">{{ $puLabel }}</label>
                                                <div class="input-group input-group-lg">
                                                    <span class="input-group-text pj-icon" aria-hidden="true"><i class="bi {{ $puIcon }}"></i></span>
                                                    <input type="text" id="updateLocked{{ $loop->index }}" value="{{ $puValue }}" class="form-control ct-input bg-body-secondary" readonly aria-describedby="updateLockedHelp">
                                                    <span class="input-group-text" aria-hidden="true"><i class="bi bi-lock-fill"></i></span>
                                                </div>
                                            </div>
                                        @endforeach
                                        <div class="col-12 mt-2"><div id="updateLockedHelp" class="form-text mt-0">To change these, please call us on <a href="tel:{{ $puPhoneLink }}" class="pd-link">{{ $support['phone'] }}</a>.</div></div>

                                        <div class="col-12">
                                            <label for="joinPhoto" class="form-label">Your photo @if (in_array('photo', $stillMissing, true))<span class="badge rounded-pill text-bg-warning ms-1">Missing</span>@endif</label>
                                            <div class="pj-photo-box d-flex align-items-center gap-3 rounded-4 p-3">
                                                <span class="pj-photo rounded-circle overflow-hidden d-inline-flex align-items-center justify-content-center flex-shrink-0" data-pj-preview>
                                                    @if ($photo)<img src="{{ $photo }}" alt="Your photo" width="84" height="84" class="w-100 h-100 object-fit-cover">@else<i class="bi bi-person" aria-hidden="true"></i>@endif
                                                </span>
                                                <div class="flex-grow-1 pd-minw-0">
                                                    <input type="file" id="joinPhoto" name="photo" accept="image/jpeg,image/png,image/webp" @class(['form-control ct-input', 'is-invalid' => $puErrors->has('photo')]) aria-describedby="joinPhotoHelp">
                                                    <div class="invalid-feedback" data-pj-photo-error>{{ $puErrors->first('photo') ?: 'Please choose a JPG, PNG or WebP photo.' }}</div>
                                                    <div id="joinPhotoHelp" class="form-text">A clear face photo. Devotees see it on your profile.</div>
                                                    @if ($photoWaiting)
                                                        <div class="form-check mt-2">
                                                            <input type="checkbox" class="form-check-input" id="updateRemovePhoto" name="remove_photo" value="1">
                                                            <label class="form-check-label small" for="updateRemovePhoto">Remove the new photo I sent</label>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        @foreach ($puFields as [$puKey, $puLabel, $puIcon, $puType, $puAttributes, $puMessage])
                                            <div class="col-md-6">
                                                <label for="update_{{ $puKey }}" class="form-label">{{ $puLabel }} @if (in_array($puKey, $stillMissing, true))<span class="badge rounded-pill text-bg-warning ms-1">Missing</span>@endif</label>
                                                <div class="input-group input-group-lg has-validation">
                                                    <span class="input-group-text pj-icon" aria-hidden="true"><i class="bi {{ $puIcon }}"></i></span>
                                                    <input type="{{ $puType }}" id="update_{{ $puKey }}" name="{{ $puKey }}" value="{{ $puOld ? old($puKey) : $values[$puKey] }}" @class(['form-control ct-input', 'is-invalid' => $puErrors->has($puKey)]) autocomplete="off" @foreach ($puAttributes as $puName => $puSetting){{ $puName }}="{{ $puSetting }}" @endforeach @required(! $puMissing($puKey))>
                                                    <div class="invalid-feedback">{{ $puMessage }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                        <datalist id="updateSpecializations">
                                            @foreach ($specializations as $puOption)<option value="{{ $puOption }}"></option>@endforeach
                                        </datalist>

                                        <div class="col-12" role="group" aria-labelledby="updateLanguagesLabel">
                                            <p id="updateLanguagesLabel" class="form-label mb-2">Languages you speak @if (in_array('languages', $stillMissing, true))<span class="badge rounded-pill text-bg-warning ms-1">Missing</span>@endif</p>
                                            <div class="d-flex flex-wrap gap-2" data-pj-languages="{{ $puMissing('languages') ? 'optional' : '' }}">
                                                @foreach ($languages as $puLanguage)
                                                    <div>
                                                        <input type="checkbox" class="btn-check" name="languages[]" id="updateLanguage{{ $puLanguage->id }}" value="{{ $puLanguage->id }}" autocomplete="off" @checked(in_array($puLanguage->id, $puLanguages, true))>
                                                        <label class="pj-choice rounded-pill px-3 py-2" for="updateLanguage{{ $puLanguage->id }}">{{ $puLanguage->name }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div @class(['invalid-feedback', 'd-block' => $puErrors->hasAny(['languages', 'languages.*'])]) data-pj-languages-error>Please choose at least one language.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="updateBio" class="form-label">A few lines about you @if (in_array('bio', $stillMissing, true))<span class="badge rounded-pill text-bg-warning ms-1">Missing</span>@endif</label>
                                            <textarea id="updateBio" name="bio" rows="4" maxlength="{{ max(1000, mb_strlen($values['bio'])) }}" @class(['form-control ct-input', 'is-invalid' => $puErrors->has('bio')]) placeholder="Where you studied, the temples you served, the areas you travel to.">{{ $puOld ? old('bio') : $values['bio'] }}</textarea>
                                            <div class="invalid-feedback">Please keep this under 1000 characters.</div>
                                        </div>
                                    </div>

                                    {{-- ---------- Poojas ---------- --}}
                                    <h2 class="pj-legend font-serif mt-5 mb-1">Your poojas @if (in_array('services', $stillMissing, true))<span class="badge rounded-pill text-bg-warning fs-6">Missing</span>@endif</h2>
                                    <p class="small pd-muted mb-3">The poojas you perform, your own packages and prices, and how long each one takes.</p>
                                    @if ($puErrors->has('services'))<div class="text-danger small mb-2">{{ $puErrors->first('services') }}</div>@endif
                                    @foreach ($requests as $puRequest)
                                        <div class="pj-service rounded-4 p-3 mb-3">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <strong class="pj-ink">{{ $puRequest['name'] }}</strong>
                                                <span @class(['badge rounded-pill', 'text-bg-warning' => ! $puRequest['rejected'], 'text-bg-danger' => $puRequest['rejected']])>{{ $puRequest['rejected'] ? 'Not approved' : 'Waiting for approval' }}</span>
                                            </div>
                                            @if ($puRequest['note'])<p class="small mb-0 mt-1">{{ $puRequest['note'] }}</p>@endif
                                            <ul class="list-unstyled small pd-muted mt-1 mb-2">
                                                @foreach ($puRequest['packages'] as $puPackage)<li>{{ $puPackage }}</li>@endforeach
                                            </ul>
                                            <div class="form-check mb-0">
                                                <input type="checkbox" class="form-check-input" id="updateTakeBack{{ $puRequest['id'] }}" name="take_back[]" value="{{ $puRequest['id'] }}">
                                                <label class="form-check-label small" for="updateTakeBack{{ $puRequest['id'] }}">{{ $puRequest['rejected'] ? 'Remove this pooja from my list' : 'Take this request back' }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                    @include('frontend.priests._join-services', ['rows' => $puRows, 'rowErrors' => $puErrors, 'min' => $minServices, 'max' => $maxServices, 'addText' => 'Add a pooja'])

                                    {{-- ---------- Days and times ---------- --}}
                                    <h2 class="pj-legend font-serif mt-5 mb-1">When you are free @if (in_array('times', $stillMissing, true))<span class="badge rounded-pill text-bg-warning fs-6">Missing</span>@endif</h2>
                                    @if ($hours && ! $values['times'])
                                        <div class="small mb-2"><span class="pd-muted">Saved now:</span> @foreach ($hours as $puLine)<span class="d-block">{{ implode(': ', $puLine) }}</span>@endforeach</div>
                                        <p class="small pd-muted mb-3">Leave this part empty to keep these times. What you choose here replaces them.</p>
                                    @else
                                        <p class="small pd-muted mb-3">The days and times devotees can book you every week.</p>
                                    @endif
                                    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Days you are free">
                                        @foreach ($days as $puDay => $puLabel)
                                            <div>
                                                <input type="checkbox" class="btn-check" name="days[]" id="updateDay{{ $puDay }}" value="{{ $puDay }}" autocomplete="off" @checked(in_array($puDay, $puDays, true))>
                                                <label class="pj-choice rounded-pill px-3 py-2" for="updateDay{{ $puDay }}">{{ $puLabel }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="row g-3">
                                        @foreach ([['from1', 'From', 0, 0], ['to1', 'To', 0, 1], ['from2', 'Again from', 1, 0], ['to2', 'To', 1, 1]] as [$puKey, $puLabel, $puWindow, $puSide])
                                            <div class="col-6 col-md-3">
                                                <label for="update_{{ $puKey }}" class="form-label">{{ $puLabel }} @if ($puWindow)<span class="fw-normal pd-muted">(optional)</span>@endif</label>
                                                <select id="update_{{ $puKey }}" name="{{ $puKey }}" @class(['form-select ct-input', 'is-invalid' => $puErrors->has('times')])>
                                                    <option value="">Choose</option>
                                                    @foreach ($times as $puValue => $puText)<option value="{{ $puValue }}" @selected($puTime($puKey, $puWindow, $puSide) === $puValue)>{{ $puText }}</option>@endforeach
                                                </select>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($puErrors->has('times'))<div class="text-danger small mt-2">{{ $puErrors->first('times') }}</div>@endif
                                </div>

                                <button type="submit" class="btn btn-pn btn-lg rounded-pill w-100 mt-5" data-pj-submit data-pj-busy-text="Sending...">Send my details</button>
                                <p class="small pd-muted text-center mt-2 mb-0">Our team checks every change before it shows on the website.</p>
                            </form>
                        @endif
                        </div>
                    </div>
                </div>

                @if ($state === 'form')
                    <div class="col-lg-4 d-none d-lg-block">
                        <div class="ct-aside">
                            <div class="pj-card pp-hero position-relative overflow-hidden rounded-4 p-4 text-center" data-pj-card>
                                @include('frontend.priests._oms')
                                <div class="position-relative">
                                    <p class="lg-kicker small fw-semibold text-uppercase mb-3">How devotees will see you</p>
                                    <div class="pp-portrait-wrap position-relative mx-auto">
                                        @include('frontend.priests._portrait', ['name' => $name, 'photo' => $photo])
                                    </div>
                                    <p class="font-serif h4 text-white text-break mb-1" data-pj-card-name>{{ $name }}</p>
                                    <p class="pp-gold small fw-semibold text-break mb-3" data-pj-card-title>Your specialization</p>
                                    <div class="d-flex flex-wrap justify-content-center gap-2">
                                        <span class="pp-chip rounded-pill"><i class="bi bi-award me-1" aria-hidden="true"></i><span data-pj-card-years>Experience</span></span>
                                        <span class="pp-chip rounded-pill text-break"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i><span data-pj-card-place>City</span></span>
                                        <span class="pp-chip rounded-pill"><i class="bi bi-translate me-1" aria-hidden="true"></i><span data-pj-card-languages>Languages</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
