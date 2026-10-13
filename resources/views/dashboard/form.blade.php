<x-layout
    :title="$property->exists ? 'Edit listing' : 'Tambah listing'"
    dashboard
>
    <div class="section-heading">
        <div>
            <p class="eyebrow">KELOLA PROPERTI</p>
            <h1>{{ $property->exists ? 'Perbarui listing.' : 'Tambahkan peluang baru.' }}</h1>
        </div>
        <a href="{{ url('/' . auth()->user()->role . '/properties') }}">← Kembali</a>
    </div>
    <form
        method="POST"
        enctype="multipart/form-data"
        action="{{ url('/' . auth()->user()->role . '/properties' . ($property->exists ? '/' . $property->slug : '')) }}"
        class="listing-form"
        x-data="listingForm(@js(old('property_type', $property->property_type ?? 'Rumah')), @js(old('transaction_type', $property->transaction_type ?? 'sell')), @js(old('price', $property->price)))"
    >@csrf
        @if ($property->exists)
            @method('PUT')
        @endif

        {{-- Section: listing data --}}
        <section class="panel">
            <p class="eyebrow">01 · INFORMASI DASAR</p>
            <h2>Kenalkan properti Anda.</h2>
            <x-select
                name="market_category"
                label="Kategori properti"
                :options="array_combine(
                    \App\Models\Property::CATEGORYPROPERTY,
                    \App\Models\Property::CATEGORYPROPERTY,
                )"
                :value="$property->market_category"
                placeholder="Pilih Baru / Secondary / Aset Bank"
            />
            @if (auth()->user()->role === 'admin')
                <x-select
                    name="agent_id"
                    label="Agent penanggung jawab"
                    :options="$agents"
                    :value="$property->agent_id"
                    placeholder="Pilih agent"
                    required
                />
            @endif

            <div class="two-columns">
                <x-select
                    x-model="transactionType"
                    name="transaction_type"
                    label="Jenis transaksi"
                    :options="['sell' => 'Dijual', 'rent' => 'Disewa']"
                    :value="$property->transaction_type"
                    required
                />
                <x-select
                    x-model="propertyType"
                    name="property_type"
                    label="Tipe properti"
                    :options="array_combine(
                        \App\Models\Property::TYPES,
                        \App\Models\Property::TYPES,
                    )"
                    :value="$property->property_type"
                    required
                />
            </div>
            <x-select
                name="recommendation_category"
                label="Kategori rekomendasi khusus"
                :options="array_combine(
                    \App\Models\Property::RECOMMENDATIONS,
                    \App\Models\Property::RECOMMENDATIONS,
                )"
                :value="$property->recommendation_category"
                placeholder="Tanpa kategori"
            />
        </section>

        <section
            class="panel"
            x-data="imageUpload({{ $property->images->count() }})"
        >
            <p class="eyebrow">02 · GALERI</p>
            <h2>Tampilkan sisi terbaik.</h2>
            <p class="muted">Maksimal 12 foto total per listing, JPG / PNG / WebP, 5 MB per foto.
                Upload baru mengganti pilihan cover dengan foto baru yang Anda pilih.</p>
            @if ($property->exists)
                <div class="upload-previews">
                    @foreach ($property->images as $image)
                        <div>
                            <img
                                src="{{ $image->url }}"
                                alt="Foto listing"
                            >
                            <label class="checkbox-label">
                                <input
                                    type="radio"
                                    name="cover_image_id"
                                    value="{{ $image->id }}"
                                    @checked($image->is_cover)
                                > Cover</label>
                            <label class="checkbox-label">
                                <input
                                    type="checkbox"
                                    name="remove_images[]"
                                    value="{{ $image->id }}"
                                    x-model="removedIds"
                                    @change="checkCapacity()"
                                > Hapus foto</label>
                        </div>
                    @endforeach
                </div>
            @endif
            <p
                class="muted"
                x-text="(existingCount - removedIds.length + previews.length) + ' / 12 foto'"
            >
            </p>
            <p
                class="orange"
                role="alert"
                x-show="uploadError"
                x-cloak
                x-text="uploadError"
            >
            </p>
            @error('images')
                <p class="orange">{{ $message }}</p>
            @enderror
            <label class="upload-zone">
                <span>+ Pilih foto properti</span>
                <input
                    type="file"
                    name="images[]"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    @change="previewFiles($event)"
                >
            </label>
            <div class="upload-previews">
                <template
                    x-for="(src,index) in previews"
                    :key="src"
                >
                    <div>
                        <img
                            :src="src"
                            alt="Preview upload"
                        >
                        <label class="checkbox-label">
                            <input
                                type="radio"
                                name="cover_index"
                                :value="index"
                                :checked="index === 0"
                            > Jadikan cover</label>
                    </div>
                </template>
            </div>
        </section>

        <section class="panel">
            <p class="eyebrow">03 · HARGA & DESKRIPSI</p>
            <h2>Harga dan cerita properti.</h2>
            {{-- Harga mengikuti transaksi; format titik ribuan di resources/js/app.js. --}}
            <label class="field">
                <span
                    x-text="transactionType === 'rent' ? 'Harga sewa (Rp / tahun)' : 'Harga (Rp)'">{{ old('transaction_type', $property->transaction_type) === 'rent' ? 'Harga sewa (Rp / tahun)' : 'Harga (Rp)' }}</span>
                <input
                    name="price"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    x-model="price"
                    @input="formatPrice($event)"
                    value="{{ old('price', $property->price) }}"
                    required
                    aria-label="Harga properti"
                    placeholder="Contoh: 1.750.000.000"
                >
                @error('price')
                    <small class="orange">{{ $message }}</small>
                @enderror
            </label>
            <x-input
                name="title"
                label="Judul properti"
                :value="$property->title"
                required
                maxlength="180"
            />
            <label class="field">
                <span>Deskripsi (termasuk fasilitas)</span>
                <textarea
                    name="description"
                    rows="6"
                    required
                >{{ old('description', $property->description) }}</textarea>
            </label>

        </section>

        {{-- Section: listing data --}}
        <section class="panel">
            <p class="eyebrow">04 · LOKASI</p>
            <h2>Di mana lokasinya?</h2>
            <x-input
                name="address"
                label="Alamat lengkap"
                :value="$property->address"
                required
            />
            <div class="two-columns">
                @foreach (['area' => 'Kawasan / kecamatan', 'city' => 'Kota', 'province' => 'Provinsi', 'postal_code' => 'Kode pos'] as $field => $label)
                    <x-input
                        :name="$field"
                        :label="$label"
                        :value="$property->$field"
                        :required="$field !== 'postal_code'"
                    />
                @endforeach
            </div>
        </section>

        {{-- Section: listing data --}}
        <section class="panel">
            <p class="eyebrow">05 · SPESIFIKASI</p>
            <h2>Detail yang membuat perbedaan.</h2>
            <div class="form-grid">
                @foreach (['bedrooms' => 'Kamar tidur', 'bathrooms' => 'Kamar mandi', 'land_area' => 'Luas tanah (m²)', 'building_area' => 'Luas bangunan (m²)', 'floors' => 'Lantai', 'electricity' => 'Listrik (VA)', 'garage' => 'Garasi', 'carport' => 'Carport'] as $field => $label)
                    <div
                        x-show="propertyType!=='Tanah' || @js($field)==='land_area'">
                        <x-input
                            :name="$field"
                            :label="$label"
                            type="number"
                            min="0"
                            :step="in_array($field, ['land_area', 'building_area'])
                                ? '0.01'
                                : '1'"
                            :value="$property->$field ?? 0"
                            required
                        />
                    </div>
                @endforeach
                <x-select
                    name="certificate"
                    label="Sertifikat"
                    :options="array_combine(
                        \App\Models\Property::CERTIFICATES,
                        \App\Models\Property::CERTIFICATES,
                    )"
                    :value="$property->certificate"
                />
                <div x-show="propertyType!=='Tanah'">
                    <x-select
                        name="furnishing"
                        label="Kondisi interior"
                        :options="array_combine(
                            \App\Models\Property::FURNISHINGS,
                            \App\Models\Property::FURNISHINGS,
                        )"
                        :value="$property->furnishing"
                    />
                </div>
            </div>
            <div class="form-grid">
                <x-input
                    name="land_dimensions"
                    label="Dimensi tanah (contoh: 10 × 20 m)"
                    :value="$property->land_dimensions"
                />
                <x-select
                    name="facing"
                    label="Hadap"
                    :options="array_combine(
                        \App\Models\Property::FACINGS,
                        \App\Models\Property::FACINGS,
                    )"
                    :value="$property->facing"
                    placeholder="Pilih arah"
                />
                <x-select
                    name="surroundings"
                    label="Kondisi sekitar tanah"
                    :options="array_combine(
                        \App\Models\Property::SURROUNDINGS,
                        \App\Models\Property::SURROUNDINGS,
                    )"
                    :value="$property->surroundings"
                    placeholder="Pilih kawasan"
                />
            </div>
        </section>

        {{-- Section: listing data --}}


        {{-- Section: listing data --}}
        <section class="panel">
            <p class="eyebrow">06 · PUBLIKASI</p>
            <h2>Atur status listing.</h2>
            <x-select
                name="status"
                label="Status listing"
                :options="\App\Models\Property::STATUSES"
                :value="$property->status"
            />
            <p class="muted">Listing baru dan setiap perubahan menunggu persetujuan admin. Draft
                dan Nonaktif tidak tampil di publik.</p>
            @if (auth()->user()->role === 'admin')
                <label class="checkbox-label">
                    <input
                        type="checkbox"
                        name="is_featured"
                        value="1"
                        @checked(old('is_featured', $property->is_featured))
                    > Jadikan listing unggulan</label>
            @endif
        </section>
        <div class="form-submit">
            <x-button>Simpan listing ↗</x-button>
            <a href="{{ url('/' . auth()->user()->role . '/properties') }}">Batal</a>
        </div>
    </form>
</x-layout>
