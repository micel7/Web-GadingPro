@props(['user'])
<details>
    <summary class="orange">Reset password</summary>
    <form method="POST" action="{{ route('admin.users.password-reset-link', $user) }}" class="form-stack">
        @csrf
        <p>Verifikasi pemilik akun melalui kontak yang sudah terdaftar sebelum membuat tautan.</p>
        <label class="field">
            <span>
                <input type="checkbox" name="identity_verified" value="1" required>
                Saya sudah memverifikasi pemilik akun ini.
            </span>
        </label>
        <x-input
            :id="'reset-admin-password-' . $user->id"
            name="current_password"
            label="Konfirmasi password admin"
            type="password"
            autocomplete="current-password"
            required
        />
        <x-button>Buat tautan reset</x-button>
    </form>
</details>
