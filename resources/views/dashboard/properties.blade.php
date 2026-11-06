<x-layout
    title="Listing agent"
    dashboard
>
    <div class="section-heading">
        <div>
            <p class="eyebrow">PORTOFOLIO PROPERTI</p>
            <h1>{{ auth()->user()->role === 'admin' ? 'Listing agent.' : (request('scope') === 'draft' ? 'Draft listing saya.' : (request('scope') === 'mine' ? 'Listing saya.' : 'Semua listing GadingPro.')) }}
            </h1>
        </div>
        @if (auth()->user()->role === 'agent')
            <x-button :href="route('agent.properties.create')">+ Tambah listing</x-button>
        @endif
    </div>
    @if (auth()->user()->role === 'agent')
        <div class="listing-scope-tabs"><a
                href="{{ route('agent.properties.index', request()->except(['scope', 'page'])) }}"
                class="{{ !in_array(request('scope'), ['mine', 'draft'], true) ? 'active' : '' }}"
            >Semua listing</a><a
                href="{{ route('agent.properties.index', array_merge(request()->except('page'), ['scope' => 'mine'])) }}"
                class="{{ request('scope') === 'mine' ? 'active' : '' }}"
            >My Listing</a>
            <a
                href="{{ route('agent.properties.index', ['scope' => 'draft']) }}"
                class="{{ request('scope') === 'draft' ? 'active' : '' }}"
            >Draft</a>
        </div>
        @if (request('scope') === 'draft')
            <x-device-listing-drafts show-empty />
            <h2>Draft tersimpan di server</h2>
            <p class="muted">Listing berstatus Draft milik Anda. Klik Edit untuk melanjutkan dan
                mengubah statusnya.</p>
        @endif
    @endif
    <section
        class="managed-search-layout"
        x-data="{ filters: false }"
    ><button
            class="button button-outline mobile-filter"
            @click="filters=true"
        >Filter listing ☷</button>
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
            >Tutup filter ✕</button><x-filter
                :action="url('/' . auth()->user()->role . '/properties')"
                managed
            /></aside>
        <div class="managed-results">
            <p class="muted">{{ $properties->total() }} listing ditemukan</p>
            <section class="panel"><x-listing-table :properties="$properties" />
            </section>
            <p class="muted">Halaman {{ $properties->currentPage() }} dari {{ $properties->lastPage() }}</p>
            <x-pagination :items="$properties" />
        </div>
    </section>
</x-layout>
