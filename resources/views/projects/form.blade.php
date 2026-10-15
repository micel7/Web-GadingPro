<x-layout
    :title="$project->exists ? 'Edit proyek' : 'Tambah proyek'"
    dashboard
>
    <h1>{{ $project->exists ? 'Edit Proyek Primary.' : 'Tambah Proyek Primary.' }}</h1>
    <form
        class="listing-form form-stack"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}"
        x-data="listingForm('Rumah', 'sell', @js(old('starting_price', $project->starting_price)))"
    >@csrf @if ($project->exists)
            @method('PUT')
        @endif
        <section class="panel">
            <x-input
                name="title"
                label="Nama proyek"
                :value="$project->title"
                required
            /><x-input
                name="developer"
                label="Developer"
                :value="$project->developer"
            /><x-select
                name="property_type"
                label="Tipe properti"
                :options="array_combine(\App\Models\Property::TYPES, \App\Models\Property::TYPES)"
                :value="$project->property_type"
                required
            /><label class="field"><span>Harga mulai (Rp)</span><input
                    name="starting_price"
                    inputmode="numeric"
                    x-model="price"
                    @input="formatPrice($event)"
                    required
                ></label><label class="field"><span>Deskripsi</span>
                <textarea
                    name="description"
                    rows="6"
                    required
                >{{ old('description', $project->description) }}</textarea>
            </label><x-input
                name="address"
                label="Alamat"
                :value="$project->address"
                required
            /><x-location-picker
                :province="$project->province"
                :city="$project->city"
                :area="$project->area"
            /><x-input
                name="contact_phone"
                label="WhatsApp proyek"
                :value="$project->contact_phone"
            /><x-select
                name="status"
                label="Publikasi"
                :options="['draft' => 'Draft', 'published' => 'Publikasikan']"
                :value="$project->status"
            />
        </section>
        <section
            class="panel"
            x-data="imageUpload"
        >
            <h2>Foto proyek</h2>
            <p class="muted">Maksimal 6 foto, 5 MB per foto. Foto baru otomatis dikompres ke WebP (maks. 250 KiB, sisi panjang 1.600 px). Pilihan foto baru menggantikan
                seluruh galeri sebelumnya.</p>
            <div class="upload-previews">
                @foreach ($project->images ?? [] as $path)
                    <img
                        src="{{ Storage::disk('public')->url($path) }}"
                        alt="Foto proyek"
                    >
                @endforeach
            </div><input
                type="file"
                name="images[]"
                multiple
                accept="image/jpeg,image/png,image/webp"
                @change="previewFiles($event)"
            >
            <p
                class="orange"
                role="alert"
                x-text="uploadError"
            ></p>
            <div class="upload-previews"><template
                    x-for="src in previews"
                    :key="src"
                ><img
                        :src="src"
                        alt="Preview proyek"
                    ></template></div>
        </section><x-button>Simpan proyek</x-button>
    </form>
</x-layout>
