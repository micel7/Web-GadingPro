<x-layout
    title="Dashboard"
    dashboard
>
    @if (auth()->user()->role === 'agent')
        <x-agent-mobile-dashboard
            :stats="$stats"
            :properties="$properties"
        />
    @endif
    <div class="{{ auth()->user()->role === 'agent' ? 'desktop-agent-dashboard' : '' }}">
        <div class="section-heading"><img
                class="dashboard-profile-photo"
                src="{{ auth()->user()->photo_url }}"
                alt="Foto profil {{ auth()->user()->name }}"
            >
            <div>
                <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
                <h1>Halo, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
                <p class="muted">Kelola listing dan peluang properti Anda hari ini.</p>
            </div>
            @if (auth()->user()->role === 'agent')
                <x-button :href="route('agent.properties.create')">+ Tambah listing</x-button>
            @endif
        </div>
        @if (auth()->user()->role === 'admin')
            <x-workspace-shortcuts />
        @endif
        @if (auth()->user()->role === 'agent')
            <section
                class="panel shared-search-filter"
                aria-label="Cari dan filter listing"
            >
                <x-filter
                    :action="route('agent.properties.index')"
                    managed
                />
            </section>
        @endif
        <div class="dashboard-stats">
            @foreach ($stats as $label => $value)
                <x-statistics-card
                    :label="$label"
                    :value="$value"
                />
            @endforeach
        </div>
        <section class="panel">
            <div class="section-heading">
                <h2>{{ auth()->user()->role === 'admin' ? 'Listing terbaru semua agent' : 'Listing terbaru saya' }}
                </h2><a
                    class="orange"
                    href="{{ url('/' . auth()->user()->role . '/properties') }}"
                >Lihat semua ↗</a>
            </div><x-listing-table :properties="$properties" />
        </section>
    </div>
</x-layout>
