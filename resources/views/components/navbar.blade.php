@php
    $workspaceUser = auth()->check() && in_array(auth()->user()->role, ['admin', 'agent'], true);
@endphp

<header
    class="site-header"
    x-data="{ scrolled: false }"
    @scroll.window="scrolled=window.scrollY>
20"
    :class="{ 'is-scrolled': scrolled }"
>
    <nav
        class="container nav"
        aria-label="Navigasi utama"
    ><a
            class="brand brand-logo"
            href="{{ route('home') }}"
            aria-label="GadingPro Surabaya — Beranda"
        ><img
                src="{{ asset('images/logo gadingpro.png') . '?v=639267978690115925' }}"
                alt="GadingPro Surabaya"
                width="512"
                height="512"
            ></a>
        @unless ($workspaceUser)
        <div class="nav-links"><a
                href="{{ route('home') }}"
                class="{{ request()->is('/') ? 'current' : '' }}"
            >Home</a><a
                href="{{ route('properties.index') }}"
                class="{{ request()->is('properties*') ? 'current' : '' }}"
            >Properti</a><a href="{{ route('agents.index') }}">Agent</a><a
                href="{{ route('about') }}"
            >Tentang Kami</a><a href="{{ route('contact') }}">Kontak</a></div>
        @endunless
        <div class="nav-actions">@auth<div
                    class="profile-menu"
                    x-data="{ open: false }"
                ><button
                        class="avatar-button"
                        @click="open=!open"
                        :aria-expanded="open"
                    ><img
                            src="{{ auth()->user()->photo_url }}"
                            alt="Foto profil {{ auth()->user()->name }}"
                        > <span>⌄</span></button>
                    <div
                        class="dropdown"
                        x-show="open"
                        x-cloak
                        x-transition
                        @click.outside="open=false"
                    ><strong>{{ auth()->user()->name }}</strong>
                        @if (!in_array(auth()->user()->role, ['customer', 'external_agent'], true))
                        <a href="{{ url(auth()->user()->dashboardUrl()) }}">Dashboard</a>@else<a
                                href="{{ route('favorites.index') }}"
                            >Properti favorit</a>
                        @endif
                        <a href="{{ route('profile.edit') }}">
                            Profil saya</a>
                        <form
                            action="{{ route('logout') }}"
                            method="POST"
                        >@csrf<button>Keluar</button></form>
                    </div>
            </div>@else<a
                    class="login-link"
                    href="{{ route('login') }}"
            >Masuk <span>↗</span></a>@endauth
            @unless ($workspaceUser)
            <button
                class="mobile-toggle"
                @click="menu=!menu"
                :aria-expanded="menu"
                aria-label="Buka navigasi"
            >
                ☰</button>
            @endunless
        </div>
    </nav>
    @unless ($workspaceUser)
    <div
        class="mobile-nav"
        x-show="menu"
        x-cloak
        x-transition
    >
        @foreach (['home' => 'Home', 'properties.index' => 'Properti', 'agents.index' => 'Agent', 'about' => 'Tentang Kami', 'contact' => 'Kontak'] as $route => $label)
            <a href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </div>
    @endunless
</header>
