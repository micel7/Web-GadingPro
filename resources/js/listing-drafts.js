const DATABASE = 'gadingpro-listing-drafts';
const STORE = 'drafts';
let databasePromise;

function database() {
    databasePromise ??= new Promise((resolve, reject) => {
        const request = indexedDB.open(DATABASE, 1);
        request.onupgradeneeded = () => {
            const store = request.result.createObjectStore(STORE, { keyPath: 'key' });
            store.createIndex('account', 'account');
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
        request.onblocked = () => reject(new Error('Penyimpanan draft sedang diblokir.'));
    }).catch((error) => {
        databasePromise = null;
        throw error;
    });
    return databasePromise;
}

async function transact(mode, action) {
    const db = await database();
    return new Promise((resolve, reject) => {
        const transaction = db.transaction(STORE, mode);
        const request = action(transaction.objectStore(STORE));
        transaction.oncomplete = () => resolve(request.result);
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
    });
}

export const drafts = {
    get: (key) => transact('readonly', (store) => store.get(key)),
    put: (draft) => transact('readwrite', (store) => store.put(draft)),
    remove: (key) => transact('readwrite', (store) => store.delete(key)),
    forAccount: (account) =>
        transact('readonly', (store) => store.index('account').getAll(account)),
};

function identifier() {
    if (crypto.randomUUID) return crypto.randomUUID();
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    return [...bytes]
        .map(
            (byte, index) =>
                ([4, 6, 8, 10].includes(index) ? '-' : '') + byte.toString(16).padStart(2, '0'),
        )
        .join('');
}

export function hasDraftContent(record) {
    if (record.meaningful === true) return true;
    if (record.meaningful === false) return false;
    if (record.gallery?.photos?.length) return true;
    return ['title', 'description', 'price', 'address', 'market_category', 'recommendation_category', 'land_dimensions', 'facing'].some(
        (name) => (record.fields?.[name] || []).some((value) => String(value).trim() !== ''),
    );
}

export function listingDraftForm(config) {
    return {
        form: null,
        statusPanel: null,
        key: '',
        submissionId: '',
        gallerySnapshot: null,
        initialFields: null,
        recovery: null,
        recoveryVisible: false,
        notice: '',
        storageWarning: '',
        errors: [],
        submitting: false,
        completed: false,
        restoring: false,
        initialized: false,
        saveTimer: null,
        saveChain: Promise.resolve(),
        async init() {
            this.form = this.$el.querySelector('form.listing-form');
            this.statusPanel = this.$el.querySelector('.listing-draft-status');
            const url = new URL(window.location.href);
            let id = config.propertyId
                ? 'edit-' + config.propertyId
                : url.searchParams.get('draft');
            if (!id || !/^[a-zA-Z0-9-]{1,80}$/.test(id)) id = identifier();
            if (!config.propertyId) {
                url.searchParams.set('draft', id);
                history.replaceState(null, '', url);
            }
            this.key = String(config.account) + ':' + id;
            this.submissionId = identifier();
            this.form.elements.namedItem('submission_id').value = this.submissionId;
            this.initialFields = this.record().fields;
            try {
                this.recovery = await drafts.get(this.key);
                if (this.recovery && hasDraftContent(this.recovery)) {
                    this.recoveryVisible = true;
                    this.notice =
                        'Ada draft perangkat yang belum dikonfirmasi tersimpan di server. Pulihkan untuk melanjutkan.';
                }
            } catch {
                this.storageWarning =
                    'Penyimpanan draft perangkat tidak tersedia. Jangan tutup halaman sebelum listing berhasil disimpan di server.';
            } finally {
                this.initialized = true;
            }
        },
        queueDraft() {
            if (!this.initialized || this.completed || this.restoring || this.recoveryVisible)
                return;
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.saveDraft(), 600);
        },
        galleryChanged(event) {
            this.gallerySnapshot = event.detail;
            this.queueDraft();
        },
        record() {
            const fields = {};
            for (const [name, value] of new FormData(this.form)) {
                if (
                    value instanceof Blob ||
                    [
                        '_token',
                        '_method',
                        'photo_order[]',
                        'remove_images[]',
                        'cover_index',
                        'submission_id',
                    ].includes(name)
                )
                    continue;
                (fields[name] ??= []).push(value);
            }
            const url = new URL(window.location.href);
            // Do not persist access/session tokens from URL parameters.
            url.search = '';
            if (!config.propertyId) url.searchParams.set('draft', this.key.split(':')[1]);
            return {
                key: this.key,
                account: String(config.account),
                propertyId: config.propertyId,
                url: url.pathname + url.search,
                submissionId: this.submissionId,
                title: fields.title?.[0] || 'Listing belum diberi judul',
                updatedAt: Date.now(),
                fields,
                meaningful: Boolean(this.gallerySnapshot?.photos?.length) || Object.entries(fields).some(
                    ([name, values]) => JSON.stringify(values) !== JSON.stringify(this.initialFields?.[name] || [])
                        && values.some((value) => String(value).trim() !== ''),
                ),
                gallery: this.gallerySnapshot
                    ? {
                          photos: this.gallerySnapshot.photos.map((photo) => ({
                              id: photo.id ?? null,
                              file: photo.file ?? null,
                          })),
                          removedIds: [...this.gallerySnapshot.removedIds],
                      }
                    : null,
            };
        },
        async saveDraft(explicit = false) {
            if (!this.form || !this.key || this.completed || this.restoring || this.recoveryVisible)
                return false;
            clearTimeout(this.saveTimer);
            const record = this.record();
            this.saveChain = this.saveChain.catch(() => {}).then(() =>
                hasDraftContent(record) ? drafts.put(record) : drafts.remove(this.key),
            );
            try {
                await this.saveChain;
                this.storageWarning = '';
                if (!hasDraftContent(record)) {
                    this.notice = explicit ? 'Form masih kosong. Isi data listing untuk menyimpan draft.' : '';
                    window.dispatchEvent(new CustomEvent('listing-draft-saved'));
                    return false;
                }
                if (explicit || !this.submitting)
                    this.notice =
                        'Draft teks dan foto tersimpan di perangkat ini. Belum dikirim ke server.';
                window.dispatchEvent(new CustomEvent('listing-draft-saved'));
                return true;
            } catch {
                this.storageWarning =
                    'Draft perangkat gagal disimpan (penyimpanan penuh atau diblokir). Isian masih ada di halaman ini; jangan ditutup.';
                return false;
            }
        },
        async restoreDraft() {
            if (!this.recovery) return;
            this.restoring = true;
            const fields = this.recovery.fields;
            for (const element of Array.from(this.form.elements)) {
                if (
                    !element.name ||
                    element.type === 'file' ||
                    element.name.startsWith('_') ||
                    ['photo_order[]', 'remove_images[]', 'cover_index', 'submission_id'].includes(
                        element.name,
                    )
                )
                    continue;
                const values = fields[element.name] || [];
                if (['checkbox', 'radio'].includes(element.type))
                    element.checked = values.includes(element.value);
                else element.value = values[0] ?? '';
                element.dispatchEvent(
                    new Event(
                        element.tagName === 'SELECT' || ['checkbox', 'radio'].includes(element.type)
                            ? 'change'
                            : 'input',
                        { bubbles: true },
                    ),
                );
            }
            this.submissionId = this.recovery.submissionId;
            this.form.elements.namedItem('submission_id').value = this.submissionId;
            await this.$nextTick();
            if (this.recovery.gallery) {
                this.form.querySelector('[data-listing-gallery]').dispatchEvent(
                    new CustomEvent('restore-listing-gallery', {
                        detail: this.recovery.gallery,
                    }),
                );
            }
            this.recoveryVisible = false;
            this.restoring = false;
            this.notice =
                'Draft dipulihkan, termasuk foto dan urutan cover. Periksa isian lalu tekan Simpan listing.';
        },
        async useCurrentForm() {
            this.recoveryVisible = false;
            this.recovery = null;
            await this.saveDraft(true);
        },
        async submitListing(event) {
            if (this.submitting) return;
            if (this.recoveryVisible) {
                this.notice = 'Pilih Pulihkan draft atau Gunakan isian halaman sebelum menyimpan.';
                return;
            }
            if (!this.form.reportValidity()) return;
            this.submitting = true;
            this.errors = [];
            const secured = await this.saveDraft();
            this.notice = secured
                ? 'Draft perangkat diamankan. Sedang mengirim listing ke server...'
                : 'Sedang mengirim listing ke server...';
            try {
                const response = await fetch(this.form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(this.form),
                });
                const json = response.headers.get('content-type')?.includes('application/json')
                    ? await response.json()
                    : null;
                if (response.ok && json?.saved === true) {
                    this.completed = true;
                    clearTimeout(this.saveTimer);
                    await this.saveChain.catch(() => {});
                    try {
                        await drafts.remove(this.key);
                    } catch {
                        /* A stale local draft can be retried safely using its submission ID. */
                    }
                    this.notice = json.message;
                    window.location.assign(json.redirect);
                    return;
                }
                if (response.status === 422 && json?.errors) {
                    this.errors = Object.values(json.errors).flat();
                    this.notice =
                        'Listing belum tersimpan di server. Perbaiki isian yang ditandai; draft perangkat tetap ada.';
                } else if (response.status === 419 || response.status === 401) {
                    this.notice =
                        'Sesi login berakhir. Login ulang melalui tab lain, lalu refresh dan pulihkan draft pada halaman ini.';
                } else if (response.status === 413) {
                    this.notice =
                        'Ukuran unggahan melebihi batas hosting. Foto dan isian tetap ada; kurangi ukuran atau jumlah foto, lalu coba lagi.';
                } else {
                    this.notice =
                        'Server belum mengonfirmasi penyimpanan. Isian tetap ada. Coba lagi; pengiriman ulang tidak membuat listing ganda.';
                }
            } catch {
                this.notice = secured
                    ? 'Koneksi terganggu. Draft teks dan foto tersimpan di perangkat. Sambungkan internet lalu coba Simpan listing lagi, atau lanjutkan dari Draft perangkat di My Listing.'
                    : 'Koneksi terganggu dan draft perangkat belum berhasil disimpan. Jangan tutup halaman ini; sambungkan internet lalu coba lagi.';
            } finally {
                this.submitting = false;
                if (!this.completed)
                    this.statusPanel?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        },
        destroy() {
            clearTimeout(this.saveTimer);
        },
    };
}

export function deviceListingDrafts(account) {
    return {
        records: [],
        error: '',
        async init() {
            await this.refresh();
        },
        async refresh() {
            try {
                this.records = (await drafts.forAccount(String(account))).filter(hasDraftContent).sort(
                    (a, b) => b.updatedAt - a.updatedAt,
                );
            } catch {
                this.error = 'Draft perangkat tidak dapat dibaca pada browser ini.';
            }
        },
        formattedDate(timestamp) {
            return new Date(timestamp).toLocaleString('id-ID');
        },
    };
}
