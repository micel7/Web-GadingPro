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
