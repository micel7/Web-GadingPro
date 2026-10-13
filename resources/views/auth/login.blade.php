<x-auth-layout title="Selamat datang kembali.">
    <p class="muted">Masuk untuk melanjutkan langkah Anda.</p>
    <form
        method="POST"
        action="{{ route('login') }}"
        class="form-stack"
    >@csrf<x-input
            name="email"
            label="Email"
            type="email"
            required
            autocomplete="email"
        /><x-input
            name="password"
            label="Password"
            type="password"
            required
            autocomplete="current-password"
        />
        <div class="section-heading"><label class="checkbox-label"><input
                    type="checkbox"
                    name="remember"
                    value="1"
                > Ingat saya</label><a
                class="orange"
                href="{{ route('password.request') }}"
            >Lupa password?</a></div><x-button>Masuk ↗</x-button>
    </form>
    <p>Belum punya akun? <a
            class="orange"
            href="{{ route('register') }}"
        >Daftar akun baru</a></p>
</x-auth-layout>
