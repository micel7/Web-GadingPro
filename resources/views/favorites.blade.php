<x-layout title="Properti favorit">
    <section class="container section">
        <p class="eyebrow">PILIHAN YANG ANDA SIMPAN</p>
        <h1>Properti favorit.</h1>
        <div class="property-grid mt-8">
            @forelse($properties as $property)
            <x-property-card :property="$property" />@empty<x-empty-state
                    title="Daftar impian Anda dimulai di sini"
                    description="Klik tombol hati pada properti yang menarik perhatian Anda."
                ><x-button :href="route('properties.index')">Jelajahi properti ↗</x-button></x-empty-state>
            @endforelse
        </div><x-pagination :items="$properties" />
    </section>
</x-layout>
