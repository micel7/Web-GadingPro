<x-layout title="Hubungi kami">
    <section class="page-intro">
        <div class="container">
            <p class="eyebrow">MARI BERBICARA</p>
            <h1>Setiap pencarian<br>dimulai dari percakapan.</h1>
            <p>Ceritakan lokasi, anggaran, dan kebutuhan properti Anda.</p>
        </div>
    </section>
    <section class="container section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">KANTOR KAMI</p>
                <h2>Temui kami di dua lokasi.</h2>
            </div>
            <x-button :href="route('agents.index')">Hubungi Agent ↗</x-button>
        </div>
        <div class="editorial-grid">
            <article class="panel form-stack">
                <h3>GadingPro Surabaya</h3>
                <p>Galaxy Bumi Permai, Blok H5, Araya Tahap 1 No. 5, Surabaya.</p>
                <a
                    class="button button-primary"
                    href="https://www.google.com/maps/search/?api=1&amp;query=GadingPro+Surabaya+Galaxy+Bumi+Permai"
                    target="_blank"
                    rel="noopener"
                >Petunjuk arah ↗</a>
            </article>
            <article class="panel form-stack">
                <h3>GadingPro Surabaya Barat</h3>
                <p>Ruko London AA6 No. 21, Wisata Bukit Mas 1, Surabaya.</p>
                <p>Telepon: <a href="tel:+6289508166577">0895-0816-6577</a></p>
                <a
                    class="button button-primary"
                    href="https://www.google.com/maps/search/?api=1&amp;query=GadingPro+Surabaya+Barat+Ruko+London+AA6+No+21"
                    target="_blank"
                    rel="noopener"
                >Petunjuk arah ↗</a>
            </article>
        </div>
    </section>
</x-layout>
