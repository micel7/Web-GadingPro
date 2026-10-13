<x-layout
    title="Profil saya"
    :dashboard="auth()->user()->role!=='customer'"
>
    <section class="{{ auth()->user()->role === 'customer' ? 'container section' : '' }}">
        <p class="eyebrow">AKUN ANDA</p>
        <h1>Profil saya.</h1>
        <form
            method="POST"
            enctype="multipart/form-data"
            action="{{ route('profile.update') }}"
            class="panel profile-form form-stack"
        >@csrf @method('PUT')<x-input
                name="name"
                label="Nama lengkap"
                :value="auth()->user()->name"
                required
            /><x-input
                name="email"
                label="Email"
                type="email"
                :value="auth()->user()->email"
                required
            /><x-input
                name="phone"
                label="Nomor telepon / WhatsApp (contoh 62812...)"
                :value="auth()->user()->phone"
            />
            @if (auth()->user()->role !== 'customer')
                <x-input
                    name="position"
                    label="Posisi"
                    :value="auth()->user()->position"
                /><label class="field"><span>Bio</span>
                    <textarea
                        name="bio"
                        rows="4"
                    >{{ old('bio', auth()->user()->bio) }}</textarea>
                </label><label class="field"><span>Foto profil (maks. 2 MB)</span><input
                        type="file"
                        name="photo"
                        accept="image/jpeg,image/png,image/webp"
                    ></label>
            @endif
            <x-button>Simpan profil ↗</x-button>
        </form>
    </section>
</x-layout>
