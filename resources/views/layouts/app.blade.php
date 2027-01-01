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

    @stack('head')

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