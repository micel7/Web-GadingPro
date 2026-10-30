<x-layout title="Tautan reset password" dashboard>
    <section class="panel form-stack">
        <h1>Tautan reset siap dibagikan.</h1>
        <p>Untuk <strong>{{ $target->name }}</strong> ({{ $target->email }}).</p>
        <p>Berlaku selama {{ config('auth.passwords.users.expire') }} menit, sampai {{ $expiresAt->format('d/m/Y H:i') }} waktu server, dan hanya dapat digunakan sekali.</p>
        <label class="field">
            <span>Tautan reset — salin dan kirim secara pribadi kepada pemilik akun yang sudah diverifikasi.</span>
            <textarea rows="4" readonly onclick="this.select()" aria-label="Tautan reset password">{{ $resetUrl }}</textarea>
        </label>
        <p class="muted">Tautan tidak dikirim otomatis. Password lama belum berubah sampai pengguna berhasil mengisi password baru. Membuat tautan baru membatalkan tautan sebelumnya.</p>
        <x-button :href="$target->role === 'agent' ? route('admin.agents') : route('admin.customers')">Kembali ke daftar pengguna</x-button>
    </section>
</x-layout>
