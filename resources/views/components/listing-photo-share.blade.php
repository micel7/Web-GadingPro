@props(['property'])
@if ($property->approval_status === 'approved' && in_array($property->status, ['active', 'sold', 'rented'], true))
    @php
        $sharingAgent = $property->sharingAgent(auth()->user());
        $photoPayload = [
            'title' => $property->title,
            'text' => $property->shareTextFor($sharingAgent),
            'name' => $property->listing_code,
        ];
    @endphp
    <div
        x-data="{
            payload: @js($photoPayload),
            file: null,
            downloadUrl: null,
            loading: false,
            sharing: false,
            message: '',
            requestId: 0,
            async prepare(url) {
                const id = ++this.requestId;
                this.file = null;
                this.message = '';
                this.loading = true;
                if (this.downloadUrl) URL.revokeObjectURL(this.downloadUrl);
                this.downloadUrl = null;
                try {
                    const response = await fetch(url, { credentials: 'same-origin' });
                    if (!response.ok) throw new Error('Photo unavailable');
                    const blob = await response.blob();
                    const extensions = { 'image/webp': 'webp', 'image/jpeg': 'jpg', 'image/png': 'png', 'image/gif': 'gif' };
                    if (!extensions[blob.type] || !blob.size) throw new Error('Unsupported photo');
                    if (id !== this.requestId) return;
                    this.file = new File([blob], this.payload.name + '.' + extensions[blob.type], { type: blob.type });
                    this.downloadUrl = URL.createObjectURL(this.file);
                } catch (error) {
                    if (id === this.requestId) this.message = 'Foto belum siap dibagikan. Tutup lalu buka kembali galeri untuk mencoba lagi.';
                } finally {
                    if (id === this.requestId) this.loading = false;
                }
            },
            async sharePhoto() {
                if (!this.file || this.loading || this.sharing) return;
                if (!navigator.share || !navigator.canShare || !navigator.canShare({ files: [this.file] })) {
                    this.message = 'Perangkat ini belum mendukung berbagi foto langsung. Unduh foto dan salin deskripsi di bawah, lalu kirim melalui WhatsApp.';
                    return;
                }
                this.sharing = true;
                try {
                    await navigator.share({ files: [this.file], title: this.payload.title, text: this.payload.text });
                } catch (error) {
                    if (error.name !== 'AbortError') this.message = 'Foto belum berhasil dibagikan. Gunakan Unduh foto, lalu kirim manual.';
                } finally {
                    this.sharing = false;
                }
            },
            async copyText() {
                try {
                    await navigator.clipboard.writeText(this.payload.text);
                    this.message = 'Deskripsi lengkap berhasil disalin.';
                } catch (error) {
                    this.$refs.photoCaption.focus();
                    this.$refs.photoCaption.select();
                    this.message = 'Salin deskripsi yang dipilih secara manual.';
                }
            },
            destroy() {
                ++this.requestId;
                if (this.downloadUrl) URL.revokeObjectURL(this.downloadUrl);
            }
        }"
        x-init="$watch('current', value => { if (modal) prepare(value); }); $watch('modal', visible => { if (visible) prepare(current); });"
        style="margin-block: 12px;"
    >
        <button type="button" class="button button-primary" @click.stop="sharePhoto()" :disabled="loading || !file || sharing">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" />
                <path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4" />
            </svg>
            <span x-text="loading ? 'Menyiapkan foto...' : 'Bagikan foto'"></span>
        </button>
        <a x-show="downloadUrl" :href="downloadUrl" :download="file ? file.name : ''" class="text-link">Unduh foto</a>
        <button type="button" class="text-link" @click.stop="copyText()">Salin deskripsi</button>
        <p role="status" x-text="message"></p>
        <details>
            <summary>Deskripsi lengkap</summary>
            <textarea x-ref="photoCaption" rows="6" readonly style="width: 100%;" x-text="payload.text" @click="$el.select()"></textarea>
        </details>
    </div>
@endif
