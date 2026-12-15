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
    ['icon' => 'bi-stars', 'name' => 'Astrology', 'route' => 'astrology.index', 'active' => 'astrology.*', 'hint' => 'Talk to expert astrologers', 'tone' => 'plum'],
    ['icon' => 'bi-bag-heart', 'name' => 'Store', 'route' => 'store.index', 'active' => 'store.*', 'hint' => 'Pooja samagri & more', 'tone' => 'copper'],
    ['icon' => 'bi-heart', 'name' => 'Donations', 'route' => 'donation.index', 'active' => 'donation.*', 'hint' => 'Give on special occasions', 'tone' => 'rose'],
];

// Pages with full-width sections set header_container so the logo lines up with their content.
$headerContainer = trim($__env->yieldContent('header_container')) ?: 'container';

$headerUserName = auth()->check() ? (auth()->user()->name ?: 'Devotee') : null;
$headerUserInitial = $headerUserName ? mb_strtoupper(mb_substr(trim($headerUserName), 0, 1)) : null;
@endphp

{{-- Slim trust strip (desktop only, scrolls away) --}}
<div class="pg-topbar d-none d-lg-block small">
    <div class="{{ $headerContainer }} d-flex justify-content-between align-items-center py-1">
        <div class="d-flex align-items-center gap-4">
            <span><i class="bi bi-patch-check-fill me-1"></i>Verified priests</span>
            <span><i class="bi bi-flower2 me-1"></i>Authentic Vedic rituals</span>
            <span><i class="bi bi-shield-lock-fill me-1"></i>Secure payments</span>
        </div>
        <span class="fst-italic opacity-75">Your Divine Pooja Partner</span>
    </div>
</div>

<header class="pg-header sticky-top" id="pgHeader">

    <nav class="navbar navbar-expand-xl py-0" aria-label="Main navigation">
        <div class="{{ $headerContainer }}">

            {{-- Brand --}}
            <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center py-1 me-xl-4">
                <img src="{{ asset('images/logo-white.webp') }}" alt="Pooja Go" class="img-fluid pn-brand-logo pg-logo">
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
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2 mt-2 pg-dropdown">
                            <li class="px-3 py-2 small text-secondary">Namaste, <span class="fw-semibold text-dark">{{ $headerUserName }}</span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ route('dashboard.index') }}"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ route('dashboard.bookings') }}"><i class="bi bi-calendar2-check me-2"></i>My Bookings</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ route('dashboard.orders') }}"><i class="bi bi-box-seam me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ route('dashboard.profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('auth.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item rounded-3 py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    @else
                    <a href="{{ route('auth.login') }}" class="btn pg-login-btn border-0 rounded-pill fw-semibold px-4 py-2 position-relative overflow-hidden">
                        <i class="bi bi-person-circle me-1"></i> Login
                    </a>
                    @endauth
                </div>
            </div>

        </div>
    </nav>

    {{-- Mobile menu --}}
    <div class="offcanvas offcanvas-end pn-mobile-menu pg-offcanvas border-0" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">

        <div class="offcanvas-header pg-offcanvas-head text-white py-3">
            <img src="{{ asset('images/logo-white.webp') }}" alt="Pooja Go" class="img-fluid pg-m-logo" id="mobileMenuLabel">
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
                    <a href="{{ route('auth.login') }}" class="btn pg-btn-maroon w-100 rounded-pill py-2">Login / Register</a>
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
                <div class="row row-cols-2 g-2 g-sm-3 pg-m-grid">
                    @foreach($headerMenu as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <div class="col">
                        <a href="{{ route($item['route']) }}"
                            class="pg-m-tile pg-tone-{{ $item['tone'] }} d-flex flex-column h-100 rounded-4 p-3 position-relative overflow-hidden text-decoration-none {{ $isActive ? 'active' : '' }}"
                            @if($isActive) aria-current="page" @endif>
                            <i class="bi {{ $item['icon'] }} pg-m-watermark position-absolute" aria-hidden="true"></i>
                            <span class="d-flex justify-content-between align-items-start mb-3">
                                <span class="pg-m-gem rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                </span>
                                @if($isActive)
                                <span class="badge rounded-pill pg-m-here">You're here</span>
                                @else
                                <span class="pg-m-arrow rounded-circle d-inline-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-right"></i></span>
                                @endif
                            </span>
                            <span class="fw-bold pg-m-name lh-sm">{{ $item['name'] }}</span>
                            <span class="small pg-m-hint lh-sm mt-1">{{ $item['hint'] }}</span>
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
                    <div class="col-6"><a href="{{ route('dashboard.orders') }}" class="pg-m-quick d-flex align-items-center gap-2 rounded-4 p-2 text-decoration-none"><span class="pg-m-quick-icon rounded-3 d-inline-flex align-items-center justify-content-center"><i class="bi bi-box-seam"></i></span><span class="small fw-semibold">Orders</span></a></div>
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
