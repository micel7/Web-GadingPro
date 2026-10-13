<x-auth-layout title="Mulai pencarian Anda.">
    <p class="muted">Daftar untuk melihat detail listing dan menyimpan properti favorit.</p>
    <form
        method="POST"
        action="{{ route('register') }}"
        class="form-stack"
    >@csrf<x-select
            name="account_type"
            label="Daftar sebagai"
            :options="[
                'customer' => 'Customer / Pembeli',
                'external_agent' => 'Agent eksternal / Co-broke',
            ]"
            value="customer"
            required
        />
        <p class="muted">Akun agent eksternal digunakan untuk kerja sama co-broke dengan agent
            GadingPro.</p><x-input
            name="name"
            label="Nama lengkap"
            required
            autocomplete="name"
        /><x-input
            name="email"
            label="Email"
            type="email"
            required
            autocomplete="email"
        /><x-input
            name="phone"
            label="Nomor WhatsApp (untuk dihubungi)"
            type="tel"
            autocomplete="tel"
        /><x-input
            name="password"
            label="Password (min. 8 karakter, huruf & angka)"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
        /><x-input
            name="password_confirmation"
            label="Konfirmasi password"
            type="password"
            required
            autocomplete="new-password"
        /><x-button>Daftar akun ↗</x-button>
    </form>
    <p>Sudah punya akun? <a
            class="orange"
            href="{{ route('login') }}"
        >Masuk</a></p>
</x-auth-layout>
