@props(['title'])<x-layout :title="$title">
    <section class="auth-shell">
        <div class="auth-visual">
            <p class="eyebrow">GADINGPRO SURABAYA</p>
            <h2>Rumah yang tepat.<br>Cerita yang baru.</h2><img
                src="{{ asset('images/property-3.svg') }}"
                alt="Ilustrasi hunian"
            >
            <p>Temukan, simpan, dan wujudkan langkah properti Anda.</p>
        </div>
        <div class="auth-form"><a
                class="text-link"
                href="{{ route('home') }}"
            >← Kembali ke beranda</a>
            <h1>{{ $title }}</h1>{{ $slot }}
        </div>
    </section>
</x-layout>
