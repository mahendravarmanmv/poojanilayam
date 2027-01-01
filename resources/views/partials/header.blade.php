@php
$headerCartCount = 0;

if (auth()->check()) {
    $headerCartCount = (int) (
        \App\Models\Cart::query()
            ->where('user_id', auth()->id())
            ->where('status', 'active')
            ->withSum('items as total_quantity', 'quantity')
            ->value('total_quantity') ?? 0
    );
}

$headerMenu = [
    ['icon' => 'bi-house-door', 'name' => 'Home', 'route' => 'home', 'active' => 'home', 'hint' => 'Welcome to PoojaGo', 'tone' => 'maroon'],
    ['icon' => 'bi-flower1', 'name' => 'Poojas', 'route' => 'pooja.index', 'active' => 'pooja.*', 'hint' => 'Book sacred rituals', 'tone' => 'saffron'],
    ['icon' => 'bi-person-badge', 'name' => 'Priests', 'route' => 'priest.index', 'active' => 'priest.*', 'hint' => 'Verified pandits near you', 'tone' => 'gold'],
    ['icon' => 'bi-stars', 'name' => 'Astrology', 'route' => 'astrology.index', 'active' => 'astrology.*', 'hint' => 'Daily horoscope for your rashi', 'tone' => 'plum'], // TEMP-HIDDEN: astrology-unfinished : hint was 'Talk to expert astrologers'
    ['icon' => 'bi-bag-heart', 'name' => 'Store', 'route' => 'store.index', 'active' => 'store.*', 'hint' => 'Pooja samagri & more', 'tone' => 'copper'],
    ['icon' => 'bi-heart', 'name' => 'Donations', 'route' => 'donation.index', 'active' => 'donation.*', 'hint' => 'Give on special occasions', 'tone' => 'rose'],
];

// Pages with full-width sections set header_container so the logo lines up with their content.
$headerContainer = trim($__env->yieldContent('header_container')) ?: 'container';

$headerUserName = auth()->check() ? (auth()->user()->name ?: 'Devotee') : null;
$headerUserInitial = $headerUserName ? mb_strtoupper(mb_substr(trim($headerUserName), 0, 1)) : null;
@endphp

{{-- Phones: Login and Register stay one tap away, above the bar (scrolls away) --}}
@guest
<nav class="pg-topbar d-md-none" aria-label="Account">
    <div class="{{ $headerContainer }} d-flex justify-content-between">
        <a href="{{ route('auth.login') }}" class="pg-topbar-link py-2"><i class="bi bi-person-circle me-1" aria-hidden="true"></i>Login</a>
        <a href="{{ route('auth.register') }}" class="pg-topbar-link py-2"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Register</a>
        <a href="{{ route('priest.join') }}" class="pg-topbar-link py-2"><i class="bi bi-person-badge me-1" aria-hidden="true"></i>Join as a Priest</a>
    </div>
</nav>
@endguest

{{-- Slim trust strip (desktop only, scrolls away) --}}
<div class="pg-topbar d-none d-lg-block small">
    <div class="{{ $headerContainer }} d-flex justify-content-between align-items-center py-1">
        <div class="d-flex align-items-center gap-4">
            <span><i class="bi bi-patch-check-fill me-1"></i>Verified priests</span>
            <span><i class="bi bi-flower2 me-1"></i>Authentic Vedic rituals</span>
            <span><i class="bi bi-shield-lock-fill me-1"></i>Secure payments</span>
        </div>
        @guest
        <span>Are you a priest? <a href="{{ route('priest.join') }}" class="pg-topbar-link fw-semibold ms-1">Join as a Priest <i class="bi bi-arrow-right" aria-hidden="true"></i></a></span>
        @else
        <span class="fst-italic opacity-75">Your Divine Pooja Partner</span>
        @endguest
    </div>
</div>

