<x-auth-layout title="Buat password baru.">
    <form
        method="POST"
        action="{{ route('password.update') }}"
        class="form-stack"
    >@csrf<input
            type="hidden"
            name="token"
            value="{{ $token }}"
        ><x-input
            name="email"
            label="Email"
            type="email"
            :value="request('email')"
            required
        /><x-input
            name="password"
            label="Password baru (min. 8 karakter, huruf & angka)"
            type="password"
            required
            autocomplete="new-password"
        /><x-input
            name="password_confirmation"
            label="Konfirmasi password"
            type="password"
            required
            autocomplete="new-password"
        /><x-button>Simpan password ↗</x-button></form>
</x-auth-layout>
