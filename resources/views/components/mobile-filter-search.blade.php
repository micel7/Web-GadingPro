@props(['action', 'managed' => false])
<div
    class="mobile-filter-search"
    x-data="{}"
>
    <form
        class="compact-property-search"
        method="GET"
        action="{{ $action }}"
    >
        @if ($managed)
            <input
                type="hidden"
                name="scope"
                value="all"
            >
        @endif
        <input
            x-ref="keyword"
            type="search"
            name="keyword"
            value="{{ request('keyword') }}"
            placeholder="Cari properti / kode lengkap..."
            aria-label="Cari judul, deskripsi, atau kode listing lengkap"
        >
        <button
            x-ref="searchButton"
            type="button"
            aria-label="Buka pencarian dan filter properti"
            aria-haspopup="dialog"
            @click="$refs.drawer.showModal(); $refs.drawer.querySelector('[name=keyword]').value = $refs.keyword.value"
        ><x-icon name="search" /></button>
    </form>
    <dialog
        class="mobile-filter-dialog"
        x-ref="drawer"
        @click="if ($event.target === $refs.drawer) $refs.drawer.close()"
        @close="$refs.keyword.value = $refs.drawer.querySelector('[name=keyword]').value; $refs.searchButton.focus()"
        aria-label="Pencarian dan filter properti"
    >
        <div class="mobile-filter-dialog-heading">
            <h2>Cari properti</h2>
            <button
                type="button"
                @click="$refs.drawer.close()"
                aria-label="Tutup filter"
            >✕</button>
        </div>
        <x-filter
            :action="$action"
            :managed="$managed"
        />
    </dialog>
</div>
