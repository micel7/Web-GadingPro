@props(['title' => 'GadingPro Surabaya', 'dashboard' => false,
    'description' => 'GadingPro Surabaya, kami siap membantu Anda mencari properti impian. Temukan rumah, apartemen, dan properti pilihan di Surabaya.',
    'image' => null, 'canonical' => null, 'indexable' => true])
@php
    $canIndex = $indexable && !$dashboard && request()->routeIs('home', 'properties.index', 'properties.sell', 'properties.rent', 'properties.show', 'properties.location', 'agents.index', 'agents.show', 'about', 'contact');
    $query = request()->except('page');
    if (request()->routeIs('properties.sell', 'properties.rent')) {
        unset($query['transaction_type']);
    }
    if ($query) {
        $canIndex = false;
    }
    $pageTitle = $title === 'GadingPro Surabaya' ? $title : $title . ' · GadingPro Surabaya';
    $canonicalUrl = $canonical ?? url()->current();
    if (request()->integer('page') > 1) {
        $canonicalUrl .= '?page=' . request()->integer('page');
    }
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <meta
        name="description"
        content="{{ $description }}"
    >
    <meta
        name="theme-color"
        content="#142b40"
    >
    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="robots" content="{{ $canIndex ? 'index,follow,max-image-preview:large' : 'noindex,follow' }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="GadingPro Surabaya">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <link
        rel="manifest"
        href="{{ asset('manifest.webmanifest') . '?v=20261019-final' }}"
    >
    <link
        rel="apple-touch-icon"
        href="{{ asset('images/pwa-icon-192-20261019.png') }}"
    >
    <link
        rel="icon"
        href="{{ asset('images/pwa-icon-192-20261019.png') }}"
    >@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    x-data="{ menu: false }"
    class="{{ $dashboard ? 'dashboard-body' : '' }}"
><a
        href="#main"
        class="skip-link"
    >Langsung ke konten</a><x-navbar />
    @if ($dashboard)
        <div class="dashboard-shell"><x-dashboard-sidebar />
            <main
                id="main"
                class="dashboard-main"
            ><x-flash />{{ $slot }}</main>
    </div>@else<main id="main"><x-flash />{{ $slot }}</main><x-footer />
    @endif
    <x-mobile-navigation />
    <x-pwa-install-banner />
    @php
        $watermarkFile = public_path(config('property_images.watermark_path'));
        $watermarkVersion = is_file($watermarkFile) ? filemtime($watermarkFile) : 0;
        $previewWatermark = [
        'url' => asset(config('property_images.watermark_path')) . '?v=' . $watermarkVersion,
        'widthRatio' => config('property_images.watermark_width_ratio'),
        'opacity' => config('property_images.watermark_opacity'),
        'maxDimension' => config('property_images.max_dimension'),
        ];
    @endphp
    <script id="photo-watermark-config" type="application/json">@json($previewWatermark)</script>
</body>

</html>


