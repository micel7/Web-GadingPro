<section class="mobile-menu-panel">
    <h2>Temukan kebutuhan Anda.</h2>
    <div class="mobile-tile-grid"><a href="{{ route('properties.sell') }}"><span
                class="tile-icon blue"><svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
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
                </svg></span>Listing Jual</a><a href="{{ route('properties.rent') }}"><span
                class="tile-icon purple"
            ><svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="m3 10 9-7 9 7v10h-6v-7H9v7H3z" />
                </svg></span>Listing Sewa</a><a href="{{ route('agents.index') }}"><span
                class="tile-icon green"
            ><svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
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
                </svg></span>Agent</a>
        @if (!auth()->check() || in_array(auth()->user()->role, ['customer', 'external_agent'], true))
            <a href="{{ auth()->check() ? route('favorites.index') : route('login') }}"><span
                    class="tile-icon pink"
                ><svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M12 21 3 12a5 5 0 0 1 9-7 5 5 0 0 1 9 7z" />
                </svg></span>Favorit</a>@else<a
                href="{{ url('/' . auth()->user()->role . '/properties') }}"
            ><span class="tile-icon orange"><svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M4 6h12M4 12h8M4 18h12m3-9v6m-3-3h6" />
                    </svg></span>{{ auth()->user()->role === 'agent' ? 'My Listing' : 'Listing agent' }}</a>
        @endif
        <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}"><span
                class="tile-icon amber"
            ><svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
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
                </svg></span>{{ auth()->check() ? 'Profil' : 'Masuk' }}</a>
    </div>
</section>
