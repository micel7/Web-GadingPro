<x-layout title="Tentang kami">
    <section class="page-intro">
        <div class="container">
            <p class="eyebrow">GADINGPRO SURABAYA</p>
            <h1>Properti yang tepat.<br>Langkah yang lebih yakin.</h1>
            <p>Partner lokal untuk kebutuhan hunian dan investasi Anda.</p>
        </div>
    </section>
    <section class="container section editorial-grid"><img
            src="{{ asset('images/property-2.svg') }}"
            alt="Ilustrasi arsitektur hunian"
        >
        <div>
            <h2>Berawal dari kebutuhan Anda.</h2>
            <p>GadingPro Surabaya membantu Anda menjelajahi pilihan properti di Surabaya dan
                sekitarnya. Dari rumah pertama hingga ruang usaha, konsultan kami mendampingi Anda
                memahami pilihan dan menentukan langkah berikutnya.</p>
            <p>Temukan listing, simpan pilihan Anda, lalu diskusikan kunjungan dan detail penawaran
                bersama agent yang menangani properti.</p><x-button :href="route('agents.index')">Kenali agent
                kami ↗</x-button>
        </div>
    </section>
</x-layout>
