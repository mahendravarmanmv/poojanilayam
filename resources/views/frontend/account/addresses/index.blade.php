@extends('frontend.account.layout')

@section('account_nav', 'addresses')
@section('account_title', 'My Addresses')
@section('account_heading', 'My Addresses')
@section('account_lead', 'Where we send prasadam and store orders, and where priests come for home poojas.')

@section('account_actions')
    <a href="{{ route('dashboard.addresses.add') }}" class="btn pg-btn-gold position-relative overflow-hidden rounded-pill px-4"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add address</a>
@endsection

@php
    $typeIcons = ['home' => 'bi-house-heart', 'office' => 'bi-building', 'other' => 'bi-geo-alt'];
@endphp

@section('account_content')
    @if ($addresses->isEmpty())
        <section class="ac-card rounded-4">
            <x-account.empty icon="bi-geo-alt" title="No saved addresses yet" text="Save your home or office address once, and checkout and priest bookings fill it in for you.">
                <a href="{{ route('dashboard.addresses.add') }}" class="btn ac-btn rounded-pill px-4"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add your first address</a>
            </x-account.empty>
        </section>
    @else
        <p class="ac-muted small mb-3">{{ $addresses->count() }} saved {{ \Illuminate\Support\Str::plural('address', $addresses->count()) }}. Your default address is used first at checkout.</p>

        <div class="row g-3 g-md-4">
            @foreach ($addresses as $address)
                @php
                    $type = strtolower((string) $address->address_type);
                    $place = collect([$address->city?->name, $address->state?->name])->filter()->implode(', ');
                @endphp
                <div class="col-md-6">
                    <article @class(['ac-card ac-address rounded-4 p-3 p-md-4 h-100 d-flex flex-column', 'is-default' => $address->is_default])>
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi {{ $typeIcons[$type] ?? 'bi-geo-alt' }}"></i></span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h2 class="h6 fw-semibold ac-maroon mb-0">{{ $addressTypes[$type] ?? ucfirst($type ?: 'Address') }}</h2>
                                    @if ($address->is_default)
                                        <span class="badge rounded-pill ac-badge-gold"><i class="bi bi-star-fill me-1" aria-hidden="true"></i>Default</span>
                                    @endif
                                </div>
                                <p class="fw-semibold ac-ink mb-0 mt-1 text-break">{{ $address->name }}</p>
                            </div>
                        </div>

                        <address class="ac-muted small mb-3 flex-grow-1 text-break">
                            {{ $address->address_line_1 }}@if ($address->address_line_2), {{ $address->address_line_2 }}@endif<br>
                            @if ($address->landmark){{ \Illuminate\Support\Str::startsWith(strtolower($address->landmark), ['near ', 'opp', 'behind ', 'beside ']) ? $address->landmark : 'Near ' . $address->landmark }}<br>@endif
                            {{ $place }}{{ $place ? ' – ' : '' }}{{ $address->postal_code }}<br>
                            @if ($address->country?->name){{ $address->country->name }}<br>@endif
                            @if ($address->phone)<i class="bi bi-telephone me-1" aria-hidden="true"></i>{{ $address->phone }}@endif
                        </address>

                        <div class="d-flex flex-wrap gap-2 border-top ac-sep pt-3">
                            <a href="{{ route('dashboard.addresses.edit', $address) }}" class="btn btn-sm ac-btn-outline rounded-pill px-3"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
                            @unless ($address->is_default)
                                <form method="POST" action="{{ route('dashboard.addresses.default', $address) }}" class="m-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm ac-btn-outline rounded-pill px-3"><i class="bi bi-star me-1" aria-hidden="true"></i>Make default</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('dashboard.addresses.destroy', $address) }}" class="m-0 ms-auto" data-ac-confirm="Remove this {{ strtolower($addressTypes[$type] ?? 'saved') }} address? Past orders keep their own copy of it.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm ac-btn-danger-soft rounded-pill px-3"><i class="bi bi-trash me-1" aria-hidden="true"></i>Remove</button>
                            </form>
                        </div>
                    </article>
                </div>
            @endforeach

            <div class="col-md-6">
                <a href="{{ route('dashboard.addresses.add') }}" class="ac-add-tile rounded-4 p-4 h-100 d-flex flex-column align-items-center justify-content-center text-center text-decoration-none">
                    <span class="ac-quick-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-2" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                    <span class="fw-semibold ac-maroon">Add another address</span>
                    <span class="ac-muted small">Home, office or a loved one's place</span>
                </a>
            </div>
        </div>
    @endif
@endsection
