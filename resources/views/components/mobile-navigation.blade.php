@php
    $internal = auth()->check() && in_array(auth()->user()->role, ['agent', 'admin'], true);
    $home = $internal ? url(auth()->user()->dashboardUrl()) : route('home');
    $listing = $internal ? url('/' . auth()->user()->role . '/properties') : route('mobile.menu');
@endphp
<nav
    class="mobile-bottom-nav"
    aria-label="Navigasi mobile"
>
    <a
        href="{{ $home }}"
        aria-label="{{ $internal ? 'Dashboard' : 'Home' }}"
        @if (request()->is('/', '*/dashboard')) aria-current="page" @endif
    ><x-icon name="home" /><span>{{ $internal ? 'Dashboard' : 'Home' }}</span></a>
    <a
        href="{{ $listing }}"
        aria-label="Listing"
        @if (request()->is('properties*', 'listing-jual', 'listing-sewa', 'mobile/menu', '*/properties*')) aria-current="page" @endif
    ><x-icon name="listing" /><span>Listing</span></a>
    <a
        href="{{ auth()->check() && auth()->user()->role === 'admin' ? route('admin.projects.index') : route('projects.index') }}"
        aria-label="Proyek"
        @if (request()->is('projects*', 'admin/projects*')) aria-current="page" @endif
    ><x-icon name="project" /><span>Proyek</span></a>
    <a
        href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
        aria-label="Profil"
        @if (request()->is('profile', 'login', 'register')) aria-current="page" @endif
    ><x-icon name="profile" /><span>Profil</span></a>
</nav>
