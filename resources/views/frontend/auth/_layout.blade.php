{{--
    Shared shell for the sign-in pages (login, register, forgot/reset password, OTP, verify email).
    Child views fill: auth_icon, auth_eyebrow, auth_heading, auth_subtitle, auth_form, auth_footer.
    Optional: auth_robots (defaults to "index, follow"), auth_aside_heading, auth_aside_text,
    auth_compact (heading only and tighter spacing, so a long form starts high on the page).
    Styles: resources/css/auth.css. Behaviour (password eye, strength meter, busy button): resources/js/auth.js.
--}}
@extends('layouts.app')

@push('head')
    <meta name="robots" content="@yield('auth_robots', 'index, follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="@yield('title', 'Pooja Go')">
    <meta property="og:description" content="@yield('meta_description', 'Pooja Go - Bringing devotion closer to your home.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/home/hero.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
@endpush

@section('content')
@php $authCompact = View::hasSection('auth_compact'); @endphp
<section @class(['pg-auth position-relative overflow-hidden', 'pt-2 pb-4' => $authCompact, 'py-4 py-md-5' => ! $authCompact])>
    <div @class(['container position-relative', 'py-lg-3' => ! $authCompact])>
        <div class="row justify-content-center">
            <div class="col-12 col-lg-11 col-xl-10">
                <div class="pg-auth-card card border-0 rounded-4 overflow-hidden">
                    <div class="row g-0">

                        {{-- Brand panel (large screens) --}}
                        <aside @class(['pg-auth-aside col-lg-5 d-none d-lg-flex flex-column justify-content-between position-relative', 'p-4' => $authCompact, 'p-5' => ! $authCompact]) aria-label="Why Pooja Go">
                            <div class="position-relative">
                                <span class="pg-auth-aside-eyebrow d-inline-flex align-items-center gap-2 text-uppercase fw-semibold small">
                                    <i class="bi bi-flower1"></i> Pooja Go
                                </span>
                                <h2 class="font-serif text-white fw-bold mt-3 mb-3 pg-auth-aside-title">
                                    @yield('auth_aside_heading', 'Devotion, brought closer to your home.')
                                </h2>
                                <p class="pg-auth-aside-text mb-0">
                                    @yield('auth_aside_text', 'One account for your poojas, priest bookings, store orders and donations.')
                                </p>
                            </div>

                            <ul @class(['list-unstyled position-relative d-grid', 'gap-2 my-4' => $authCompact, 'gap-3 my-5' => ! $authCompact])>
                                <li class="d-flex align-items-center gap-3">
                                    <span class="pg-auth-aside-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-patch-check"></i></span>
                                    <span>Verified Vedic priests</span>
                                </li>
                                <li class="d-flex align-items-center gap-3">
                                    <span class="pg-auth-aside-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-calendar2-heart"></i></span>
                                    <span>Book poojas at home or temple</span>
                                </li>
                                <li class="d-flex align-items-center gap-3">
                                    <span class="pg-auth-aside-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-shield-lock"></i></span>
                                    <span>Secure payments and private data</span>
                                </li>
                                <li class="d-flex align-items-center gap-3">
                                    <span class="pg-auth-aside-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-box-seam"></i></span>
                                    <span>Track bookings and orders in one place</span>
                                </li>
                            </ul>

                            <figure class="pg-auth-quote position-relative mb-0 ps-3">
                                <blockquote class="mb-1 font-serif fst-italic">“Sarve bhavantu sukhinah.”</blockquote>
                                <figcaption class="small">May all beings be happy.</figcaption>
                            </figure>
                        </aside>

                        {{-- Form panel --}}
                        <div @class(['col-lg-7 bg-white', 'd-flex align-items-center' => $authCompact])>
                            <div @class(['mx-auto pg-auth-body', 'pg-auth-body--compact w-100 p-3 px-sm-4' => $authCompact, 'px-3 py-4 p-sm-5' => ! $authCompact])>
                                @if ($authCompact)
                                <h1 class="font-serif fw-bold pg-auth-title text-center mb-3">@yield('auth_heading')</h1>
                                @else
                                <div class="text-center mb-4">
                                    <span class="pg-auth-medal rounded-circle d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true">
                                        <i class="bi @yield('auth_icon', 'bi-person')"></i>
                                    </span>
                                    <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                        <span class="pg-auth-rule"></span>
                                        <span class="pg-auth-eyebrow text-uppercase fw-semibold small">@yield('auth_eyebrow')</span>
                                        <span class="pg-auth-rule pg-auth-rule--end"></span>
                                    </div>
                                    <h1 class="font-serif fw-bold pg-auth-title mb-2">@yield('auth_heading')</h1>
                                    <p class="text-secondary mb-0">@yield('auth_subtitle')</p>
                                </div>
                                @endif

                                @yield('auth_form')

                                @hasSection('auth_footer')
                                    <div @class(['text-center border-top small text-secondary', 'mt-3 pt-2' => $authCompact, 'mt-4 pt-3' => ! $authCompact])>
                                        @yield('auth_footer')
                                    </div>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

                <ul class="list-inline text-center small pg-auth-trust mt-4 mb-0">
                    <li class="list-inline-item mx-2"><i class="bi bi-lock-fill me-1"></i>Secure &amp; encrypted</li>
                    <li class="list-inline-item mx-2"><i class="bi bi-patch-check-fill me-1"></i>Trusted by devotees</li>
                    <li class="list-inline-item mx-2"><i class="bi bi-headset me-1"></i>Help when you need it</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
