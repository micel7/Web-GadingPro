import Alpine from 'alpinejs';
import AOS from 'aos';
import 'aos/dist/aos.css';
window.Alpine = Alpine;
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

// The 12-photo limit includes retained existing photos and the new selection.
Alpine.data('imageUpload', (existingCount = 0) => ({
    existingCount,
    removedIds: [],
    previews: [],
    uploadError: '',
    input: null,
    clearSelection() {
        this.previews.forEach((url) => URL.revokeObjectURL(url));
        this.previews = [];
        if (this.input) this.input.value = '';
    },
    previewFiles(event) {
        this.input = event.target;
        this.uploadError = '';
        const files = Array.from(event.target.files);
        const available = Math.max(0, 12 - this.existingCount + this.removedIds.length);
        if (files.length > available) {
            this.clearSelection();
            this.uploadError =
                'Maksimal 12 foto total. Anda masih dapat memilih ' +
                available +
                ' foto. Hapus foto lama jika ingin menggantinya.';
            return;
        }
        this.previews.forEach((url) => URL.revokeObjectURL(url));
        this.previews = files.map((file) => URL.createObjectURL(file));
    },
    checkCapacity() {
        this.uploadError = '';
        if (this.existingCount - this.removedIds.length + this.previews.length > 12) {
            this.clearSelection();
            this.uploadError = 'Pilihan foto baru dibatalkan karena total melebihi 12 foto.';
        }
    },
    destroy() {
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
    },
    addFiles(event) {
        const files = Array.from(event.target.files);
        this.error = '';
        if (this.photos.length + files.length > 12) {
            this.error = 'Maksimal 12 foto total per listing.';
            this.syncFiles();
            return;
        }
        if (files.some((file) => file.size > 5 * 1024 * 1024)) {
            this.error = 'Maksimal 5 MB per foto.';
            this.syncFiles();
            return;
        }
        files.forEach((file) =>
            this.photos.push({
                key: 'new-' + ++this.counter,
                file,
                url: URL.createObjectURL(file),
            }),
        );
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
