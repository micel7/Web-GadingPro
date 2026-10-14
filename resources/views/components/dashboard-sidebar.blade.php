<aside
    class="dashboard-sidebar"
    x-data="{ expanded: false }"
>
    <button
        class="sidebar-toggle"
        @click="expanded=!expanded"
        :aria-expanded="expanded"
    >Menu dashboard ☰</button>
    <div
        class="sidebar-content"
        :class="{ 'expanded': expanded }"
    >
        <p class="eyebrow">{{ auth()->user()->role === 'admin' ? 'ADMIN AREA' : 'AGENT AREA' }}</p>
        <h3>Workspace Anda.</h3>
        <nav aria-label="Dashboard">
            @foreach (array_merge(['dashboard' => 'Dashboard', 'properties' => auth()->user()->role === 'admin' ? 'Persetujuan listing' : 'Listing saya'], auth()->user()->role === 'agent' ? ['properties/create' => 'Tambah listing'] : []) as $path => $label)
                <a
                    href="{{ url('/' . auth()->user()->role . '/' . $path) }}"
                    class="{{ request()->path() === auth()->user()->role . '/' . $path ? 'active' : '' }}"
                >{{ $label }} <span>↗</span></a>
                @endforeach @if (auth()->user()->role === 'admin')
                    <a href="{{ route('admin.agents') }}">Agent ↗</a><a
                        href="{{ route('admin.customers') }}"
                    >Pengguna ↗</a><a href="{{ route('admin.projects.index') }}">Proyek Primary
                        ↗</a><a href="{{ route('admin.revenues.index') }}">Omzet agent ↗</a>
                @endif
                <a href="{{ route('profile.edit') }}">Profil saya ↗</a><a
                    href="{{ route('home') }}">Lihat website ↗</a>
        </nav>
        <div class="sidebar-note">GadingPro Surabaya<br><small>Tempat mengelola peluang
                baru.</small></div>
    </div>
</aside>
