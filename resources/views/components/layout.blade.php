@props(['title' => 'Properti pilihan, langkah yang tepat', 'dashboard' => false])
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
        content="Temukan rumah, apartemen, dan properti pilihan di Surabaya bersama GadingPro Surabaya."
    >
    <meta
        name="theme-color"
        content="#142b40"
    >
    <title>{{ $title }} · GadingPro Surabaya</title>
    <link
        rel="manifest"
        href="{{ asset('manifest.webmanifest') . '?v=1792037753115' }}"
    >
    <link
        rel="apple-touch-icon"
        href="{{ asset('images/icon.png') . '?v=1792037753115' }}"
    >
    <link
        rel="icon"
        href="{{ asset('images/icon.png') . '?v=1792037753115' }}"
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


