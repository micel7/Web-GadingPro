<x-layout title="Agent kami">
    <section class="page-intro">
        <div class="container">
            <p class="eyebrow">PARTNER UNTUK LANGKAH ANDA</p>
            <h1>Keahlian lokal.<br>Pendampingan personal.</h1>
            <p>Kenali konsultan properti GadingPro Surabaya.</p>
        </div>
    </section>
    <section class="container section">
        <div class="agent-grid">
            @forelse($agents as $agent)
            <x-agent-card :agent="$agent" />@empty<x-empty-state
                    title="Agent belum tersedia" />
            @endforelse
        </div><x-pagination :items="$agents" />
    </section>
</x-layout>
