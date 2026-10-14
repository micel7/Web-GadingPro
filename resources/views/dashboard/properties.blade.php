<x-layout
    title="Listing agent"
    dashboard
>
    <div class="section-heading">
        <div>
            <p class="eyebrow">PORTOFOLIO PROPERTI</p>
            <h1>{{ auth()->user()->role === 'admin' ? 'Persetujuan listing.' : (request('scope') === 'mine' ? 'Listing saya.' : 'Semua listing GadingPro.') }}
            </h1>
        </div>
        @if (auth()->user()->role === 'agent')
            <x-button :href="route('agent.properties.create')">+ Tambah listing</x-button>
        @endif
    </div>
    @if (auth()->user()->role === 'agent')
        <div class="listing-scope-tabs"><a
                href="{{ route('agent.properties.index', request()->except(['scope', 'page'])) }}"
                class="{{ request('scope') !== 'mine' ? 'active' : '' }}"
            >Semua listing</a><a
                href="{{ route('agent.properties.index', array_merge(request()->except('page'), ['scope' => 'mine'])) }}"
                class="{{ request('scope') === 'mine' ? 'active' : '' }}"
            >My Listing</a></div>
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
            <section
                class="panel {{ auth()->user()->role === 'agent' ? 'desktop-listing-table' : '' }}"
            ><x-listing-table :properties="$properties" />
            </section>
            @if (auth()->user()->role === 'agent')
                <div class="mobile-managed-cards">
                    @forelse($properties as $property)
                        <div><x-property-card :property="$property" />
                            @can('update', $property)
                                <div class="mobile-card-actions">
                                    <span>{{ $property->approval_status === 'pending' ? 'Menunggu persetujuan' : ($property->approval_status === 'rejected' ? 'Ditolak' : 'Disetujui') }}</span><a
                                        href="{{ route('agent.properties.edit', $property) }}"
                                    >Edit listing →</a>
                                </div>
                            @endcan
                        </div>
                    @empty<x-empty-state />
                    @endforelse
                </div>
            @endif
            <x-pagination :items="$properties" />
        </div>
    </section>
</x-layout>
