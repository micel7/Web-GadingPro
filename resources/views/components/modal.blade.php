@props(['title'])<div
    class="modal-backdrop"
    x-show="modal"
    x-cloak
    x-transition
    @keydown.escape.window="modal=false"
>
    <section
        class="modal"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title }}"
        @click.outside="modal=false"
    >
        <div class="section-heading">
            <h3>{{ $title }}</h3><button
                type="button"
                @click="modal=false"
                aria-label="Tutup"
            >✕</button>
        </div>{{ $slot }}
    </section>
</div>
