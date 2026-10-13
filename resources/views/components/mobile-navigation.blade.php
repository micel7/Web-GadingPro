<nav
    class="mobile-bottom-nav"
    aria-label="Navigasi mobile"
>
    <a
        href="{{ route('home') }}"
        aria-label="Home"
        @if (request()->is('/')) aria-current="page" @endif
    ><svg
            viewBox="0 0 24 24"
            width="24"
            height="24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="m3 10 9-7 9 7v10h-6v-7H9v7H3z" />
        </svg></a>
    <a
        href="{{ route('mobile.menu') }}"
        aria-label="Menu listing"
        @if (request()->is('properties*', 'listing-jual', 'listing-sewa', 'mobile/menu')) aria-current="page" @endif
    ><svg
            viewBox="0 0 24 24"
            width="24"
            height="24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <rect
                x="4"
                y="3"
                width="16"
                height="18"
                rx="2"
            />
            <path d="M8 7h2m4 0h2M8 11h2m4 0h2M10 21v-6h4v6" />
        </svg></a>
    <a
        href="{{ route('agents.index') }}"
        aria-label="Agent"
        @if (request()->is('agents*')) aria-current="page" @endif
    ><svg
            viewBox="0 0 24 24"
            width="24"
            height="24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <circle
                cx="12"
                cy="7"
                r="4"
            />
            <path d="M4 21v-3a8 8 0 0 1 16 0v3" />
        </svg></a>
    @if (!auth()->check() || in_array(auth()->user()->role, ['customer', 'external_agent'], true))
        <a
            href="{{ auth()->check() ? route('favorites.index') : route('login') }}"
            aria-label="Favorit"
            @if (request()->is('favorites')) aria-current="page" @endif
        ><svg
                viewBox="0 0 24 24"
                width="24"
                height="24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M12 21 3 12a5 5 0 0 1 9-7 5 5 0 0 1 9 7z" />
            </svg></a>
    @endif
    <a
        href="{{ auth()->check() ? (in_array(auth()->user()->role, ['customer', 'external_agent'], true) ? route('profile.edit') : url(auth()->user()->dashboardUrl())) : route('login') }}"
        aria-label="{{ auth()->check() ? 'Akun' : 'Masuk' }}"
        @if (request()->is('login', 'profile', '*/dashboard')) aria-current="page" @endif
    ><svg
            viewBox="0 0 24 24"
            width="24"
            height="24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <circle
                cx="12"
                cy="12"
                r="10"
            />
            <circle
                cx="12"
                cy="8"
                r="3"
            />
            <path d="M5 20a7 7 0 0 1 14 0" />
        </svg></a>
</nav>
