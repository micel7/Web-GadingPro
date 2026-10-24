<x-layout>

    <section class="hero">
        <div class="container hero-grid">
            <div
                class="hero-copy"
                data-aos="fade-up"
            >
                <p class="eyebrow"><span></span> PARTNER PROPERTI ANDA DI SURABAYA</p>
                <h1>Ruang baru.<br>Cerita baru.<br><em>Mulai di sini.</em></h1>
                <p class="hero-description">Temukan properti impian Anda di Surabaya.<br>Jual, beli,
                    dan sewa bersama agent profesional<br class="desktop-only"> GadingPro Surabaya.
                </p><a
                    class="text-link"
                    href="{{ route('properties.index') }}"
                >Jelajahi properti pilihan <span>↗</span></a>
                <div class="hero-trust">
                    <div class="avatar-stack"><img
                            src="{{ asset('images/agent.svg') }}"
                            alt=""
                        ><img
                            src="{{ asset('images/agent.svg') }}"
                            alt=""
                        ><img
                            src="{{ asset('images/agent.svg') }}"
                            alt=""
                        ></div>
                    <p><strong>Kenali kawasan. Temukan peluang.</strong><br>Konsultan lokal untuk
                        langkah yang lebih yakin.</p>
                </div>
            </div>
            <div
                class="hero-visual"
                data-aos="fade-left"
            ><img
                    src="{{ asset('images/hero-premium.png') }}"
                    alt="Visual demo AI hunian modern dengan taman"
                    width="900"
                    height="800"
                >
                <div class="hero-image-caption"><span>01 / 06</span><span>HUNIAN PILIHAN · VISUAL
                        DEMO AI</span></div>
                <div class="hero-float"><span class="float-icon">⌂</span>
                    <div><strong>Tempat untuk tumbuh.</strong><small>Hunian, investasi, dan masa
                            depan.</small></div>
                </div><span class="hero-vertical">YOUR NEXT CHAPTER STARTS HERE</span>
            </div>
        </div>
        <div class="container search-container"><x-search-bar /></div>
    </section>
    <section class="container stats-strip">
        <a href="{{ route('properties.index', ['status' => 'active']) }}"><strong
                data-count="{{ $activeCount }}"
            >{{ $activeCount }}</strong><span>Listing aktif</span></a>
        <a href="{{ route('properties.index') }}"><strong
                data-count="{{ $agentCount }}">{{ $agentCount }}</strong><span>Agent
                profesional</span></a>
        <a href="{{ route('properties.index', ['status' => 'completed']) }}"><strong
                data-count="{{ $completedCount }}"
            >{{ $completedCount }}</strong><span>Terjual &amp; tersewa</span></a>
        <p>Berbasis di Surabaya.<br><strong>Berfokus pada kebutuhan Anda.</strong></p>
    </section>
    <section class="section container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">PALING BANYAK DILIHAT</p>
                <h2>Properti populer.<br><span>Paling banyak dilihat customer.</span></h2>
            </div><a
                class="text-link"
                href="{{ route('properties.index') }}"
            >Lihat semua properti ↗</a>
        </div>
        <div class="category-pills">
            @foreach (['Rumah', 'Apartemen', 'Ruko', 'Tanah'] as $type)
                <a href="{{ route('properties.index', ['property_type' => $type]) }}">{{ $type }}
                    <span>↗</span></a>
            @endforeach
        </div>
        <div class="property-grid home-five-cards">
            @forelse($featured as $property)
            <x-property-card :property="$property" />@empty<x-empty-state />
            @endforelse
        </div>
    </section>
    <section class="neighborhood-section">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">KENALI LINGKUNGAN ANDA</p>
                    <h2>Kawasan tepat.<br>Kualitas hidup lebih baik.</h2>
                </div>
                <p>Setiap kawasan punya cerita.<br>Temukan yang sesuai dengan Anda.</p>
            </div>
            <div class="neighborhood-grid">
                @foreach (['Citraland' => 'Ruang hijau & kehidupan modern', 'Pakuwon Indah' => 'Gaya hidup yang dinamis', 'Graha Family' => 'Hunian tenang di lokasi premium'] as $area => $copy)
                    <a
                        data-aos="fade-up"
                        href="{{ route('properties.index', ['location' => $area]) }}"
                        class="neighborhood-card"
                    ><img
                            src="{{ asset('images/property-' . ($loop->index + 2) . '.svg') }}"
                            alt="Ilustrasi kawasan {{ $area }}"
                            loading="lazy"
                        >
                        <div><small>SURABAYA BARAT</small>
                            <h3>{{ $area }} <span>↗</span></h3>
                            <p>{{ $copy }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    <section
        class="section container"
        id="special-recommendation"
    >
        <div class="section-heading">
            <div>
                <p class="eyebrow">REKOMENDASI KHUSUS AGENT</p>
                <h2>Special Recommendation.<br><span>Peluang istimewa untuk Anda.</span></h2>
            </div>
        </div>
        <div class="property-grid home-five-cards">
            @forelse($special as $property)
            <x-property-card :property="$property" />@empty<x-empty-state
                    title="Rekomendasi spesial segera hadir."
                    description="Agent akan memilih listing dengan kategori seperti Jual cepat atau Baru renovasi."
                />
            @endforelse
        </div>
    </section>
    <section class="why-section">
        <div class="container why-grid">
            <div>
                <p class="eyebrow">BERSAMA GADINGPRO SURABAYA</p>
                <h2>Bukan sekadar properti.<br>Ini tentang langkah<br><em>berikutnya.</em></h2>
                <p>Kami mendampingi pencarian Anda, dari mengenali kawasan sampai menemukan properti
                    yang sesuai.</p><x-button
                    :href="route('about')"
                    variant="light"
                >Kenali kami ↗</x-button>
            </div>
            <div class="why-items">
                @foreach (['01' => 'Wawasan lokal, pilihan lebih tepat', '02' => 'Pendampingan agent profesional', '03' => 'Satu tempat untuk jual, beli, dan sewa'] as $number => $text)
                    <div><span>{{ $number }}</span>
                        <h3>{{ $text }}</h3>
                        <p>Komunikasi yang jelas dan perhatian pada kebutuhan Anda, di setiap
                            langkah.</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">ORANG DI BALIK PILIHAN ANDA</p>
                <h2>Kenali konsultan kami.</h2>
            </div><a
                class="text-link"
                href="{{ route('agents.index') }}"
            >Semua agent ↗</a>
        </div>
        <div class="agent-grid">
            @foreach ($agents as $agent)
                <x-agent-card :agent="$agent" />
            @endforeach
        </div>
    </section>
    <section class="container cta-section">
        <div>
            <p class="eyebrow">MARI MULAI PERCAKAPAN</p>
            <h2>Properti impian Anda<br>bisa dimulai dari satu obrolan.</h2>
        </div><x-button :href="route('agents.index')">Hubungi Agent ↗</x-button>
    </section>
</x-layout>
