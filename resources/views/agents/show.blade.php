<x-layout :title="$agent->name" :description="\Illuminate\Support\Str::limit(trim(($agent->position ?? 'Property Consultant') . ' ' . $agent->name . '. ' . strip_tags($agent->bio ?? '') . ' Lihat listing properti GadingPro Surabaya.'), 160)">
    <section class="container section agent-profile"><img
            src="{{ $agent->photo_url }}"
            alt="{{ $agent->name }}"
        >
        <div>
            <p class="eyebrow">{{ $agent->position ?? 'Property Consultant' }}</p>
            <h1>{{ $agent->name }}</h1>
            <p>{{ $agent->bio }}</p>
            <div class="agent-contact"><x-button :href="'mailto:' . $agent->email">Hubungi via email ↗</x-button>
                @if ($agent->whatsapp_url)
                    <x-button
                        :href="$agent->whatsapp_url"
                        variant="outline"
                        target="_blank"
                        rel="noopener"
                    >Chat WhatsApp ↗</x-button><a
                        href="tel:{{ $agent->phone }}">{{ $agent->phone }}</a>
                @endif
            </div>
        </div>
    </section>
    <section class="container section">
        <h2>Listing aktif {{ $agent->name }}</h2>
        <div class="property-grid mt-8">
            @forelse($properties as $property)
            <x-property-card :property="$property" />@empty<x-empty-state />
            @endforelse
        </div><x-pagination :items="$properties" />
    </section>
</x-layout>
