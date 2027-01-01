<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="theme-color"
        content="#76180f"
    >

    <meta
        name="description"
        content="@yield('meta_description', 'Pooja Go - Bringing devotion closer to your home.')"
    >
	
	<link rel="icon" type="image/png" href="{{ asset('images/favicon-192.png') }}" sizes="192x192">

    <title>
        @yield('title', 'Pooja Go')
    </title>

    {{-- Left out where a private link is shown: Google Analytics reports the address of every link clicked. --}}
    @if (! $__env->hasSection('private_link') && ($analyticsId = \App\Support\WebsiteAnalytics::measurementId()))
    <meta name="pg-analytics" content="{{ $analyticsId }}" data-path="{{ \App\Support\WebsiteAnalytics::pagePath(request()) }}">
    @endif

    @php
        $headTags = $__env->yieldPushContent('head');
        $pageSeo = \App\Support\PageSeo::defaults(request(), $headTags, $__env->hasSection('private_link'));
        $pageTitle = html_entity_decode(trim($__env->yieldContent('title', 'Pooja Go')), ENT_QUOTES);
        $pageDescription = html_entity_decode(trim($__env->yieldContent('meta_description', 'Pooja Go - Bringing devotion closer to your home.')), ENT_QUOTES);
    @endphp
    {!! $headTags !!}
    @if ($pageSeo['robots'])
    <meta name="robots" content="{{ $pageSeo['robots'] }}">
    @endif
    @if ($pageSeo['canonical'])
    <link rel="canonical" href="{{ $pageSeo['canonical'] }}">
    @endif
    @if ($pageSeo['social'])
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageSeo['canonical'] ?? url()->current() }}">
    <meta property="og:image" content="{{ asset('images/favicon-512.png') }}">
    <meta name="twitter:card" content="summary">
    @endif

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

</head>

<body>

    {{-- A priest's personal page (section "standalone") brings its own header and footer. --}}
    @sectionMissing('standalone')
        @include('partials.header')
    @endif

    <main>
        @yield('content')
    </main>

    @sectionMissing('standalone')
        @include('partials.footer')
    @endif

    @stack('scripts')

</body>

</html>