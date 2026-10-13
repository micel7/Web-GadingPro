@props(['property'])<article
    class="property-card"
    data-aos="fade-up"
>
    <div class="property-image">
        <a href="{{ route('properties.show', $property) }}">
            <img
                src="{{ $property->cover_url }}"
                alt="{{ $property->is_demo ? 'Ilustrasi ' : '' }}{{ $property->title }}"
                loading="lazy"
                width="800"
                height="560"
            >
        </a>
        <span class="mobile-price-overlay">{{ $property->price_label }}</span>
        <div class="card-badges">
            <x-badge
                :tone="in_array($property->status, ['sold', 'rented']) ? 'navy' : 'default'">{{ in_array($property->status, ['sold', 'rented']) ? strtoupper($property->status_label) : $property->transaction_label }}</x-badge>
            @if ($property->recommendation_category)
                <x-badge tone="orange">{{ $property->recommendation_category }}</x-badge>
            @endif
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
                <a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a>
            </h3>
            <p class="property-price">{{ $property->price_label }}</p>
            <div class="property-specs">
                <span>{{ $property->bedrooms }} KT</span>
                <span>{{ $property->bathrooms }} KM</span>
                <span>LT {{ (float) $property->land_area }} m²</span>
                <span>LB {{ (float) $property->building_area }} m²</span>
            </div>
            <p class="mobile-listing-meta">{{ $property->listing_code }} · Diperbarui
                {{ $property->updated_at->diffForHumans() }}</p>
            <div class="card-footer">
                <a href="{{ route('agents.show', $property->agent) }}">
                    <img
                        src="{{ $property->agent->photo_url }}"
                        alt=""
                        width="28"
                        height="28"
                    >{{ $property->agent->name }}</a>
                <a
                    href="{{ route('properties.show', $property) }}"
                    aria-label="Lihat detail {{ $property->title }}"
                >↗</a>
            </div>
        </div>
    </article>
