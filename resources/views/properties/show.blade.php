<x-layout :title="$property->title . ' di ' . $property->area . ', ' . $property->city"
    :description="\Illuminate\Support\Str::limit($property->transaction_label . ' ' . $property->property_type . ' di ' . $property->area . ', ' . $property->city . '. ' . $property->price_label . '. LT ' . (float) $property->land_area . ' m², LB ' . (float) $property->building_area . ' m². ' . trim(strip_tags($property->description)), 160)"
    :image="$property->cover_url"
    :canonical="route('properties.show', $property)"
    :indexable="$property->approval_status === 'approved' && in_array($property->status, ['active', 'sold', 'rented'], true)">
    <div class="container detail-page">
        <nav class="breadcrumb"><a href="{{ route('home') }}">Home</a> / <a
                href="{{ route('properties.index') }}"
            >Properti</a> / {{ $property->area }}</nav>
        <div class="detail-heading">
            <div>
                <p class="eyebrow">{{ $property->listing_code }} · {{ $property->property_type }}</p>
                <h1>{{ $property->title }}</h1>
                <p>⌖ {{ $property->address }}</p>
                <x-listing-view-count :property="$property" />
            </div>
            <div><x-badge tone="orange">{{ $property->transaction_label }}</x-badge>
                <x-badge>{{ $property->status_label }}</x-badge>
                <x-listing-share :property="$property" />
            </div>
        </div>
        <div
            class="gallery"
            x-data="{ current: @js($property->cover_url), modal: false }"
        ><button
                class="gallery-main"
                @click="modal=true"
            ><img
                    src="{{ $property->cover_url }}"
                    :src="current"
                    alt="{{ $property->title }}"
                    decoding="async"
                ><span>Perbesar galeri ↗</span></button>
            <div class="gallery-thumbnails">
                @foreach ($property->images as $image)
                    <button
                        @click="current=@js($image->url)"
                        :class="{ 'selected': current === @js($image->url) }"
                        aria-label="Lihat gambar {{ $loop->iteration }}"
                    ><img
                            src="{{ $image->url }}"
                            alt="Gambar {{ $loop->iteration }} {{ $property->title }}"
                        ></button>
                @endforeach
            </div>
            <x-modal title="Galeri properti">
                <x-listing-photo-share :property="$property" />
                <img
                    :src="current"
                    alt="{{ $property->title }}"
                    class="lightbox-image"
                ></x-modal>
        </div>
        <div class="detail-columns">
            <div>
                <section class="detail-block">
                    <p class="property-price detail-price">{{ $property->price_label }}</p>
                    @if ($property->uses_per_square_metre_price)
                        <p>Estimasi harga total: <strong>{{ $property->estimated_total_price_label }}</strong></p>
                        <p class="muted">Harga per m² × luas tanah {{ (float) $property->land_area }} m².</p>
                    @endif
                    <p class="muted">Harga
                        {{ $property->transaction_type === 'rent' ? 'sewa per tahun' : 'penawaran' }}
                        ·
                        {{ $property->certificate }} · {{ $property->furnishing }}</p>
                </section>
                <section class="detail-block">
                    <h2>Spesifikasi properti</h2>
                    <dl class="specification-grid">
                        @foreach (['land_area' => 'LT / Luas tanah (m²)', 'building_area' => 'LB / Luas bangunan (m²)', 'floors' => 'Lantai', 'bedrooms' => 'Kamar tidur', 'bathrooms' => 'Kamar mandi', 'electricity' => 'Listrik (VA)', 'certificate' => 'Sertifikat', 'furnishing' => 'Interior', 'garage' => 'Garasi', 'carport' => 'Carport', 'land_dimensions' => 'Dimensi tanah', 'facing' => 'Hadap', 'surroundings' => 'Kondisi sekitar'] as $field => $label)
                            @if (
                                $property->property_type !== 'Tanah' ||
                                    in_array($field, ['land_area', 'certificate', 'land_dimensions', 'facing', 'surroundings']))
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd>{{ $property->$field ?? '—' }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </section>
                <section class="detail-block">
                    <h2>Deskripsi properti</h2>
                    <p class="description">{{ $property->description }}</p>
                </section>
            </div>
            <aside>
                <div class="contact-card">
                    <p class="eyebrow">KONSULTAN PROPERTI ANDA</p><img
                        src="{{ $property->agent->photo_url }}"
                        alt="{{ $property->agent->name }}"
                    >
                    <h3>{{ $property->agent->name }}</h3>
                    <p>{{ $property->agent->position ?? 'Property Consultant' }}</p><a
                        class="contact-email"
                        href="mailto:{{ $property->agent->email }}"
                    >{{ $property->agent->email }}</a>
                    @if ($property->agent->phone)
                        <a
                            href="tel:{{ $property->agent->phone }}">{{ $property->agent->phone }}</a><x-button
                            :href="$property->whatsapp_listing_url"
                            target="_blank"
                            rel="noopener"
                    >Hubungi Agent via WhatsApp ↗</x-button>@else<p class="demo-note">Kontak
                            WhatsApp belum diisi untuk profil demo.</p>
                        @endif @auth @if (in_array(auth()->user()->role, ['customer', 'external_agent'], true))
                            @php($saved = in_array($property->id, $favoriteIds ?? []))<form
                                method="POST"
                                action="{{ route($saved ? 'favorites.destroy' : 'favorites.store', $property) }}"
                            >@csrf @if ($saved)
                                    @method('DELETE')
                                @endif
                                <x-button
                                    variant="light"
                                    class="w-full"
                                >
                                    {{ $saved ? '♥ Hapus favorit' : '♡ Simpan ke favorit' }}</x-button>
                            </form>
                        @endif @endauth
                        <small>
                            Jadwalkan kunjungan dan konfirmasi detail properti bersama
                            agent.</small>
                </div>
            </aside>
        </div>
        <section class="section">
            <div class="section-heading">
                <h2>Pilihan lain untuk Anda.</h2><a href="{{ route('properties.index') }}">Semua
                    properti ↗</a>
            </div>
            <div class="property-grid">
                @foreach ($recommendations as $item)
                    <x-property-card :property="$item" />
                @endforeach
            </div>
        </section>
    </div>
</x-layout>
