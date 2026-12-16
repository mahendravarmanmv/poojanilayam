@extends('frontend.account.layout')

@section('account_nav', 'family')
@section('account_title', 'My Family')
@section('account_heading', 'My Family')
@section('account_lead', 'Save your loved ones once, with gotra and nakshatra, and include them in every sankalpam.')

@section('account_actions')
    @unless ($needsProfile)
        <a href="{{ route('dashboard.family-members.add') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Add member</a>
    @endunless
@endsection

@section('account_content')
    @if ($needsProfile)
        <section class="ac-card rounded-4">
            <x-account.empty icon="bi-person-vcard" title="First, complete your profile" text="Your family list is kept with your devotee profile. Add your name and details, then come back to add your family.">
                <a href="{{ route('dashboard.profile.edit') }}" class="btn ac-btn rounded-pill px-4">Complete profile</a>
            </x-account.empty>
        </section>
    @elseif ($familyMembers->isEmpty())
        <section class="ac-card rounded-4">
            <x-account.empty icon="bi-people" title="Your family list is empty" text="Add your parents, spouse and children with their gotra and nakshatra. We'll offer them in the sankalpam when you book a pooja.">
                <a href="{{ route('dashboard.family-members.add') }}" class="btn ac-btn rounded-pill px-4"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Add a family member</a>
            </x-account.empty>
        </section>
    @else
        <div class="ac-blessing rounded-4 p-3 p-md-4 mb-4 d-flex align-items-center gap-3">
            <span class="ac-stat-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-people-fill"></i></span>
            <p class="mb-0 small ac-ink"><span class="font-serif fs-5 ac-maroon me-1">{{ $familyMembers->count() }}</span>{{ \Illuminate\Support\Str::plural('member', $familyMembers->count()) }} in your family. May the blessings you seek reach each of them. <span aria-hidden="true">🙏</span></p>
        </div>

        <div class="row g-3 g-md-4">
            @foreach ($familyMembers as $member)
                @php
                    $fullName = trim($member->first_name . ' ' . $member->last_name);
                    $initials = mb_strtoupper(mb_substr($member->first_name, 0, 1) . mb_substr((string) $member->last_name, 0, 1));
                    $dob = $member->date_of_birth ? \Illuminate\Support\Carbon::parse($member->date_of_birth) : null;
                    $facts = array_filter([
                        'Born' => $dob ? $dob->format('j M Y') . ' (' . $dob->age . ' yrs)' : null,
                        'Gotra' => $member->gotram,
                        'Nakshatra' => $member->nakshatra,
                        'Rashi' => $member->rashi,
                    ]);
                @endphp
                <div class="col-md-6 col-xl-4">
                    <article class="ac-card ac-lift rounded-4 p-3 p-md-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="ac-member-avatar font-serif rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">{{ $initials }}</span>
                            <div class="min-w-0">
                                <h2 class="h6 fw-semibold ac-maroon mb-0 text-break">{{ $fullName }}</h2>
                                <p class="small ac-muted mb-0">{{ $member->relation?->name ?? 'Family member' }}@if ($member->gender) · {{ ucfirst($member->gender) }}@endif</p>
                            </div>
                        </div>

                        @if ($facts)
                            <dl class="ac-dl row g-2 small mb-3">
                                @foreach ($facts as $label => $value)
                                    <div class="col-6"><dt>{{ $label }}</dt><dd class="mb-0">{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        @else
                            <p class="small ac-muted mb-3">Add gotra and nakshatra for a complete sankalpam.</p>
                        @endif
                        @if ($member->notes)
                            <p class="small ac-muted fst-italic mb-3 text-break">“{{ \Illuminate\Support\Str::limit($member->notes, 120) }}”</p>
                        @endif

                        <div class="d-flex gap-2 border-top ac-sep pt-3 mt-auto">
                            <a href="{{ route('dashboard.family-members.edit', $member) }}" class="btn btn-sm ac-btn-outline rounded-pill px-3"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
                            <form method="POST" action="{{ route('dashboard.family-members.destroy', $member) }}" class="m-0 ms-auto" data-ac-confirm="Remove {{ $fullName }} from your family list?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm ac-btn-danger-soft rounded-pill px-3"><i class="bi bi-trash me-1" aria-hidden="true"></i>Remove</button>
                            </form>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
@endsection
