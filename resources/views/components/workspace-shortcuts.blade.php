@php
    $admin = auth()->user()->role === 'admin';
    $shortcuts = $admin
        ? [
            ['admin.properties.index', [], 'review', 'blue', 'Persetujuan listing'],
            ['admin.revenues.index', [], 'revenue', 'orange', 'Omzet agent'],
            ['admin.agents', [], 'team', 'purple', 'Kelola agent'],
            ['admin.customers', [], 'profile', 'green', 'Pengguna'],
            ['admin.projects.create', [], 'add', 'blue', 'Tambah primary'],
            ['home', [], 'website', 'purple', 'Lihat website'],
        ]
        : [
            ['agent.properties.create', [], 'add', 'orange', 'Tambah listing'],
            ['agent.properties.index', ['scope' => 'mine'], 'listing', 'blue', 'My Listing'],
            ['agent.properties.index', ['transaction_type' => 'sell'], 'listing', 'green', 'Listing Jual'],
            ['agent.properties.index', ['transaction_type' => 'rent'], 'rent', 'purple', 'Listing Sewa'],
            ['agents.index', [], 'team', 'blue', 'Agent GadingPro'],
            ['home', [], 'website', 'green', 'Lihat website'],
        ];
@endphp

<section class="workspace-shortcuts" aria-label="Menu {{ $admin ? 'admin' : 'agent' }}">
    <h2>Menu {{ $admin ? 'admin' : 'agent' }}</h2>
    <div class="mobile-tile-grid">
        @foreach ($shortcuts as [$route, $parameters, $icon, $color, $label])
            <a href="{{ route($route, $parameters) }}">
                <span class="tile-icon {{ $color }}">
                    <x-icon :name="$icon" />
                </span>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </div>
</section>

