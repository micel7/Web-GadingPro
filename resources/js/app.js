import Alpine from 'alpinejs';
import { locationFilter } from './location-filter';
Alpine.data('locationFilter', locationFilter);
import { listingDraftForm, deviceListingDrafts } from './listing-drafts';
Alpine.data('listingDraftForm', listingDraftForm);
Alpine.data('deviceListingDrafts', deviceListingDrafts);
import AOS from 'aos';
import 'aos/dist/aos.css';
window.Alpine = Alpine;

let previewLogoPromise;
function loadPreviewImage(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = reject;
        image.src = url;
    });
}

async function watermarkedPreview(url) {
    const config = JSON.parse(document.getElementById('photo-watermark-config').textContent);
    previewLogoPromise ??= loadPreviewImage(config.url).then((image) => {
        const canvas = document.createElement('canvas');
        canvas.width = image.naturalWidth;
        canvas.height = image.naturalHeight;
        const context = canvas.getContext('2d');
        context.drawImage(image, 0, 0);
        const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
        let strongestAlpha = 1;
        for (let i = 3; i < pixels.data.length; i += 4) {
            strongestAlpha = Math.max(strongestAlpha, pixels.data[i]);
        }
        for (let i = 3; i < pixels.data.length; i += 4) {
            pixels.data[i] = Math.round((pixels.data[i] / strongestAlpha) * 255 * config.opacity);
        }
        context.putImageData(pixels, 0, 0);
        return canvas;
    });
    const [photo, logo] = await Promise.all([loadPreviewImage(url), previewLogoPromise]);
    const canvas = document.createElement('canvas');
    const scale = Math.min(
        1,
        config.maxDimension / Math.max(photo.naturalWidth, photo.naturalHeight),
    );
    canvas.width = Math.max(1, Math.round(photo.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(photo.naturalHeight * scale));
    const context = canvas.getContext('2d');
    context.drawImage(photo, 0, 0, canvas.width, canvas.height);
    // Square thumbnails crop the longer edge: use the shorter edge for a consistent logo size.
    const watermarkEdge = Math.min(canvas.width, canvas.height) * config.widthRatio;
    const ratio = Math.min(watermarkEdge / logo.width, watermarkEdge / logo.height);
    const width = Math.max(1, Math.round(logo.width * ratio));
    const height = Math.max(1, Math.round(logo.height * ratio));
    context.drawImage(
        logo,
        Math.round((canvas.width - width) / 2),
        Math.round((canvas.height - height) / 2),
        width,
        height,
    );
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.85));
    if (!blob) throw new Error('Preview gagal');
    return URL.createObjectURL(blob);
}

// Reactive fields for the agent listing form.
Alpine.data('listingForm', (propertyType, transactionType, initialPrice) => ({
    propertyType,
    transactionType,
    price:
        initialPrice == null
            ? ''
            : String(initialPrice)
                  .replace(/\.00$/, '')
                  .replace(/\B(?=(\d{3})+(?!\d))/g, '.'),
    formatPrice(event) {
        const digits = event.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        this.price = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        event.target.value = this.price;
    },
}));

