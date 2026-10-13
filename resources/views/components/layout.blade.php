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
        href="{{ asset('manifest.webmanifest') }}"
    >
    <link
        rel="apple-touch-icon"
        href="{{ asset('images/icon.jpeg') }}"
    >
    <link
        rel="icon"
        href="{{ asset('images/icon.jpeg') }}"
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
</body>

</html>
