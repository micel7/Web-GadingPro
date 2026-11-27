<footer class="site-footer">
    <div class="container footer-grid">
        <div><a
                class="brand brand-logo"
                href="{{ route('home') }}"
                aria-label="GadingPro Surabaya — Beranda"
            ><img
                    src="{{ asset('images/logo gadingpro.png') . '?v=639267978690115925' }}"
                    alt="GadingPro Surabaya"
                    width="512"
                    height="512"
                ></a>
            <p>Properti yang tepat.<br>Untuk setiap babak kehidupan Anda.</p><span
                class="footer-tag">SURABAYA & SEKITARNYA</span>
        </div>
        <div>
            <h3>Temukan properti</h3><a
                href="{{ route('properties.index', ['transaction_type' => 'sell']) }}"
            >Properti dijual</a><a
                href="{{ route('properties.index', ['transaction_type' => 'rent']) }}"
            >Properti disewa</a><a href="{{ route('agents.index') }}">Temukan agent</a>
            <a href="{{ route('properties.location', ['jual', 'surabaya-timur']) }}">Rumah dijual di Surabaya Timur</a>
            <a href="{{ route('properties.location', ['jual', 'surabaya-barat']) }}">Rumah dijual di Surabaya Barat</a>
        </div>
        <div>
            <h3>GadingPro Surabaya</h3><a href="{{ route('about') }}">Tentang kami</a><a
                href="{{ route('contact') }}"
            >Hubungi kami</a><a href="{{ route('login') }}">Area agent</a>
        </div>
        <div>
            <h3>Mulai langkah Anda</h3>
            <p>Ceritakan kebutuhan properti Anda kepada konsultan kami.</p><a
                class="footer-cta"
                href="{{ route('agents.index') }}"
            >Temui konsultan <span>↗</span></a>
        </div>
    </div>
    <div class="container footer-bottom"><span>© {{ date('Y') }} GadingPro
            Surabaya</span><span>Demo website · Listing dan ilustrasi bukan penawaran aktual</span>
    </div>
</footer>
