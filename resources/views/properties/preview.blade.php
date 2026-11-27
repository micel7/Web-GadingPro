<x-layout :title="$property->title . ' di ' . $property->area . ', ' . $property->city"
    :description="\Illuminate\Support\Str::limit($property->transaction_label . ' ' . $property->property_type . ' di ' . $property->area . ', ' . $property->city . '. ' . $property->price_label . '. LT ' . (float) $property->land_area . ' m², LB ' . (float) $property->building_area . ' m². Daftar atau masuk untuk melihat detail lengkap.', 160)"
    :image="$property->cover_url"
    :canonical="route('properties.show', $property)">
    <div class="container detail-page">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a> /
            <a href="{{ route('properties.index') }}">Properti</a> / {{ $property->area }}
        </nav>
        <div class="detail-heading">
            <div>
                <p class="eyebrow">{{ $property->listing_code }} · {{ $property->property_type }}</p>
                <h1>{{ $property->title }}</h1>
                <p>⌖ {{ $property->area }}, {{ $property->city }}</p>
            </div>
            <div>
                <x-badge tone="orange">{{ $property->transaction_label }}</x-badge>
                <x-badge>{{ $property->status_label }}</x-badge>
            </div>
        </div>
        <img src="{{ $property->cover_url }}" alt="{{ $property->title }}"
            width="1200" height="800"
            style="width: 100%; max-height: 480px; object-fit: cover; border-radius: 12px;">
        <section class="detail-block">
            <p class="property-price detail-price">{{ $property->price_label }}</p>
            @if ($property->uses_per_square_metre_price)
                <p>Estimasi harga total {{ $property->estimated_total_price_label }}</p>
            @endif
            <div class="property-specs">
                <span>LT {{ (float) $property->land_area }} m²</span>
                <span>LB {{ (float) $property->building_area }} m²</span>
                <span>{{ $property->bedrooms }} KT</span>
                <span>{{ $property->bathrooms }} KM</span>
            </div>
        </section>
        <section class="panel">
            <h2>Lihat detail lengkap properti</h2>
            <p>Daftar atau masuk untuk melihat galeri, deskripsi lengkap, dan kontak agen. Setelah masuk, Anda akan kembali ke properti ini.</p>
            <div class="section-heading" style="margin-top: 16px; flex-wrap: wrap; gap: 12px;">
                <x-button :href="route('properties.continue', ['property' => $property->slug, 'mode' => 'register'])">Daftar akun</x-button>
                <x-button variant="outline" :href="route('properties.continue', ['property' => $property->slug, 'mode' => 'login'])">Sudah punya akun? Masuk</x-button>
            </div>
        </section>
    </div>
</x-layout>
