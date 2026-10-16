<aside
    class="pwa-install-banner"
    x-data="pwaInstall(true)"
    x-show="open && !installed && !dismissed"
    x-transition:enter="pwa-banner-enter"
    x-transition:enter-start="pwa-banner-hidden"
    x-transition:enter-end="pwa-banner-visible"
    @pwa-install-ready.window="available = true"
    @pwa-installed.window="installed = true; open = false"
    aria-label="Pasang aplikasi GadingPro"
    x-cloak
>
    <img
        src="{{ asset('images/pwa-icon-192.png') }}"
        alt=""
        width="48"
        height="48"
    >
    <div class="pwa-install-content">
        <strong>Install aplikasi GadingPro</strong>
        <p>Akses website lebih mudah.</p>
        <button
            type="button"
            class="button button-primary"
            @click="install()"
            :disabled="installing"
            x-text="installing ? 'Membuka...' : 'Install aplikasi'"
        >
            Install aplikasi
        </button>
        <p
            class="pwa-install-message"
            role="status"
            x-text="message"
            x-show="message"
        ></p>
    </div>
    <button
        type="button"
        class="pwa-install-close"
        @click="dismiss()"
        aria-label="Tutup penawaran pemasangan"
    >×</button>
</aside>
