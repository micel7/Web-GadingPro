<x-auth-layout title="Lupa password?">
    <p class="muted">Pemulihan akun dibantu admin GadingPro melalui WhatsApp.</p>
    <p>Siapkan nama dan email akun Anda. Setelah kepemilikan akun diverifikasi, admin akan mengirim tautan untuk membuat password baru.</p>
    <p>Jangan kirim password lama atau password baru kepada siapa pun.</p>
    <x-button
        :href="'https://wa.me/6289677228118?text=' . rawurlencode('Halo Admin GadingPro, saya ingin meminta bantuan reset password. Nama akun: ... Email akun: ...')"
        target="_blank"
        rel="noopener noreferrer"
    >Hubungi admin via WhatsApp ↗</x-button>
    <p class="muted">WhatsApp admin: 0896-7722-8118</p>
    <a href="{{ route('login') }}">Kembali ke login</a>
</x-auth-layout>
