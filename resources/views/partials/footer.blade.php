@php
    // Contact details come from the admin's "contact" settings (the same ones the Contact page uses).
    // Cached for 10 minutes so the footer doesn't add a query to every page; unset values are simply hidden.
    $pgFooterContact = \Illuminate\Support\Facades\Cache::remember('footer.contact', 600, function () {
        try {
            return \App\Models\SystemSetting::query()
                ->where('group', 'contact')
                ->where('is_public', true)
                ->where('is_active', true)
                ->pluck('value', 'key')
                ->only(['phone', 'email', 'hours'])
                ->filter()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    });

    $pgFooterColumns = [
        'Services' => [
            ['Poojas', route('pooja.index')],
            ['Priests', route('priest.index')],
            ['Temples', route('temple.index')],
            ['Astrology', route('astrology.index')],
            ['Digital Pooja', route('digital-pooja.index')],
            ['Store', route('store.index')],
        ],
        'Company' => [
            ['About Us', route('about')],
            ['Donations', route('donation.index')],
            ['Festivals', route('festival.index')],
            ['Blog', route('blog.index')],
            ['Careers', route('careers')],
        ],
        'Support' => [
            ['Contact Us', route('support.contact')],
            ['Help Center', route('support.help-center')],
            ['FAQs', route('faq')],
            ['Track Order', route('store.track-order')],
        ],
    ];

    // Replace '#' with the real profile links when they are ready.
    $pgFooterSocial = [
        ['Instagram', 'bi-instagram', '#'],
        ['YouTube', 'bi-youtube', '#'],
        ['Facebook', 'bi-facebook', '#'],
    ];

    $pgFooterLegal = [
        ['Privacy Policy', route('privacy')],
        ['Terms & Conditions', route('terms')],
        ['Refund Policy', route('refund')],
        ['Shipping Policy', route('shipping')],
        ['Disclaimer', route('disclaimer')],
    ];
@endphp

<footer class="pg-footer mt-0">

{{-- Newsletter Section --}}
<section class="pg-newsletter position-relative overflow-hidden text-center py-5">

    {{-- Mandala pattern: defined once, reused in the corners and the footer watermark --}}
    <svg width="0" height="0" class="position-absolute" aria-hidden="true">
        <defs>
            <ellipse id="pn-petal-lg" cx="100" cy="28" rx="10" ry="24"/>
            <ellipse id="pn-petal-sm" cx="100" cy="60" rx="5" ry="13"/>
            <symbol id="pn-mandala" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1">
                <circle cx="100" cy="100" r="98" stroke-width=".6"/>
                <circle cx="100" cy="100" r="76" stroke-dasharray="2 4"/>
                <circle cx="100" cy="100" r="46"/>
                <circle cx="100" cy="100" r="30"/>
                <circle cx="100" cy="100" r="8"/>
                @foreach (range(0, 330, 30) as $deg)
                    <use href="#pn-petal-lg" transform="rotate({{ $deg }} 100 100)"/>
                @endforeach
                @foreach (range(15, 345, 30) as $deg)
                    <use href="#pn-petal-sm" transform="rotate({{ $deg }} 100 100)"/>
                @endforeach
            </symbol>
        </defs>
    </svg>

    <svg class="pg-newsletter-mandala position-absolute top-0 start-0 translate-middle pe-none" width="420" height="420" aria-hidden="true"><use href="#pn-mandala"/></svg>
    <svg class="pg-newsletter-mandala position-absolute top-100 start-0 translate-middle pe-none" width="420" height="420" aria-hidden="true"><use href="#pn-mandala"/></svg>
    <svg class="pg-newsletter-mandala position-absolute top-0 start-100 translate-middle pe-none" width="420" height="420" aria-hidden="true"><use href="#pn-mandala"/></svg>
    <svg class="pg-newsletter-mandala position-absolute top-100 start-100 translate-middle pe-none" width="420" height="420" aria-hidden="true"><use href="#pn-mandala"/></svg>

    <div class="container position-relative">
        <div class="row justify-content-center">
            <div class="col-12 col-md-9 col-lg-7">

                {{-- Eyebrow with flanking rules --}}
                <div class="d-flex align-items-center justify-content-center gap-3 mb-3">
                    <span class="pg-eyebrow-rule"></span>
                    <span class="pg-newsletter-eyebrow text-uppercase fw-semibold">Stay connected</span>
                    <span class="pg-eyebrow-rule pg-eyebrow-rule--end"></span>
                </div>

                <h2 class="pg-newsletter-title fw-bold mb-2 mb-md-3">
                    Stay connected with <br class="d-block d-lg-none"> the divine
                </h2>

                <p class="pg-newsletter-text col-12 col-md-9 mx-auto mb-3 mb-md-4">
                    Get festival updates, special poojas, spiritual stories and exclusive offers.
                </p>

                <div class="pg-newsletter-divider d-flex align-items-center justify-content-center gap-2 mb-4 col-8 col-md-6 mx-auto">
                    @include('partials.lotus-devider')
                </div>

                {{-- Form --}}
                <form action="{{ route('newsletter.subscribe') }}" method="POST" class="pn-newsletter-form pg-newsletter-form text-start">
                    @csrf
                    <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-2 p-2 pg-newsletter-box">

                        <div class="input-group input-group-lg flex-grow-1">
                            <span class="input-group-text bg-transparent border-0 pg-gold-icon">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <input
                                type="email"
                                name="email"
                                class="form-control bg-transparent border-0 shadow-none ps-0"
                                placeholder="Enter your email"
                                aria-label="Email address"
                                maxlength="191"
                                value="{{ old('email') }}"
                                required
                            >
                        </div>

                        <button class="btn pg-subscribe-btn fw-semibold btn-lg rounded-pill px-4 flex-shrink-0" type="submit">
                            Subscribe <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>

                    @if (session('newsletter_success'))
                        <div class="alert alert-success mt-3 py-2 text-start small" role="status">
                            {{ session('newsletter_success') }}
                        </div>
                    @endif

                    @if ($errors->has('email'))
                        <div class="alert alert-danger mt-3 py-2 text-start small" role="alert">
                            {{ $errors->first('email') }}
                        </div>
                    @endif
                </form>

            </div>
        </div>
    </div>
</section>

{{-- Main footer --}}
<div class="pg-footer-main position-relative">

    {{-- Lotus emblem sitting on the gold seam --}}
    <div class="pg-footer-emblem position-absolute top-0 start-50 translate-middle z-2 d-flex align-items-center justify-content-center rounded-circle" aria-hidden="true">
        <svg width="34" height="26" viewBox="0 0 60 40" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g stroke="#C99A2E" stroke-width="1.5" stroke-linejoin="round">
                <path d="M30 32 C17 24 16 12 30 3 C44 12 43 24 30 32Z" fill="#E8C66D"/>
                <path d="M28 32 C15 32 7 24 10 15 C19 16 25 23 28 32Z" fill="#F4DEA1"/>
                <path d="M32 32 C45 32 53 24 50 15 C41 16 35 23 32 32Z" fill="#F4DEA1"/>
                <path d="M30 32 C20 28 14 29 8 34 C18 38 25 36 30 32Z"/>
                <path d="M30 32 C40 28 46 29 52 34 C42 38 35 36 30 32Z"/>
                <path d="M30 3 V32"/>
            </g>
        </svg>
    </div>

    <div class="position-absolute top-0 start-0 w-100 h-100 overflow-hidden pe-none" aria-hidden="true">
        <svg class="pg-footer-watermark position-absolute" width="560" height="560"><use href="#pn-mandala"/></svg>
    </div>

    <div class="container position-relative pg-footer-body">
        <div class="row gx-4 gy-0 gy-md-4 g-lg-5">

            {{-- Brand --}}
            <div class="col-12 col-lg-4 text-center text-lg-start pg-footer-brand">
                <a href="{{ url('/') }}" class="d-inline-block mb-3">
                    <img src="{{ asset('images/logo-white.webp') }}" alt="PoojaGo" class="img-fluid pg-footer-logo" loading="lazy">
                </a>

                <p class="pg-footer-muted mb-4 mx-auto mx-lg-0 pg-footer-about">
                    A trusted spiritual platform connecting devotees
                    with authentic priests and sacred services.
                </p>

                <ul class="list-unstyled d-flex flex-wrap justify-content-center justify-content-lg-start pg-footer-trust">
                    <li class="rounded-pill"><i class="bi bi-patch-check-fill"></i> Verified priests</li>
                    <li class="rounded-pill"><i class="bi bi-flower2"></i> Vedic rituals</li>
                    <li class="rounded-pill"><i class="bi bi-shield-lock-fill"></i> Secure payments</li>
                </ul>

                <div class="d-flex align-items-center justify-content-center justify-content-lg-start pg-footer-socials">
                    @foreach ($pgFooterSocial as [$label, $icon, $href])
                        <a href="{{ $href }}"
                           class="pg-footer-social text-decoration-none rounded-circle d-inline-flex align-items-center justify-content-center"
                           target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}" title="{{ $label }}">
                            <i class="bi {{ $icon }}"></i>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Link columns --}}
            @foreach ($pgFooterColumns as $heading => $links)
                @php $pgColId = 'pgFooterCol' . $loop->index; @endphp
                <nav class="col-12 col-md-4 col-lg-auto {{ $loop->first ? 'ms-lg-auto' : 'ms-lg-5' }} text-start text-md-center text-lg-start pg-footer-col"
                     aria-label="Footer {{ strtolower($heading) }}">
                    {{-- Phones: tap the heading to open the list. Tablet and up: always open. --}}
                    <h3 class="pg-footer-heading position-relative fw-bold text-uppercase">
                        <button class="pg-footer-toggle collapsed d-flex align-items-center justify-content-between justify-content-md-center justify-content-lg-start w-100" type="button"
                                data-bs-toggle="collapse" data-bs-target="#{{ $pgColId }}"
                                aria-expanded="false" aria-controls="{{ $pgColId }}">
                            {{ $heading }}
                            <i class="bi bi-chevron-down d-md-none" aria-hidden="true"></i>
                        </button>
                    </h3>
                    <div class="collapse d-md-block" id="{{ $pgColId }}">
                    <ul class="list-unstyled mb-0 pg-footer-links">
                        @foreach ($links as [$label, $href])
                            <li><a href="{{ $href }}" class="d-inline-block text-decoration-none">{{ $label }}</a></li>
                        @endforeach
                    </ul>

                    @if ($loop->last && $pgFooterContact)
                        <ul class="list-unstyled mt-0 mt-md-3 mb-0 pg-footer-contact">
                            @isset($pgFooterContact['phone'])
                                <li class="d-flex gap-2 align-items-baseline justify-content-md-center justify-content-lg-start"><i class="bi bi-telephone"></i><a class="text-decoration-none" href="tel:{{ preg_replace('/[^0-9+]/', '', $pgFooterContact['phone']) }}">{{ $pgFooterContact['phone'] }}</a></li>
                            @endisset
                            @isset($pgFooterContact['email'])
                                <li class="d-flex gap-2 align-items-baseline justify-content-md-center justify-content-lg-start"><i class="bi bi-envelope"></i><a class="text-decoration-none" href="mailto:{{ $pgFooterContact['email'] }}">{{ $pgFooterContact['email'] }}</a></li>
                            @endisset
                            @isset($pgFooterContact['hours'])
                                <li class="d-flex gap-2 align-items-baseline justify-content-md-center justify-content-lg-start"><i class="bi bi-clock"></i><span>{{ $pgFooterContact['hours'] }}</span></li>
                            @endisset
                        </ul>
                    @endif
                    </div>
                </nav>
            @endforeach

        </div>
    </div>

    {{-- Bottom bar --}}
    <div class="pg-footer-bottom position-relative">
        <div class="container d-flex flex-column flex-lg-row align-items-center justify-content-between gap-2 gap-lg-3 py-3 text-center text-lg-start">
            <p class="mb-0 small pg-footer-muted">
                &copy; {{ date('Y') }} PoojaGo. All rights reserved.
            </p>

            <nav class="d-flex flex-wrap justify-content-center gap-2 gap-md-3 small pg-footer-legal" aria-label="Legal">
                @foreach ($pgFooterLegal as [$label, $href])
                    <a href="{{ $href }}" class="text-decoration-none">{{ $label }}</a>
                @endforeach
            </nav>

            <a href="#" class="pg-footer-top text-decoration-none small d-inline-flex align-items-center gap-1"
               onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); return false;">
                Back to top <i class="bi bi-arrow-up-short fs-5"></i>
            </a>
        </div>
    </div>
</div>

</footer>
