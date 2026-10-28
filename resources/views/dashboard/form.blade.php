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
    @php
        $draftConfig = ['account' => (string) auth()->id(), 'propertyId' => $property->id, 'sessionUrl' => route('session.status')];
    @endphp
    <div x-data="listingDraftForm(@js($draftConfig))">
        <section
            class="listing-draft-status"
            aria-live="polite"
        >
            <p x-text="notice"></p>
            <p
                class="orange"
                x-text="storageWarning"
            ></p>
            <div
                x-show="recoveryVisible"
                x-cloak
                class="table-actions"
            >
                <button
                    type="button"
                    class="button button-primary"
                    @click="restoreDraft()"
                >Pulihkan draft</button>
                <button
                    type="button"
                    class="button button-outline"
                    @click="useCurrentForm()"
                >Gunakan isian halaman</button>
            </div>
            <ul
                x-show="errors.length"
                role="alert"
                x-cloak
            >
                <template
                    x-for="(message,index) in errors"
                    :key="index"
                >
                    <li x-text="message"></li>
                </template>
            </ul>
        </section>
        <form
            method="POST"
            enctype="multipart/form-data"
            action="{{ url('/' . auth()->user()->role . '/properties' . ($property->exists ? '/' . $property->slug : '')) }}"
            class="listing-form"
            @submit.prevent="submitListing($event)"
            @input="queueDraft()"
            @change="queueDraft()"
            @listing-gallery-changed="galleryChanged($event)"
            :aria-busy="submitting"
            :inert="submitting"
            x-data="listingForm(@js(old('property_type', $property->property_type ?? 'Rumah')), @js(old('transaction_type', $property->transaction_type ?? 'sell')), @js(old('price', $property->price)))"
        >@csrf
            <input
                type="hidden"
                name="submission_id"
                value=""
            >
            <p class="required-fields-note">Kolom bertanda * wajib diisi. Nilai 0 dapat digunakan
                bila
                spesifikasi tidak tersedia pada properti ini.</p>
            @if ($property->exists)
                @method('PUT')
            @endif

            {{-- Section: listing data --}}
            <section class="panel">
                <p class="eyebrow">01 · INFORMASI DASAR</p>
                <h2>Kenalkan properti Anda.</h2>
                <fieldset class="category-radio-group">
                    <legend>Kategori properti <span
                            class="required-marker"
                            aria-hidden="true"
                        >*</span></legend>
                    <div class="category-radio-buttons">
                        @foreach (\App\Models\Property::CATEGORYPROPERTY as $category)
                            <label><input
                                    required
                                    type="radio"
                                    name="market_category"
                                    value="{{ $category }}"
                                    @checked(old('market_category', $property->market_category) === $category)
                                ><span>{{ $category }}</span></label>
                        @endforeach
                    </div>
                    @error('market_category')
                        <small class="orange">{{ $message }}</small>
                    @enderror
                </fieldset>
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
                    label="Kategori rekomendasi khusus (opsional)"
                    :options="array_combine(
                        \App\Models\Property::RECOMMENDATIONS,
                        \App\Models\Property::RECOMMENDATIONS,
                    )"
                    :value="$property->recommendation_category"
                    placeholder="Tanpa rekomendasi khusus"
                />
            </section>

            <section class="panel">
                <p class="eyebrow">02 · GALERI</p>
                <h2>Tampilkan sisi terbaik.</h2>
                <x-listing-gallery :images="$property->images" />
            </section>

            <section class="panel">
                <p class="eyebrow">03 · HARGA & DESKRIPSI</p>
                <h2>Harga dan cerita properti.</h2>
                {{-- Harga mengikuti transaksi; format titik ribuan di resources/js/app.js. --}}
                <label class="field">
                    <span
                        x-text="transactionType === 'rent' ? 'Harga sewa (Rp / tahun)' : 'Harga (Rp)'"
                    >{{ old('transaction_type', $property->transaction_type) === 'rent' ? 'Harga sewa (Rp / tahun)' : 'Harga (Rp)' }}</span>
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
                    <span>Deskripsi (termasuk fasilitas) <span
                            class="required-marker"
                            aria-hidden="true"
                        >*</span></span>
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
                <x-location-picker
                    :province="$property->province"
                    :city="$property->city"
                    :area="$property->area"
                />

            </section>

            {{-- Section: listing data --}}
            <section class="panel">
                <p class="eyebrow">05 · SPESIFIKASI</p>
                <h2>Detail yang membuat perbedaan.</h2>
                <div class="form-grid">
                    @foreach (['land_area' => 'Luas tanah (m²)', 'building_area' => 'Luas bangunan (m²)', 'floors' => 'Lantai', 'bedrooms' => 'Kamar tidur', 'bathrooms' => 'Kamar mandi', 'electricity' => 'Listrik (VA)', 'garage' => 'Garasi', 'carport' => 'Carport'] as $field => $label)
                        <div
                            x-show="propertyType!=='Tanah' || @js($field)==='land_area'">
                            <x-input
                                :name="$field"
                                :label="$label"
                                :type="in_array($field, ['bedrooms', 'bathrooms']) ? 'text' : 'number'"
                                :min="in_array($field, ['bedrooms', 'bathrooms']) ? null : '0'"
                                :placeholder="in_array($field, ['bedrooms', 'bathrooms']) ? 'Contoh: 2+1' : null"
                                :step="in_array($field, ['land_area', 'building_area'])
                                    ? '0.01'
                                    : '1'"
                                :value="$property->$field ?? 0"
                                x-bind:required="propertyType !== 'Tanah' ||
                                    @js($field) === 'land_area'"
                            />
                        </div>
                    @endforeach
                    <x-select
                        required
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
                            x-bind:required="propertyType !== 'Tanah'"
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
                        x-bind:required="propertyType !== 'Apartemen'"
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
                    required
                    name="status"
                    label="Status listing"
                    :options="\App\Models\Property::STATUSES"
                    :value="$property->status"
                />
                <p class="muted">Listing berstatus Aktif langsung tampil di website. Draft dan Nonaktif tidak tampil di publik.</p>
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
            <p class="muted">Draft perangkat otomatis tersimpan setelah minimal 3 kolom diisi. Nilai bawaan dan foto tidak dihitung sebagai kolom.</p>
            <div class="form-submit">
                <x-button
                    x-bind:disabled="submitting"
                    x-text="submitting ? 'Sedang menyimpan...' : 'Simpan listing ↗'"
                >Simpan listing ↗</x-button>
                <button
                    type="button"
                    class="button button-outline"
                    @click="saveDraft(true)"
                    :disabled="submitting || recoveryVisible"
                >Simpan draft di perangkat</button>
                <a href="{{ url('/' . auth()->user()->role . '/properties') }}">Batal</a>
            </div>
        </form>
    </div>
</x-layout>
