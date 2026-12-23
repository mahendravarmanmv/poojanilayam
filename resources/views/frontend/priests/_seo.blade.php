{{-- Head tags shared by the priest profile and the personal page. --}}
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $priest['name'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @if ($photo)
        <link rel="preload" as="image" href="{{ $photo }}" fetchpriority="high">
    @endif
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
