<x-layout
    title="Kelola listing"
    dashboard
>
    <div class="section-heading">
        <div>
            <p class="eyebrow">PORTOFOLIO PROPERTI</p>
            <h1>{{ auth()->user()->role === 'admin' ? 'Semua listing.' : 'Listing saya.' }}</h1>
        </div>
        @if (auth()->user()->role === 'agent')
            <x-button :href="route('agent.properties.create')">+ Tambah listing</x-button>
        @endif
    </div>
    <form
        class="dashboard-search"
        method="GET"
    ><input
            name="keyword"
            value="{{ request('keyword') }}"
            placeholder="Cari judul listing"
            aria-label="Cari judul listing"
        ><x-button variant="outline">Cari</x-button></form>
    <section class="panel"><x-listing-table :properties="$properties" /><x-pagination :items="$properties" />
    </section>
</x-layout>
