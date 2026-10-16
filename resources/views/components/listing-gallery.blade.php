@props(['images'])
@php($initialPhotos = $images->map(fn($image) => ['id' => $image->id, 'url' => $image->url])->values())
<div
    x-data="listingGallery(@js($initialPhotos))"
    data-listing-gallery
    @restore-listing-gallery="restoreDraft($event.detail)"
>
    <p class="muted">Minimal 1, maksimal 6 foto total, 5 MB per foto. Foto paling depan otomatis
        menjadi
        cover. Perubahan foto disimpan saat Anda menekan Simpan listing.</p>
    <p
        class="muted"
        x-text="photos.length+' / 6 foto'"
    ></p>
    <p
        class="orange"
        role="alert"
        x-show="error"
        x-text="error"
        x-cloak
    ></p>
    @error('images')
        <p class="orange">{{ $message }}</p>
    @enderror
    @error('photo_order')
        <p class="orange">{{ $message }}</p>
    @enderror
    <label class="upload-zone"><span>+ Pilih foto properti *</span><input
            x-ref="files"
            type="file"
            name="images[]"
            :required="photos.length === 0"
            multiple
            accept="image/jpeg,image/png,image/webp"
            @change="addFiles($event)"
        ></label>
    <template
        x-for="id in removedIds"
        :key="id"
    ><input
            type="hidden"
            name="remove_images[]"
            :value="id"
        ></template>
    <template
        x-for="photo in photos"
        :key="photo.key"
    ><input
            type="hidden"
            name="photo_order[]"
            :value="photo.id ? 'existing:' + photo.id : 'new:' + photo.fileIndex"
        ></template>
    <input
        type="hidden"
        name="cover_index"
        value="0"
    >
    <div class="listing-photo-grid">
        <template
            x-for="(photo,index) in photos"
            :key="photo.key"
        >
            <div
                class="listing-photo-tile"
                :class="{ 'is-cover': index === 0 }"
            >
                <img
                    :src="photo.url"
                    :alt="'Foto listing ' + (index + 1)"
                >
                <span
                    class="photo-cover-label"
                    x-show="index===0"
                >Cover · Foto pertama</span>
                <button
                    type="button"
                    class="photo-remove-desktop"
                    @click="remove(photo.key)"
                    :aria-label="'Hapus foto ' + (index + 1)"
                >×</button>
                <button
                    type="button"
                    class="photo-cover-desktop"
                    x-show="index!==0"
                    @click="makeCover(photo.key)"
                >Jadikan cover</button>
                <div class="photo-mobile-actions">
                    <button
                        type="button"
                        class="photo-more"
                        @click="menu=menu===photo.key?null:photo.key"
                        :aria-expanded="menu === photo.key"
                        :aria-label="'Menu foto ' + (index + 1)"
                    >⋮</button>
                    <div
                        class="photo-action-menu"
                        x-show="menu===photo.key"
                        x-cloak
                        @click.outside="menu=null"
                    >
                        <button
                            type="button"
                            @click="makeCover(photo.key)"
                        >Pilih sebagai cover</button>
                        <button
                            type="button"
                            class="danger"
                            @click="remove(photo.key)"
                        >Hapus foto</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
