@props(['showEmpty' => false])
<section
    class="panel device-listing-drafts"
    x-data="deviceListingDrafts(@js((string) auth()->id()))"
    @listing-draft-saved.window="refresh()"
    x-show="records.length > 0 || error || @js($showEmpty)"
    x-cloak
>
    <h2>Draft perangkat ini</h2>
    <p class="muted">Belum dikonfirmasi tersimpan di server. Tersedia pada browser dan perangkat
        yang sama.</p>
    <p
        class="orange"
        role="status"
        x-text="error"
    ></p>
    @if ($showEmpty)
        <p
            class="muted"
            x-show="records.length === 0 && !error"
            x-cloak
        >
            Tidak ada draft yang tersimpan di perangkat ini.
        </p>
    @endif
    <div class="device-draft-list">
        <template
            x-for="draft in records"
            :key="draft.key"
        >
            <article>
                <div>
                    <strong x-text="draft.title"></strong>
                    <p
                        class="muted"
                        x-text="formattedDate(draft.updatedAt)"
                    ></p>
                    <small
                        x-text="(draft.gallery?.photos?.length || 0) + ' foto diamankan di perangkat'"
                    ></small>
                </div>
                <a
                    class="button button-outline"
                    :href="draft.url"
                >Lanjutkan draft →</a>
            </article>
        </template>
    </div>
</section>
