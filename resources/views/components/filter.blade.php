<form
    method="GET"
    action="{{ request()->routeIs('properties.sell', 'properties.rent') ? url()->current() : route('properties.index') }}"
    class="filter-form"
>
    <div class="section-heading">
        <h3>Filter properti</h3><a
            href="{{ route('properties.index') }}"
            class="orange"
        >Reset</a>
    </div><x-input
        name="keyword"
        label="Kata kunci"
        :value="request('keyword')"
        placeholder="Nama / kode listing"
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
    /><x-input
        name="location"
        label="Lokasi"
        :value="request('location')"
        placeholder="Area atau kota"
    />
    <div class="two-columns"><x-input
            name="min_price"
            label="Harga min. (Rp)"
            type="number"
            min="0"
            :value="request('min_price')"
        /><x-input
            name="max_price"
            label="Harga maks. (Rp)"
            type="number"
            min="0"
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
        /></div><x-select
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
        :options="['active' => 'Aktif', 'sold' => 'Terjual', 'rented' => 'Tersewa']"
        :value="request('status', 'active')"
    /><input
        type="hidden"
        name="sort"
        value="{{ request('sort', 'latest') }}"
    ><x-button class="w-full">Terapkan filter ↗</x-button>
</form>
