<x-auth-layout title="Lupa password?">
    <p class="muted">Masukkan email Anda untuk menerima tautan reset.</p>
    <form
        method="POST"
        action="{{ route('password.email') }}"
        class="form-stack"
    >@csrf<x-input
            name="email"
            label="Email"
            type="email"
            required
            autocomplete="email"
        /><x-button>Kirim tautan reset ↗</x-button></form><a href="{{ route('login') }}">Kembali ke
        login</a>
</x-auth-layout>
