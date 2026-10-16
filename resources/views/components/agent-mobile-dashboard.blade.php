@props(['stats', 'properties'])
<section class="agent-mobile-dashboard">
    <div class="mobile-greeting"><a href="{{ route('profile.edit') }}"><img
                src="{{ auth()->user()->photo_url }}"
                alt="Foto profil {{ auth()->user()->name }}"
            ></a>
        <div>
            <p>Selamat datang kembali</p>
            <h1>{{ auth()->user()->name }}</h1><small>Agent GadingPro ·
                {{ auth()->user()->joined_at ? 'Bergabung ' . auth()->user()->joined_at->format('d/m/Y') : 'Tanggal bergabung belum diisi' }}</small>
        </div>
    </div>
    <div class="mobile-platform-heading">
        <h2>Temukan peluang properti.</h2><strong>GadingPro Surabaya</strong>
    </div>
    <form
        class="mobile-dashboard-search"
        method="GET"
        action="{{ route('agent.properties.index') }}"
    ><x-icon name="search" /><input
            name="keyword"
            aria-label="Cari semua listing"
            placeholder="Cari properti..."
        /><button aria-label="Cari">→</button></form>
    <section class="mobile-profile-prompt">
        <div>
            <h3>Profil profesional Anda</h3>
            <p>Foto dan kontak Anda tampil kepada calon pembeli.</p>
        </div><a
            class="button button-primary"
            href="{{ route('profile.edit') }}"
        >Lengkapi profil</a>
    </section>
    <x-workspace-shortcuts />
    <div class="mobile-stats-grid">
        @foreach ($stats as $label => $value)
            <div><strong>{{ $value }}</strong><span>{{ $label }}</span></div>
        @endforeach
    </div>
    <div class="section-heading">
        <h2>Listing saya terbaru</h2><a
            href="{{ route('agent.properties.index', ['scope' => 'mine']) }}"
        >Lihat semua →</a>
    </div>
    <x-device-listing-drafts />
    <div class="mobile-dashboard-listings">
        <x-listing-table :properties="$properties->take(3)" />
    </div>
</section>
