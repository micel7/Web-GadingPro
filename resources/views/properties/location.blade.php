<x-layout :title="$heading" :description="'Pilihan ' . strtolower($heading) . ' dengan foto, harga, luas tanah, dan spesifikasi. Hubungi agen GadingPro Surabaya untuk konfirmasi dan survei.'" :indexable="$properties->total() > 0">
    <section class="page-intro">
        <div class="container">
            <nav aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('properties.index') }}">Properti</a> / {{ $place }}</nav>
            <h1>{{ $heading }}</h1>
            <p>Lihat harga, foto, dan spesifikasi rumah di {{ $place }}. Hubungi agen pada setiap listing untuk memastikan ketersediaan dan menjadwalkan survei.</p>
        </div>
    </section>
    <section class="container section">
        <p>{{ $properties->total() }} rumah tersedia</p>
        <div class="property-grid">
            @forelse ($properties as $property)
                <x-property-card :property="$property" />
            @empty
                <p>Belum ada rumah aktif untuk kawasan ini. <a href="{{ route('properties.index') }}">Lihat properti lainnya</a>.</p>
            @endforelse
        </div>
        <x-pagination :items="$properties" />
        <x-location-links />
    </section>
</x-layout>
