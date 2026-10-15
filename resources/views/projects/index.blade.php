<x-layout title="Proyek Primary">
    <section class="page-intro">
        <div class="container">
            <p class="eyebrow">PROYEK PRIMARY GADINGPRO</p>
            <h1>Hunian baru. Peluang baru.</h1>
            <p>Proyek primary yang dipublikasikan oleh admin GadingPro.</p>
        </div>
    </section>
    <section class="container section">
        @if (auth()->check() && auth()->user()->role === 'admin')
            <div class="section-heading">
                <x-button :href="route('admin.projects.create')">+ Tambah proyek primary</x-button>
                <a href="{{ route('admin.projects.index') }}">Kelola proyek →</a>
            </div>
        @endif
        <form
            class="catalog-search"
            method="GET"
        ><input
                name="keyword"
                aria-label="Cari proyek"
                placeholder="Cari proyek atau kota..."
                value="{{ request('keyword') }}"
            ><x-button>Cari</x-button></form>
        <div class="property-grid">
            @forelse($projects as $project)
            <x-project-card :project="$project" />@empty<x-empty-state
                    title="Belum ada proyek primary"
                    description="Proyek akan tampil setelah dipublikasikan admin."
                />
            @endforelse
        </div><x-pagination :items="$projects" />
    </section>
</x-layout>
