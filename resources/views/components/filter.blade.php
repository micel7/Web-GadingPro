@props(['action' => null, 'managed' => false])
@php
    $filterUrl = $action ?? url()->current();
    $resetUrl =
        $managed && in_array(request('scope'), ['mine', 'draft'], true)
            ? $filterUrl . '?scope=' . request('scope')
            : $filterUrl;
@endphp
<form
    method="GET"
    action="{{ $filterUrl }}"
    class="filter-form"
>
    <div class="section-heading">
        <h3>Filter properti</h3><a
            href="{{ $resetUrl }}"
            class="orange"
        >Reset</a>
    </div><x-input
        name="keyword"
        label="Kata kunci"
        :value="request('keyword')"
        placeholder="Nama / kode listing"
    />
    @if ($managed)
        <input
            type="hidden"
            name="scope"
            value="{{ request('scope', 'all') }}"
        >
    @endif
    <x-select
        name="recommendation_category"
        label="Special Recommendation"
        :options="array_combine(
            \App\Models\Property::RECOMMENDATIONS,
            \App\Models\Property::RECOMMENDATIONS,
        )"
        :value="request('recommendation_category')"
        placeholder="Semua rekomendasi"
    />
    <x-select
        name="market_category"
        label="Kategori properti"
        :options="array_combine(
            \App\Models\Property::CATEGORYPROPERTY,
            \App\Models\Property::CATEGORYPROPERTY,
        )"
        :value="request('market_category')"
        placeholder="Semua kategori"
    />
    @unless (request()->routeIs('properties.sell', 'properties.rent'))
        <x-select
            name="transaction_type"
            label="Transaksi"
            :options="['sell' => 'Dijual', 'rent' => 'Disewa']"
            :value="request('transaction_type')"
            placeholder="Semua transaksi"
        />
    @endunless
    <x-select
        name="property_type"
        label="Tipe properti"
        :options="array_combine(\App\Models\Property::TYPES, \App\Models\Property::TYPES)"
        :value="request('property_type')"
        placeholder="Semua tipe"
    />
    <x-select
        name="location"
        label="Lokasi (kecamatan)"
        :options="$locationOptions"
        :value="request('location')"
        placeholder="Semua kecamatan"
    />
    <div class="two-columns"><x-price-filter
            name="min_price"
            label="Harga min. (Rp)"
            :value="request('min_price')"
        /><x-price-filter
            name="max_price"
            label="Harga maks. (Rp)"
            :value="request('max_price')"
        /><x-input
            name="bedrooms"
            label="Kamar tidur min."
            type="number"
            min="0"
            :value="request('bedrooms')"
        /><x-input
            name="bathrooms"
            label="Kamar mandi min."
            type="number"
            min="0"
            :value="request('bathrooms')"
        /></div>
    <div class="filter-range-group">
        <p class="filter-subtitle">LUAS TANAH (m²)</p>
        <div class="two-columns"><x-input
                name="min_land_area"
                label="Minimal"
                type="number"
                min="0"
                :value="request('min_land_area')"
            /><x-input
                name="max_land_area"
                label="Maksimal"
                type="number"
                min="0"
                :value="request('max_land_area')"
            /></div>
    </div>
    <div class="filter-range-group">
        <p class="filter-subtitle">LUAS BANGUNAN (m²)</p>
        <div class="two-columns"><x-input
                name="min_building_area"
                label="Minimal"
                type="number"
                min="0"
                :value="request('min_building_area')"
            /><x-input
                name="max_building_area"
                label="Maksimal"
                type="number"
                min="0"
                :value="request('max_building_area')"
            /></div>
    </div>
    <x-select
        name="certificate"
        label="Sertifikat"
        :options="array_combine(
            \App\Models\Property::CERTIFICATES,
            \App\Models\Property::CERTIFICATES,
        )"
        :value="request('certificate')"
        placeholder="Semua sertifikat"
    /><x-select
        name="furnishing"
        label="Kondisi interior"
        :options="array_combine(
            \App\Models\Property::FURNISHINGS,
            \App\Models\Property::FURNISHINGS,
        )"
        :value="request('furnishing')"
        placeholder="Semua kondisi"
    /><x-select
        name="status"
        label="Status listing"
        :options="$managed
            ? \App\Models\Property::STATUSES
            : [
                'active' => 'Aktif',
                'sold' => 'Terjual',
                'rented' => 'Tersewa',
                'completed' => 'Terjual & tersewa',
            ]"
        :value="request('status', $managed ? '' : 'active')"
        placeholder="Semua status"
    />
    @if ($managed)
        <x-select
            name="sort"
            label="Urutkan listing"
            :options="[
                'latest' => 'Terbaru',
                'price_asc' => 'Harga terendah',
                'price_desc' => 'Harga tertinggi',
            ]"
            :value="request('sort', 'latest')"
        />
    @else
        <input
            type="hidden"
            name="sort"
            value="{{ request('sort', 'latest') }}"
        >
    @endif
    <x-button class="w-full">Terapkan filter ↗</x-button>
</form>
