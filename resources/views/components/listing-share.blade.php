@props(['property'])
@if ($property->approval_status === 'approved' && in_array($property->status, ['active', 'sold', 'rented'], true))
    @php
        $shareUrl = route('properties.show', $property);
        $shareText = $property->share_text;
        $sharePayload = ['title' => $property->title, 'text' => $shareText, 'url' => $shareUrl];
    @endphp
    <div
        x-data="{
            payload: @js($sharePayload),
            open: false,
            message: '',
            async share() {
                if (!navigator.share) {
                    this.open = !this.open;
                    return;
                }
                try {
                    await navigator.share(this.payload);
                } catch (error) {
                    if (error.name !== 'AbortError') this.open = true;
                }
            },
            async copy(kind = 'url') {
                const text = kind === 'text' ? this.payload.text + '\n' + this.payload.url : this.payload.url;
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
                href="{{ 'https://wa.me/?text=' . rawurlencode($shareText . "\n" . $shareUrl) }}"
                target="_blank"
                rel="noopener noreferrer"
            >Bagikan ke WhatsApp ↗</a>
            <button type="button" class="text-link" @click.stop="copy()">Salin tautan</button>
            <button type="button" class="text-link" @click.stop="copy('text')">Salin deskripsi lengkap</button>
            <label class="field">
                <span>Tautan listing</span>
                <input x-ref="shareLink" type="text" value="{{ $shareUrl }}" readonly @click="$el.select()">
            </label>
            <label class="field">
                <span>Deskripsi lengkap</span>
                <textarea x-ref="shareText" rows="6" readonly @click="$el.select()">{{ $shareText . "\n" . $shareUrl }}</textarea>
            </label>
            <button type="button" class="text-link" @click.stop="open = false">Tutup</button>
        </div>
        <small role="status" x-text="message"></small>
    </div>
@endif
