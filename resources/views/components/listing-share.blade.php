@props(['property'])
@if ($property->approval_status === 'approved' && in_array($property->status, ['active', 'sold', 'rented'], true))
    @php
        $sharingAgent = $property->sharingAgent(auth()->user());
        $shareUrl = $property->shareContactUrl($sharingAgent);
        $shareText = $property->shareTextFor($sharingAgent);
        $sharePayload = ['title' => $property->title, 'text' => $shareText, 'url' => $shareUrl, 'cover' => $property->images->first()?->url, 'name' => $property->listing_code];
    @endphp
    <div
        x-data="{
            payload: @js($sharePayload),
            open: false,
            message: '',
            disposed: false,
            file: null,
            downloadUrl: null,
            preparing: false,
            sharing: false,
            observer: null,
            init() {
                this.observer = new IntersectionObserver(entries => {
                    if (entries.some(entry => entry.isIntersecting)) {
                        this.prepareCover();
                        this.observer.disconnect();
                    }
                }, { rootMargin: '120px' });
                this.observer.observe(this.$el);
            },
            async prepareCover() {
                if (!this.payload.cover || this.file || this.preparing) return;
                this.preparing = true;
                try {
                    const response = await fetch(this.payload.cover, { credentials: 'same-origin' });
                    if (!response.ok) throw new Error('Cover unavailable');
                    const blob = await response.blob();
                    const extensions = { 'image/webp': 'webp', 'image/jpeg': 'jpg', 'image/png': 'png', 'image/gif': 'gif' };
                    if (this.disposed) return;
                    if (!blob.size || !extensions[blob.type]) throw new Error('Unsupported cover');
                    this.file = new File([blob], this.payload.name + '.' + extensions[blob.type], { type: blob.type });
                    this.downloadUrl = URL.createObjectURL(this.file);
                } catch (error) {
                    this.message = 'Cover belum dapat diambil. Coba lagi atau salin deskripsi.';
                } finally {
                    this.preparing = false;
                }
            },
            async share() {
                if (this.sharing) return;
                if (!this.file && this.payload.cover) {
                    this.open = true;
                    await this.prepareCover();
                    if (this.file) this.message = 'Cover siap. Tekan Bagikan lagi dan pilih WhatsApp.';
                    return;
                }
                if (!this.file || !navigator.share || !navigator.canShare || !navigator.canShare({ files: [this.file] })) {
                    this.open = true;
                    this.message = 'Unduh cover dan salin deskripsi untuk dikirim melalui WhatsApp.';
                    return;
                }
                this.sharing = true;
                try {
                    await navigator.share({ files: [this.file], title: this.payload.title, text: this.payload.text });
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        this.open = true;
                        this.message = 'Gunakan Unduh foto cover dan Salin deskripsi lengkap untuk mengirim manual.';
                    }
                } finally {
                    this.sharing = false;
                }
            },
            destroy() {
                this.disposed = true;
                this.observer?.disconnect();
                if (this.downloadUrl) URL.revokeObjectURL(this.downloadUrl);
            },
            async copy(kind = 'url') {
                const text = kind === 'text' ? this.payload.text : this.payload.url;
                try {
                    await navigator.clipboard.writeText(text);
                    this.message = kind === 'text' ? 'Deskripsi lengkap berhasil disalin.' : 'Tautan berhasil disalin.';
                } catch (error) {
                    const field = kind === 'text' ? this.$refs.shareText : this.$refs.shareLink;
                    field.focus();
                    field.select();
                    this.message = 'Salin teks yang dipilih secara manual.';
                }
            }
        }"
        @keydown.escape.stop="open = false"
        style="margin-top: 12px;"
    >
        <button
            type="button"
            class="text-link orange"
            @click.stop="share()"
            :aria-expanded="open"
            :disabled="sharing"
            aria-label="Bagikan listing {{ $property->title }}"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" style="vertical-align: middle;">
                <circle cx="18" cy="5" r="3" />
                <circle cx="6" cy="12" r="3" />
                <circle cx="18" cy="19" r="3" />
                <path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4" />
            </svg>
            Bagikan
        </button>
        <div x-show="open" x-cloak class="form-stack" style="margin-top: 12px;">
            <a
                href="{{ 'https://wa.me/?text=' . rawurlencode($shareText) }}"
                target="_blank"
                rel="noopener noreferrer"
            >Kirim teks saja ke WhatsApp ↗</a>
            <a x-show="downloadUrl" :href="downloadUrl" :download="file ? file.name : ''" class="text-link">Unduh foto cover</a>
            <button x-show="file" type="button" class="text-link" @click.stop="share()">Bagikan foto cover dan deskripsi</button>
            <button type="button" class="text-link" @click.stop="copy()">Salin tautan</button>
            <button type="button" class="text-link" @click.stop="copy('text')">Salin deskripsi lengkap</button>
            <label class="field">
                <span>Tautan profil agent</span>
                <input x-ref="shareLink" type="text" value="{{ $shareUrl }}" readonly @click="$el.select()">
            </label>
            <label class="field">
                <span>Deskripsi lengkap</span>
                <textarea x-ref="shareText" rows="6" readonly @click="$el.select()">{{ $shareText }}</textarea>
            </label>
            <button type="button" class="text-link" @click.stop="open = false">Tutup</button>
        </div>
        <small role="status" x-text="message"></small>
    </div>
@endif
