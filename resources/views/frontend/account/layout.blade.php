@extends('layouts.app')

{{--
    Shared shell for the devotee account pages: maroon greeting band, side menu
    (pill menu on phones and tablets), toasts for flash messages.
    Pages set: account_nav (menu key), account_title, account_heading,
    account_lead, optional account_actions, and account_content.
    $account (App\Services\Account\CustomerAccount) comes from a view composer.
--}}

@php
    $accountActive = trim($__env->yieldContent('account_nav'));
    $accountMenu = [
        'My journey' => [
            ['dashboard', 'dashboard.index', 'bi-grid-1x2', 'Dashboard', null],
            ['bookings', 'dashboard.bookings', 'bi-calendar2-heart', 'My Bookings', null],
            ['orders', 'dashboard.orders', 'bi-bag-heart', 'My Orders', null],
            ['donations', 'dashboard.donations', 'bi-gift', 'My Donations', null],
            ['wishlist', 'dashboard.wishlist', 'bi-heart', 'Wishlist', null],
        ],
        'My account' => [
            ['profile', 'dashboard.profile', 'bi-person', 'Profile', null],
            ['addresses', 'dashboard.addresses', 'bi-geo-alt', 'Addresses', null],
            ['family', 'dashboard.family-members', 'bi-people', 'Family Members', null],
            ['notifications', 'dashboard.notifications', 'bi-bell', 'Notifications', $accountUnread ?: null],
            ['security', 'dashboard.change-password', 'bi-shield-lock', 'Change Password', null],
        ],
    ];
    $accountPhoto = $account->photoUrl();
@endphp

