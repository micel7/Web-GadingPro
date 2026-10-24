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
        @if (auth()->user()->role === 'admin')
            <section class="panel">
                <h2>Aktivitas view customer</h2>
                <p class="muted">{{ $viewTotal }} view detail listing · Setiap pembukaan detail
                    oleh
                    customer dihitung satu view.</p>
                <div class="table-scroll responsive-activity-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Pengguna / Role</th>
                                <th>Email / telepon</th>
                                <th>Listing</th>
                                <th>Waktu dilihat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($customerViews as $view)
                                <tr>
                                    <td data-label="Pengguna / Role">
                                        {{ $view->customer->name }}<small>{{ $view->customer->role_label }}</small>
                                    </td>
                                    <td data-label="Email / telepon">
                                        {{ $view->customer->email }}<small>{{ $view->customer->phone ?: '—' }}</small>
                                    </td>
                                    <td data-label="Listing"><a
                                            href="{{ route('properties.show', $view->property) }}"
                                        >{{ $view->property->title }}</a><small>{{ $view->property->listing_code }}</small>
                                    </td>
                                    <td data-label="Waktu dilihat">
                                        {{ $view->viewed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                        WIB</td>
                            </tr>@empty<tr>
                                    <td colspan="4">Belum ada customer yang membuka detail
                                        listing.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div><x-pagination :items="$customerViews" />
            </section>
        @endif
    </div>
</x-layout>
