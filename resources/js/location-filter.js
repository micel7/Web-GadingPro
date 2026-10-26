export function locationFilter(endpoint, initial = '') {
    return {
        query: initial || '', results: [], open: false, loading: false, error: '',
        active: -1, sequence: 0, controller: null,
        invalidate() {
            this.sequence++;
            this.controller?.abort();
            this.results = [];
            this.active = -1;
            this.open = false;
            this.loading = false;
            this.error = '';
        },
        async search() {
            const keyword = this.query.trim();
            if (!keyword) { this.invalidate(); return; }
            const sequence = ++this.sequence;
            this.controller?.abort();
            this.controller = new AbortController();
            this.loading = true;
            this.error = '';
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('kind', 'filter');
                url.searchParams.set('q', keyword);
                const response = await fetch(url, {
                    signal: this.controller.signal,
                    headers: {Accept: 'application/json'},
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error('Location lookup failed');
                const results = await response.json();
                if (sequence !== this.sequence) return;
                this.results = results;
                this.active = -1;
                this.open = true;
            } catch (error) {
                if (sequence !== this.sequence || error.name === 'AbortError') return;
                this.error = 'Pilihan lokasi belum tersedia. Kata yang diketik tetap bisa digunakan untuk mencari.';
                this.open = true;
            } finally {
                if (sequence === this.sequence) this.loading = false;
            }
        },
        move(step) {
            if (!this.results.length) return;
            this.open = true;
            this.active = (this.active + step + this.results.length) % this.results.length;
        },
        choose(item) {
            this.query = item.value;
            this.invalidate();
            this.$refs.input.focus();
        },
        close() { this.invalidate(); },
        destroy() { this.controller?.abort(); },
    };
}
