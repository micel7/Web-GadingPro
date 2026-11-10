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
            @foreach (['dashboard' => 'Dashboard', 'properties' => auth()->user()->role === 'admin' ? 'Listing agent' : 'Listing saya', 'simulasi-kpr' => 'Simulasi KPR'] as $path => $label)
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
                @if (auth()->user()->role === 'agent')
                    <a
                        href="{{ route('agent.leads.index') }}"
                        class="{{ request()->routeIs('agent.leads.*') ? 'active' : '' }}"
                    >
                        Leads
                        @if ($unreadLeads > 0)
                            <span class="badge badge-orange">{{ $unreadLeads }} baru</span>
                        @endif
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}">Profil saya ↗</a><a
                    href="{{ route('home') }}"
                >Lihat website ↗</a>
        </nav>
        <div class="sidebar-note">GadingPro Surabaya<br><small>Tempat mengelola peluang
                baru.</small></div>
    </div>
</aside>