@section('title', trim($__env->yieldContent('account_title')) . ' | Pooja Go')
@section('meta_description', 'Your Pooja Go devotee account: bookings, orders, donations and profile.')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="ac-page pb-5" data-ac-page>

    {{-- ============================ GREETING BAND ============================ --}}
    <section class="pp-hero ac-hero position-relative overflow-hidden">
        <div class="pp-hero-glow position-absolute top-0 end-0 pe-none" aria-hidden="true"></div>
        <div class="container position-relative py-4 py-lg-5">
            <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 gap-md-4">
                <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                    <span class="ac-avatar rounded-circle d-inline-flex flex-shrink-0">
                        @if ($accountPhoto)
                            <img src="{{ $accountPhoto }}" alt="" class="w-100 h-100 rounded-circle object-fit-cover" width="72" height="72">
                        @else
                            <span class="ac-avatar-inner font-serif rounded-circle w-100 h-100 d-inline-flex align-items-center justify-content-center">{{ $account->initials() }}</span>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="ac-greet text-uppercase fw-semibold mb-1">
                            <i class="bi bi-brightness-alt-high me-1" aria-hidden="true"></i>{{ \App\Services\Account\CustomerAccount::greeting() }}, {{ $account->firstName() }} <span aria-hidden="true">🙏</span>
                        </p>
                        <h1 class="font-serif ac-title mb-1">@yield('account_heading')</h1>
                        <p class="ac-lead small mb-0 d-none d-sm-block">@yield('account_lead')</p>
                    </div>
                </div>
                @hasSection('account_actions')
                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">@yield('account_actions')</div>
                @endif
            </div>
        </div>
    </section>

    {{-- Menu on phones and tablets --}}
    <nav class="container d-lg-none mt-3" aria-label="Account menu">
        <div class="ac-pills ac-scroll-x d-flex gap-2 overflow-auto pb-1">
            @foreach (collect($accountMenu)->flatten(1) as [$key, $route, $icon, $label, $badge])
                <a href="{{ route($route) }}" @class(['ac-pill d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 small fw-semibold text-nowrap text-decoration-none flex-shrink-0', 'active' => $accountActive === $key]) @if ($accountActive === $key) aria-current="page" @endif>
                    <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
                    @if ($badge)<span class="badge rounded-pill text-bg-danger">{{ $badge }}</span>@endif
                </a>
            @endforeach
        </div>
    </nav>

    <div class="container mt-3 mt-lg-4">
        <div class="row g-4">
            {{-- ============================ SIDE MENU ============================ --}}
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="ac-aside">
                    <nav class="ac-card rounded-4 p-3" aria-label="Account menu">
                        @foreach ($accountMenu as $group => $items)
                            <p @class(['ac-nav-group text-uppercase fw-semibold px-2 mb-2', 'mt-3' => ! $loop->first])>{{ $group }}</p>
                            <ul class="list-unstyled d-grid gap-1 mb-0">
                                @foreach ($items as [$key, $route, $icon, $label, $badge])
                                    <li>
                                        <a href="{{ route($route) }}" @class(['ac-nav-link d-flex align-items-center gap-3 rounded-3 px-2 py-2 text-decoration-none', 'active' => $accountActive === $key]) @if ($accountActive === $key) aria-current="page" @endif>
                                            <span class="ac-nav-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                                            <span class="flex-grow-1">{{ $label }}</span>
                                            @if ($badge)<span class="badge rounded-pill text-bg-danger">{{ $badge }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                        <hr class="ac-sep my-3">
                        <form method="POST" action="{{ route('auth.logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="ac-nav-link ac-nav-logout d-flex align-items-center gap-3 rounded-3 px-2 py-2 w-100 border-0 bg-transparent text-start">
                                <span class="ac-nav-icon rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></span>
                                Logout
                            </button>
                        </form>
                    </nav>

                    <div class="ac-blessing rounded-4 p-3 mt-3 text-center">
                        <i class="bi bi-headset ac-gold fs-4" aria-hidden="true"></i>
                        <p class="fw-semibold ac-maroon small mb-1 mt-1">Need help with a booking?</p>
                        <p class="ac-muted small mb-2">Our seva team is happy to help.</p>
                        <a href="{{ route('support.contact') }}" class="ac-link small">Contact support <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            </aside>

            {{-- ============================ PAGE ============================ --}}
            <div class="col-lg-9 min-w-0">
                @yield('account_content')
            </div>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session('success') || session('error') || session('status'))
        <div class="pg-toasts position-fixed d-grid gap-2" aria-live="polite">
            @foreach (['success' => session('success') ?? session('status'), 'error' => session('error')] as $kind => $message)
                @if ($message)
                    <div class="pg-toast is-{{ $kind }} position-relative overflow-hidden rounded-4" role="{{ $kind === 'error' ? 'alert' : 'status' }}" data-pg-toast="7000">
                        <div class="d-flex align-items-center gap-3 p-3">
                            <span class="pg-toast-mark rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $kind === 'error' ? 'bi-exclamation-lg' : 'bi-check-lg' }}" aria-hidden="true"></i></span>
                            <p class="pg-toast-title font-serif fw-semibold lh-sm text-break mb-0 flex-grow-1">{{ $message }}</p>
                            <button type="button" class="pg-toast-close btn-close flex-shrink-0 align-self-start" aria-label="Close" data-pg-toast-close></button>
                        </div>
                        <span class="pg-toast-life is-long position-absolute bottom-0 start-0 w-100" aria-hidden="true"></span>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Shared "are you sure?" dialog for forms marked data-ac-confirm --}}
    <div class="modal fade" id="acConfirmModal" tabindex="-1" aria-labelledby="acConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content ac-modal rounded-4 border-0 text-center p-2">
                <div class="modal-body pt-4">
                    <span class="ac-empty-icon ac-confirm-icon d-inline-flex align-items-center justify-content-center rounded-circle mb-3" aria-hidden="true"><i class="bi bi-question-lg"></i></span>
                    <h2 class="font-serif ac-h2 mb-2" id="acConfirmTitle">Are you sure?</h2>
                    <p class="ac-muted small mb-0" data-ac-confirm-text></p>
                </div>
                <div class="modal-footer border-0 pt-0 flex-nowrap">
                    <button type="button" class="btn ac-btn-outline rounded-pill flex-fill" data-bs-dismiss="modal">No, keep it</button>
                    <button type="button" class="btn ac-btn-cancel rounded-pill flex-fill" data-ac-confirm-ok>Yes, continue</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
