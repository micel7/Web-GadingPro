@php
    $admin = auth()->user()->role === 'admin';
    $shortcuts = $admin
        ? [
            ['admin.properties.index', [], 'review', 'blue', 'Listing agent'],
            ['admin.revenues.index', [], 'revenue', 'orange', 'Omzet agent'],
            ['admin.kpr', [], 'calculator', 'green', 'Simulasi KPR'],
            ['admin.agents', [], 'team', 'purple', 'Kelola agent'],
            ['admin.customers', [], 'profile', 'green', 'Pengguna'],
            ['admin.projects.create', [], 'add', 'blue', 'Tambah primary'],
            ['home', [], 'website', 'purple', 'Lihat website'],
            ['install.help', [], 'install', 'green', 'Pasang aplikasi'],
        ]
        : [
            [
                'agent.leads.index',
                [],
                'team',
                'purple',
                'Leads' . ($unreadLeads ? ' (' . $unreadLeads . ')' : ''),
            ],
            ['agent.properties.create', [], 'add', 'orange', 'Tambah listing'],
            ['agent.properties.index', ['scope' => 'mine'], 'listing', 'blue', 'My Listing'],
            ['agent.kpr', [], 'calculator', 'green', 'Simulasi KPR'],
            ['agents.index', [], 'team', 'blue', 'Agent GadingPro'],
            ['home', [], 'website', 'green', 'Lihat website'],
            ['install.help', [], 'install', 'purple', 'Pasang aplikasi'],
        ];
@endphp

<section
    class="workspace-shortcuts"
    aria-label="Menu {{ $admin ? 'admin' : 'agent' }}"
>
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
