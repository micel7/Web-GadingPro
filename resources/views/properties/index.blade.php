<x-layout :title="request()->routeIs('properties.sell')
    ? 'Properti Dijual di Surabaya dan Sekitarnya'
    : (request()->routeIs('properties.rent')
        ? 'Properti Disewa di Surabaya dan Sekitarnya'
        : 'Cari properti')">
    <div
        class="{{ request()->routeIs('properties.sell', 'properties.rent') ? 'transaction-catalog' : '' }}">
        <section class="page-intro">
            <div class="container">
                <p class="eyebrow">RUANG UNTUK SETIAP KEBUTUHAN</p>
                <h1>{{ request()->routeIs('properties.sell') ? 'Listing Jual.' : (request()->routeIs('properties.rent') ? 'Listing Sewa.' : 'Temukan properti Anda.') }}
                </h1>
                <p>Pilihan hunian dan investasi di Surabaya & sekitarnya.</p>
            </div>
        </section>
        <section
            class="container search-layout section"
            x-data="{ filters: false }"
        >
            <div
                class="filter-backdrop"
                x-show="filters"
                x-cloak
                @click="filters=false"
            ></div>
            <aside
                class="filter-sidebar"
                :class="{ 'filter-open': filters }"
            ><button
                    class="filter-close"
                    @click="filters=false"
                >Tutup filter ✕</button><x-filter /></aside>
            <div class="search-results">
                @if (request()->routeIs('properties.sell', 'properties.rent'))
                    <form
                        class="catalog-search"
                        method="GET"
                    ><label
                            class="sr-only"
                            for="catalog-keyword"
                        >Cari properti</label><input
                            id="catalog-keyword"
                            name="keyword"
                            placeholder="Cari properti..."
                            value="{{ request('keyword') }}"
                        >
                        @foreach (request()->except(['keyword', 'page', 'transaction_type']) as $key => $value)
                            @if (is_scalar($value))
                                <input
                                    type="hidden"
                                    name="{{ $key }}"
                                    value="{{ $value }}"
                                >
                            @endif
                        @endforeach
                        <button aria-label="Cari properti">
                            ⌕</button>
                    </form>
                @endif
                <div class="results-toolbar">
                    <div><strong>{{ $properties->total() }} properti</strong><small>sesuai pencarian
                            Anda</small></div><button
                        class="button button-outline mobile-filter"
                        @click="filters=true"
                    >Filter ☷</button>
                    <form method="GET">
                        @foreach (request()->except(['sort', 'page']) as $key => $value)
                            @if (is_scalar($value))
                                <input
                                    type="hidden"
                                    name="{{ $key }}"
                                    value="{{ $value }}"
                                >
                            @endif
                        @endforeach
                        <label
                            class="sr-only"
                            for="sort"
                        >
                            Urutkan properti</label><select
                            name="sort"
                            id="sort"
                            onchange="this.form.submit()"
                        >
                            <option
                                value="latest"
                                @selected(request('sort') === 'latest')
                            >Terbaru</option>
                            <option
                                value="price_asc"
                                @selected(request('sort') === 'price_asc')
                            >Harga terendah</option>
                            <option
                                value="price_desc"
                                @selected(request('sort') === 'price_desc')
                            >Harga tertinggi</option>
                        </select>
                    </form>
                </div>
                <div class="property-grid search-grid">
                    @forelse($properties as $property)
                    <x-property-card :property="$property" />@empty<x-empty-state
                            title="Belum menemukan yang cocok?"
                            description="Kurangi filter atau coba kawasan lainnya."
                        ><x-button
                                :href="url()->current()"
                                variant="outline"
                            >Reset pencarian</x-button></x-empty-state>
                    @endforelse
                </div><x-pagination :items="$properties" />
                <x-location-links />
            </div>
        </section>
    </div>
</x-layout>