// The 6-photo limit includes retained existing photos and the new selection.
Alpine.data('imageUpload', (existingCount = 0) => ({
    existingCount,
    removedIds: [],
    previews: [],
    uploadError: '',
    input: null,
    selection: 0,
    clearSelection() {
        this.selection++;
        this.previews.forEach((url) => URL.revokeObjectURL(url));
        this.previews = [];
        if (this.input) this.input.value = '';
    },
    async previewFiles(event) {
        this.input = event.target;
        this.uploadError = '';
        const files = Array.from(event.target.files);
        const available = Math.max(0, 6 - this.existingCount + this.removedIds.length);
        if (files.length > available) {
            this.clearSelection();
            this.uploadError =
                'Maksimal 6 foto total. Anda masih dapat memilih ' +
                available +
                ' foto. Hapus foto lama jika ingin menggantinya.';
            return;
        }
        this.previews.forEach((url) => URL.revokeObjectURL(url));
        const selection = ++this.selection;
        this.previews = files.map((file) => URL.createObjectURL(file));
        const originals = [...this.previews];
        await Promise.all(
            originals.map(async (url, index) => {
                try {
                    const marked = await watermarkedPreview(url);
                    if (selection !== this.selection) URL.revokeObjectURL(marked);
                    else this.previews[index] = marked;
                    URL.revokeObjectURL(url);
                } catch {
                    if (selection === this.selection)
                        this.uploadError =
                            'Pratinjau watermark gagal dimuat. Watermark tetap dipasang saat disimpan.';
                }
            }),
        );
    },
    checkCapacity() {
        this.uploadError = '';
        if (this.existingCount - this.removedIds.length + this.previews.length > 6) {
            this.clearSelection();
            this.uploadError = 'Pilihan foto baru dibatalkan karena total melebihi 6 foto.';
        }
    },
    destroy() {
        this.selection++;
        this.previews.forEach((url) => URL.revokeObjectURL(url));
    },
}));
Alpine.data('locationPicker', (initialProvince = '', initialCity = '', initialArea = '') => ({
    province: initialProvince || '',
    city: initialCity || '',
    area: initialArea || '',
    open: '',
    results: [],
    loading: false,
    error: '',
    controller: null,
    close() {
        this.open = '';
        if (this.controller) this.controller.abort();
    },
    async search(kind) {
        if (this.controller) this.controller.abort();
        const query = this[kind].trim();
        this.results = [];
        this.error = '';
        if (query.length < 2) {
            this.open = '';
            return;
        }
        this.open = kind;
        this.loading = true;
        this.controller = new AbortController();
        const params = new URLSearchParams({ q: query, kind });
        if (kind !== 'province' && this.province) params.set('province', this.province);
        if (kind === 'area' && this.city) params.set('city', this.city);
        try {
            const response = await fetch('/locations?' + params, {
                signal: this.controller.signal,
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('lookup');
            this.results = await response.json();
        } catch (error) {
            if (error.name !== 'AbortError')
                this.error = 'Pencarian lokasi belum tersedia. Anda tetap dapat mengetik lokasi.';
        } finally {
            this.loading = false;
        }
    },
    choose(row, kind) {
        if (kind === 'province') {
            this.province = row.province;
            this.city = '';
            this.area = '';
        } else if (kind === 'city') {
            this.province = row.province;
            this.city = row.city;
            this.area = '';
        } else {
            this.province = row.province;
            this.city = row.city;
            this.area = row.area;
        }
        this.close();
    },
}));
// Keep the displayed order, submitted files and automatic cover in sync.
Alpine.data('listingGallery', (existing = []) => ({
    photos: existing.map((photo) => ({ ...photo, key: 'existing-' + photo.id })),
    removedIds: [],
    menu: null,
    error: '',
    counter: 0,
    init() {
        this.$nextTick(() => this.publishSnapshot());
    },
    publishSnapshot() {
        this.$el.dispatchEvent(
            new CustomEvent('listing-gallery-changed', {
                bubbles: true,
                detail: {
                    photos: this.photos.map((photo) => ({
                        id: photo.id ?? null,
                        file: photo.file ?? null,
                    })),
                    removedIds: [...this.removedIds],
                },
            }),
        );
    },
    restoreDraft(snapshot) {
        this.photos
            .filter((photo) => photo.file)
            .forEach((photo) => URL.revokeObjectURL(photo.url));
        this.removedIds = [...snapshot.removedIds];
        this.photos = snapshot.photos.flatMap((photo) => {
            if (photo.id) {
                const found = existing.find((item) => item.id === photo.id);
                return found ? [{ ...found, key: 'existing-' + found.id }] : [];
            }
            if (!photo.file) return [];
            return [
                {
                    key: 'new-' + ++this.counter,
                    file: photo.file,
                    url: URL.createObjectURL(photo.file),
                },
            ];
        });
        this.syncFiles();
        this.photos
            .filter((photo) => photo.file)
            .forEach((photo) => {
                const key = photo.key;
                const url = photo.url;
                watermarkedPreview(url)
                    .then((marked) => {
                        const current = this.photos.find((item) => item.key === key);
                        if (current) {
                            current.url = marked;
                            URL.revokeObjectURL(url);
                        } else URL.revokeObjectURL(marked);
                    })
                    .catch(() => {
                        this.error =
                            'Pratinjau watermark tidak tersedia. Foto asli tetap dipulihkan.';
                    });
            });
    },
    syncFiles() {
        const transfer = new DataTransfer();
        let fileIndex = 0;
        this.photos.forEach((photo) => {
            if (photo.file) {
                photo.fileIndex = fileIndex++;
                transfer.items.add(photo.file);
            }
        });
        this.$refs.files.files = transfer.files;
        this.publishSnapshot();
    },
    addFiles(event) {
        const files = Array.from(event.target.files);
        this.error = '';
        if (this.photos.length + files.length > 6) {
            this.error = 'Maksimal 6 foto total per listing.';
            this.syncFiles();
            return;
        }
        if (files.some((file) => file.size > 5 * 1024 * 1024)) {
            this.error = 'Maksimal 5 MB per foto.';
            this.syncFiles();
            return;
        }
        files.forEach((file) => {
            const key = 'new-' + ++this.counter;
            const url = URL.createObjectURL(file);
            this.photos.push({ key, file, url });
            watermarkedPreview(url)
                .then((marked) => {
                    const photo = this.photos.find((item) => item.key === key);
                    if (photo) {
                        photo.url = marked;
                        URL.revokeObjectURL(url);
                    } else URL.revokeObjectURL(marked);
                })
                .catch(() => {
                    this.error =
                        'Pratinjau watermark gagal dimuat. Watermark tetap dipasang saat disimpan.';
                });
        });
        this.syncFiles();
    },
    makeCover(key) {
        const index = this.photos.findIndex((photo) => photo.key === key);
        if (index < 0) return;
        const [photo] = this.photos.splice(index, 1);
        this.photos.unshift(photo);
        this.menu = null;
        this.syncFiles();
    },
    remove(key) {
        const index = this.photos.findIndex((photo) => photo.key === key);
        if (index < 0) return;
        const [photo] = this.photos.splice(index, 1);
        if (photo.id) this.removedIds.push(photo.id);
        else URL.revokeObjectURL(photo.url);
        this.menu = null;
        this.error = '';
        this.syncFiles();
    },
    destroy() {
        this.photos
            .filter((photo) => photo.file)
            .forEach((photo) => URL.revokeObjectURL(photo.url));
    },
}));
// The browser controls when an install prompt is available.
let deferredInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    window.dispatchEvent(new CustomEvent('pwa-install-ready'));
});
window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    window.dispatchEvent(new CustomEvent('pwa-installed'));
});
Alpine.data('pwaInstall', (promote = false) => ({
    available: Boolean(deferredInstallPrompt),
    installed:
        window.matchMedia('(display-mode: standalone)').matches || Boolean(navigator.standalone),
    open: false,
    dismissed: false,
    installing: false,
    timer: null,
    message: '',
    init() {
        try {
            this.dismissed =
                Number(localStorage.getItem('gadingpro-install-dismissed-until') || 0) > Date.now();
        } catch {
            // Installation offers still work when browser storage is unavailable.
        }
        if (promote && window.isSecureContext && !this.installed && !this.dismissed) {
            this.timer = setTimeout(() => {
                this.open = true;
            }, 2500);
        }
    },
    dismiss() {
        this.open = false;
        this.dismissed = true;
        if (this.timer) clearTimeout(this.timer);
        try {
            localStorage.setItem(
                'gadingpro-install-dismissed-until',
                String(Date.now() + 7 * 24 * 60 * 60 * 1000),
            );
        } catch {
            // Closing the offer must remain possible even with blocked storage.
        }
    },
    destroy() {
        if (this.timer) clearTimeout(this.timer);
    },
    async install() {
        if (this.installing || this.installed) return;
        if (!deferredInstallPrompt) {
            this.message =
                /iPad|iPhone|iPod/.test(navigator.userAgent) ||
                (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
                    ? 'Di Safari, ketuk Bagikan lalu Tambahkan ke Layar Utama.'
                    : 'Buka menu browser (⋮) lalu pilih Instal aplikasi atau Tambahkan ke layar utama. Jika pilihan belum tersedia, coba Chrome atau Edge.';
            return;
        }
        const prompt = deferredInstallPrompt;
        deferredInstallPrompt = null;
        this.available = false;
        this.installing = true;
        try {
            await prompt.prompt();
            const choice = await prompt.userChoice;
            if (choice.outcome === 'accepted') {
                this.dismiss();
                this.message = 'Ikuti proses pemasangan pada perangkat Anda.';
            } else {
                this.dismiss();
                this.message =
                    'Pemasangan dibatalkan. Anda dapat mencoba lagi melalui menu browser.';
            }
        } catch {
            this.message =
                'Dialog pemasangan belum tersedia. Gunakan menu browser untuk memasang aplikasi.';
        } finally {
            this.installing = false;
        }
    },
}));
Alpine.start();
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduced) {
    AOS.init({ duration: 650, offset: 40, once: true });
    const observer = new IntersectionObserver((entries) =>
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                const el = entry.target,
                    target = Number(el.dataset.count),
                    start = performance.now();
                const tick = (now) => {
                    const ratio = Math.min((now - start) / 1000, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - ratio, 3)));
                    if (ratio < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
                observer.unobserve(el);
            }
        }),
    );
    document.querySelectorAll('[data-count]').forEach((el) => observer.observe(el));
}

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () =>
        navigator.serviceWorker.register('/sw.js').catch(() => {}),
    );
}
