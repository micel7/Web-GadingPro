<x-layout :title="$project->title">
    <section class="container section">
        <p class="eyebrow">PROYEK PRIMARY · {{ $project->developer }}</p>
        <h1>{{ $project->title }}</h1>
        <p class="muted">{{ $project->address }}, {{ $project->area }}, {{ $project->city }},
            {{ $project->province }}</p>
        <div class="project-gallery">
            @forelse($project->images ?? [] as $path)
                <img
                    src="{{ Storage::disk('public')->url($path) }}"
                    alt="{{ $project->title }} · Foto {{ $loop->iteration }}"
            >@empty<img
                    src="{{ $project->cover_url }}"
                    alt="{{ $project->title }}"
                >
            @endforelse
        </div>
        <p class="property-price">Mulai {{ $project->price_label }}</p>
        <p class="description">{{ $project->description }}</p>
        @if ($project->contact_phone)
            <x-button
                :href="$project->whatsapp_url"
                target="_blank"
                rel="noopener"
            >Hubungi via WhatsApp</x-button>
        @endif
    </section>
</x-layout>
