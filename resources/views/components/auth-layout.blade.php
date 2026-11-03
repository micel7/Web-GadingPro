@props(['title'])<x-layout :title="$title">
    <section class="auth-shell">
        <div class="auth-visual">
            <p class="eyebrow">GADINGPRO SURABAYA</p>
            <h2>Rumah yang tepat.<br>Cerita yang baru.</h2><img
                src="{{ asset('images/mansion.jpg') }}"
                alt="Rumah dengan taman dan halaman depan"
                width="612"
                height="408"
                style="height: auto;"
            >
            <p>kami bersedia membantu</p>
        </div>
        <div class="auth-form"><a
                class="text-link"
                href="{{ route('home') }}"
            >← Kembali ke beranda</a>
            <h1>{{ $title }}</h1>{{ $slot }}
        </div>
    </section>
</x-layout>
