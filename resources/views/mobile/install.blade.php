<x-layout title="Pasang aplikasi">
    <section
        class="container section"
        x-data="pwaInstall"
        @pwa-install-ready.window="available = true"
        @pwa-installed.window="installed = true; available = false"
    >
        <h1>Pasang GadingPro.</h1>
        <section class="panel pwa-install-panel">
            <p>Tambahkan GadingPro ke layar utama untuk membukanya seperti aplikasi.</p>
            <button
                type="button"
                class="button button-primary"
                @click="install()"
                x-show="!installed"
            >
                <x-icon name="install" /> Pasang aplikasi
            </button>
            <p
                x-show="installed"
                x-cloak
            >Aplikasi sudah dibuka dalam mode aplikasi.</p>
            <p
                role="status"
                x-text="message"
            ></p>
            <h2>Android / Chrome atau Edge</h2>
            <p>Tekan tombol Pasang aplikasi. Jika dialog belum tersedia, buka menu browser (⋮), lalu
                pilih Instal aplikasi atau Tambahkan ke layar utama.</p>
            <h2>iPhone / Safari</h2>
            <p>Buka website di Safari, ketuk Bagikan, lalu Tambahkan ke Layar Utama.</p>
            <p class="muted">Pemasangan memerlukan HTTPS. Ketersediaan dialog pemasangan mengikuti
                dukungan browser dan perangkat.</p>
        </section>
    </section>
</x-layout>
