@props(['property'])
@php
    $detailUrl = route('properties.show', $property);
    if (
        auth()->check() &&
        auth()->user()->role === 'agent' &&
        $property->agent_id === auth()->id() &&
        ($property->approval_status !== 'approved' ||
            !in_array($property->status, ['active', 'sold', 'rented']))
    ) {
        $detailUrl = route('agent.properties.edit', $property);
    }
@endphp<article
    class="property-card"
    data-aos="fade-up"
>
    <div class="property-image">
        <a href="{{ $detailUrl }}">
            <img
                src="{{ $property->cover_url }}"
                alt="{{ $property->is_demo ? 'Ilustrasi ' : '' }}{{ $property->title }}"
                loading="lazy"
                width="800"
                height="560"
            >
        </a>
        @if ($property->recommendation_category)
            <a
                class="recommendation-tag"
                href="{{ route('properties.index', ['recommendation_category' => $property->recommendation_category]) }}"
                aria-label="Filter rekomendasi {{ $property->recommendation_category }}"
            >{{ $property->recommendation_category }}</a>
        @endif
        <span class="mobile-price-overlay">{{ $property->price_label }}</span>
        <div class="card-badges">
            <x-badge
                :tone="in_array($property->status, ['sold', 'rented']) ? 'navy' : 'default'">{{ in_array($property->status, ['sold', 'rented']) ? strtoupper($property->status_label) : $property->transaction_label }}</x-badge>

        </div>
        @guest<a
                class="favorite"
                aria-label="Masuk untuk menyimpan favorit"
                href="{{ route('login') }}"
            >♡</a>
        @else
            @if (in_array(auth()->user()->role, ['customer', 'external_agent'], true))
                @php($saved = in_array($property->id, $favoriteIds ?? []))<form
                    method="POST"
                    action="{{ route($saved ? 'favorites.destroy' : 'favorites.store', $property) }}"
                    class="favorite-form"
                >@csrf @if ($saved)
                        @method('DELETE')
                    @endif
                    <button
                        class="favorite {{ $saved ? 'saved' : '' }}"
                        aria-label="{{ $saved ? 'Hapus dari favorit' : 'Simpan favorit' }}"
                    >
                        {{ $saved ? '♥' : '♡' }}</button>
                </form>
            @endif @endguest
            @if ($property->is_demo)
                <span class="image-note">ILUSTRASI / DEMO</span>
            @endif
        </div>
        <div class="property-content">
            <div class="property-location">⌖ {{ $property->area }}, {{ $property->city }}</div>
            <h3>
                <a href="{{ $detailUrl }}">{{ $property->title }}</a>
            </h3>
            <p class="property-price">{{ $property->price_label }}</p>
            <x-listing-view-count :property="$property" />
            <div class="property-specs">
                <span>{{ $property->bedrooms }} KT</span>
                <span>{{ $property->bathrooms }} KM</span>
                <span>LT {{ (float) $property->land_area }} m²</span>
                <span>LB {{ (float) $property->building_area }} m²</span>
            </div>
            <p class="mobile-listing-meta">{{ $property->listing_code }} · Diperbarui
                {{ $property->updated_at->diffForHumans() }}</p>
            <x-listing-share :property="$property" />
            <div class="card-footer">
                <a href="{{ route('agents.show', ['agent' => $property->agent->public_id]) }}">
                    <img
                        src="{{ $property->agent->photo_url }}"
                        alt=""
                        width="28"
                        height="28"
                    >{{ $property->agent->name }}</a>
                <a
                    href="{{ $detailUrl }}"
                    aria-label="Lihat detail {{ $property->title }}"
                >↗</a>
            </div>
        </div>
    </article>