<header class="pg-header sticky-top" id="pgHeader">

    <nav class="navbar navbar-expand-xl py-0" aria-label="Main navigation">
        <div class="{{ $headerContainer }}">

            {{-- Brand --}}
            <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center py-1 me-xl-4">
                <img src="{{ asset('images/logo-white-520.webp') }}" alt="Pooja Go" width="520" height="174" class="img-fluid w-auto pn-brand-logo pg-logo">
            </a>

            {{-- Mobile actions --}}
            <div class="d-flex align-items-center gap-2 ms-auto d-xl-none">
                <a href="{{ route('search') }}" class="pg-icon-btn rounded-circle d-inline-flex align-items-center justify-content-center" aria-label="Search">
                    <i class="bi bi-search"></i>
                </a>
                <a href="{{ route('store.cart') }}" class="pg-icon-btn rounded-circle d-inline-flex align-items-center justify-content-center position-relative" aria-label="Cart">
                    <i class="bi bi-bag"></i>
                    <span data-cart-count class="pg-badge position-absolute badge rounded-pill">{{ $headerCartCount }}</span>
                </a>
                @guest
                <div class="d-none d-md-flex align-items-center gap-2">@include('partials.header-guest')</div>
                @endguest
                <button class="pg-icon-btn pg-toggler rounded-circle d-inline-flex align-items-center justify-content-center"
                    type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Open menu">
                    <i class="bi bi-list fs-4"></i>
                </button>
            </div>

            {{-- Desktop navigation --}}
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav mx-auto align-items-xl-center gap-xl-1">
                    @foreach($headerMenu as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <li class="nav-item">
                        <a href="{{ route($item['route']) }}"
                            class="nav-link pg-nav-link fw-medium position-relative px-xl-3 py-4 {{ $isActive ? 'active' : '' }}"
                            @if($isActive) aria-current="page" @endif>
                            {{ $item['name'] }}
                        </a>
                    </li>
                    @endforeach
                </ul>

                {{-- Desktop actions --}}
                <div class="d-none d-xl-flex align-items-center gap-2">
                    <a href="{{ route('search') }}" class="pg-icon-btn rounded-circle d-inline-flex align-items-center justify-content-center" aria-label="Search" title="Search">
                        <i class="bi bi-search"></i>
                    </a>

                    <a href="{{ route('store.cart') }}" class="pg-icon-btn rounded-circle d-inline-flex align-items-center justify-content-center position-relative" aria-label="Cart" title="Cart">
                        <i class="bi bi-bag"></i>
                        <span data-cart-count class="pg-badge position-absolute badge rounded-pill">{{ $headerCartCount }}</span>
                    </a>

                    <span class="pg-divider mx-2"></span>

                    @auth
                    <div class="dropdown">
                        <button class="btn pg-account-btn rounded-pill d-flex align-items-center gap-2 ps-1 pe-3 py-1 dropdown-toggle"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="pg-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold">{{ $headerUserInitial }}</span>
                            <span class="pg-account-name text-truncate">{{ \Illuminate\Support\Str::words($headerUserName, 1, '') }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end border-0 rounded-4 p-0 mt-3 overflow-hidden pg-dropdown">
                            {{-- Greeting card --}}
                            <div class="pg-dd-head position-relative overflow-hidden d-flex align-items-center gap-3 px-3 py-3">
                                <i class="bi bi-flower3 pg-dd-mandala position-absolute" aria-hidden="true"></i>
                                <span class="pg-avatar pg-dd-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0">{{ $headerUserInitial }}</span>
                                <span class="min-w-0 position-relative">
                                    <span class="d-block text-uppercase fw-bold pg-dd-eyebrow">Namaste <span aria-hidden="true">🙏</span></span>
                                    <span class="d-block fw-semibold text-white text-truncate">{{ $headerUserName }}</span>
                                    @if(auth()->user()->email)
                                    <span class="d-block small pg-dd-email text-truncate">{{ auth()->user()->email }}</span>
                                    @endif
                                </span>
                            </div>

                            {{-- Links --}}
                            <ul class="list-unstyled mb-0 p-2">
                                @foreach([
                                    ['route' => 'dashboard.index', 'match' => 'dashboard.index', 'icon' => 'bi-grid-1x2', 'tone' => 'maroon', 'name' => 'Dashboard', 'hint' => 'Your sacred space'],
                                    ['route' => 'dashboard.bookings', 'match' => 'dashboard.bookings*', 'icon' => 'bi-calendar2-check', 'tone' => 'saffron', 'name' => 'My Bookings', 'hint' => 'Poojas and priest bookings'],
                                    ['route' => 'dashboard.orders', 'match' => 'dashboard.orders*', 'icon' => 'bi-box-seam', 'tone' => 'copper', 'name' => 'My Orders', 'hint' => 'Track store orders'],
                                    ['route' => 'dashboard.profile', 'match' => 'dashboard.profile*', 'icon' => 'bi-person', 'tone' => 'gold', 'name' => 'Profile', 'hint' => 'Details and preferences'],
                                ] as $link)
                                @php $isHere = request()->routeIs($link['match']); @endphp
                                <li>
                                    <a class="dropdown-item pg-dd-item pg-tone-{{ $link['tone'] }} d-flex align-items-center gap-3 rounded-3 px-2 py-2 {{ $isHere ? 'active' : '' }}"
                                        href="{{ route($link['route']) }}" @if($isHere) aria-current="page" @endif>
                                        <span class="pg-dd-gem rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $link['icon'] }}"></i></span>
                                        <span class="flex-grow-1 lh-sm">
                                            <span class="d-block fw-semibold">{{ $link['name'] }}</span>
                                            <span class="d-block small pg-dd-hint">{{ $link['hint'] }}</span>
                                        </span>
                                        <i class="bi bi-chevron-right pg-dd-chevron"></i>
                                    </a>
                                </li>
                                @endforeach
                            </ul>

                            {{-- Logout --}}
                            <div class="px-3 pb-3">
                                <form method="POST" action="{{ route('auth.logout') }}">
                                    @csrf
                                    <button type="submit" class="btn pg-dd-logout w-100 rounded-pill d-flex align-items-center justify-content-center gap-2 py-2">
                                        <i class="bi bi-box-arrow-right"></i> Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @else
                    @include('partials.header-guest')
                    @endauth
                </div>
            </div>

        </div>
    </nav>

    {{-- Mobile menu --}}
    <div class="offcanvas offcanvas-end pn-mobile-menu pg-offcanvas border-0" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">

        <div class="offcanvas-header pg-offcanvas-head text-white py-3">
            <img src="{{ asset('images/logo-white-520.webp') }}" alt="Pooja Go" width="520" height="174" class="img-fluid w-auto pg-m-logo" id="mobileMenuLabel">
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column p-0">

            {{-- Account card --}}
            <div class="p-3">
                @auth
                <div class="d-flex align-items-center gap-3 bg-white rounded-4 shadow-sm p-3">
                    <span class="pg-avatar pg-avatar-lg rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0">{{ $headerUserInitial }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="small text-secondary">Namaste</div>
                        <div class="fw-semibold text-truncate">{{ $headerUserName }}</div>
                    </div>
                    <a href="{{ route('dashboard.index') }}" class="btn btn-sm pg-btn-maroon rounded-pill px-3">Dashboard</a>
                </div>
                @else
                <div class="bg-white rounded-4 shadow-sm p-3 text-center">
                    <div class="fw-semibold mb-1">Namaste <span aria-hidden="true">🙏</span></div>
                    <div class="small text-secondary mb-3">Sign in to book poojas and track your orders</div>
                    <div class="row g-2">
                        <div class="col-6"><a href="{{ route('auth.login') }}" class="btn pg-btn-maroon w-100 rounded-pill py-2">Login</a></div>
                        <div class="col-6"><a href="{{ route('auth.register') }}" class="btn pg-btn-gold w-100 rounded-pill py-2">Register</a></div>
                        <div class="col-12"><a href="{{ route('priest.join') }}" class="pg-auth-link small fw-semibold d-inline-block py-1"><i class="bi bi-person-badge me-1" aria-hidden="true"></i>Are you a priest? Join as a Priest</a></div>
                    </div>
                </div>
                @endauth
            </div>

            {{-- Menu --}}
            <nav class="px-3 flex-grow-1" aria-label="Mobile navigation">
                <div class="d-flex align-items-center gap-2 px-1 mb-3">
                    <i class="bi bi-flower3 text-pn-gold"></i>
                    <span class="small text-uppercase fw-bold text-pn-gold pg-m-heading">Explore</span>
                    <span class="flex-grow-1 pg-m-rule"></span>
                </div>
                @php
                    // Phone menu cards (illustrated, like the approved sample). Home is the logo, so it isn't repeated here.
                    $mobileCards = [
                        ['name' => 'Poojas', 'hint' => 'Book sacred rituals online', 'route' => 'pooja.index', 'active' => 'pooja.*', 'img' => 'images/menu/poojas-temple.webp', 'tint' => 'rose'],
                        ['name' => 'Priests', 'hint' => 'Verified pandits near you', 'route' => 'priest.index', 'active' => 'priest.*', 'img' => 'images/menu/priests-havan.webp', 'tint' => 'peach'],
                        ['name' => 'Astrology', 'hint' => 'Daily horoscope for your rashi', 'route' => 'astrology.index', 'active' => 'astrology.*', 'img' => 'images/menu/astrology-zodiac.webp', 'tint' => 'lilac'], // TEMP-HIDDEN: astrology-unfinished : hint was 'Consult expert astrologers'
                        ['name' => 'Store', 'hint' => 'Pooja samagri, Idols & more', 'route' => 'store.index', 'active' => 'store.*', 'img' => 'images/menu/store-gift-bag.webp', 'tint' => 'cream'],
                        ['name' => 'Donations', 'hint' => 'Support temples & divine causes', 'route' => 'donation.index', 'active' => 'donation.*', 'img' => 'images/menu/donations-hand.webp', 'tint' => 'blush'],
                        ['name' => 'My Orders', 'hint' => 'Track bookings & orders', 'route' => 'dashboard.orders', 'active' => 'dashboard.orders*', 'img' => 'images/menu/orders-calendar.webp', 'tint' => 'sand'],
                    ];
                @endphp
                <div class="row row-cols-2 g-2 g-sm-3 pg-m-grid">
                    @foreach($mobileCards as $card)
                    @php $isActive = request()->routeIs($card['active']); @endphp
                    <div class="col">
                        <a href="{{ route($card['route']) }}"
                            class="pg-m-card pg-tint-{{ $card['tint'] }} d-flex align-items-center h-100 rounded-4 pe-2 py-3 position-relative overflow-hidden text-decoration-none {{ $isActive ? 'active' : '' }}"
                            @if($isActive) aria-current="page" @endif>
                            <img src="{{ asset($card['img']) }}" alt="" class="pg-m-art position-absolute" width="300" height="300" loading="lazy">
                            <span class="pg-m-text d-flex flex-column min-w-0 lh-sm pb-4 ms-auto position-relative">
                                <span class="fw-bold font-serif pg-m-name">{{ $card['name'] }}</span>
                                <span class="small pg-m-hint mt-1">{{ $card['hint'] }}</span>
                            </span>
                            <span class="pg-m-go position-absolute rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-arrow-right"></i></span>
                        </a>
                    </div>
                    @endforeach
                </div>

                @auth
                <div class="d-flex align-items-center gap-2 px-1 mt-4 mb-3">
                    <i class="bi bi-person-heart text-pn-gold"></i>
                    <span class="small text-uppercase fw-bold text-pn-gold pg-m-heading">My Account</span>
                    <span class="flex-grow-1 pg-m-rule"></span>
                </div>
                <div class="row g-2">
                    <div class="col-6"><a href="{{ route('dashboard.bookings') }}" class="pg-m-quick d-flex align-items-center gap-2 rounded-4 p-2 text-decoration-none"><span class="pg-m-quick-icon rounded-3 d-inline-flex align-items-center justify-content-center"><i class="bi bi-calendar2-check"></i></span><span class="small fw-semibold">Bookings</span></a></div>
                    <div class="col-6"><a href="{{ route('dashboard.profile') }}" class="pg-m-quick d-flex align-items-center gap-2 rounded-4 p-2 text-decoration-none"><span class="pg-m-quick-icon rounded-3 d-inline-flex align-items-center justify-content-center"><i class="bi bi-person"></i></span><span class="small fw-semibold">Profile</span></a></div>
                </div>
                @endauth
            </nav>

            {{-- Footer --}}
            <div class="p-3 mt-3 border-top">
                @auth
                <form method="POST" action="{{ route('auth.logout') }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100 rounded-pill"><i class="bi bi-box-arrow-right me-1"></i> Logout</button>
                </form>
                @endauth
                <div class="d-flex justify-content-center gap-3 small text-secondary">
                    <span><i class="bi bi-patch-check-fill text-pn-gold me-1"></i>Verified</span>
                    <span><i class="bi bi-shield-lock-fill text-pn-gold me-1"></i>Secure</span>
                    <span><i class="bi bi-headset text-pn-gold me-1"></i>Support</span>
                </div>
            </div>

        </div>
    </div>

</header>

<script>
    (() => {
        const header = document.getElementById('pgHeader');
        if (!header) return;
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 24);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        // Expose the header's live height so sticky page bars can sit right under it.
        const setHeight = () => document.documentElement.style.setProperty('--pg-header-h', header.offsetHeight + 'px');
        setHeight();
        if ('ResizeObserver' in window) new ResizeObserver(setHeight).observe(header);
    })();
</script>
