<x-layout
    title="Profil saya"
    :dashboard="in_array(auth()->user()->role, ['agent', 'admin'], true)"
>
    @php
        $passwordErrors = $errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation');
        $initialPanel = $passwordErrors ? 'password' : ($errors->any() ? 'profile' : null);
    @endphp
    <section
        class="profile-page {{ in_array(auth()->user()->role, ['agent', 'admin'], true) ? '' : 'container section' }}"
        x-data="{ activePanel: @js($initialPanel), preview: null }"
    >
        <input
            x-ref="photoInput"
            type="file"
            name="photo"
            form="profile-edit"
            accept="image/jpeg,image/png,image/webp"
            hidden
            @change="if(preview) URL.revokeObjectURL(preview); preview=$event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
        >
        <div class="profile-summary">
            <div class="profile-photo-wrap"><img
                    :src="preview || @js(auth()->user()->photo_url)"
                    src="{{ auth()->user()->photo_url }}"
                    alt="Foto profil {{ auth()->user()->name }}"
                ><button
                    type="button"
                    class="profile-photo-edit"
                    @click="activePanel='profile'; $nextTick(() => $refs.photoInput.click())"
                    aria-label="Ganti foto profil"
                ><x-icon name="camera" /></button></div>
            <h1>{{ auth()->user()->name }}</h1><span
                class="profile-role">{{ auth()->user()->role_label }}</span>
            <p>{{ auth()->user()->email }}</p>
            @if (auth()->user()->role === 'agent')
                <small>Bergabung GadingPro:
                    {{ auth()->user()->joined_at?->format('d/m/Y') ?? 'Belum diisi admin' }}</small>
            @endif
        </div>
        <p
            class="muted"
            x-show="preview"
            x-cloak
        >
            Foto baru dipilih. Klik Simpan profil untuk menyimpan perubahan.
        </p>
        @error('photo')
            <p
                class="orange"
                role="alert"
            >{{ $message }}</p>
        @enderror
        <section class="profile-settings-card">
            <h2>Akun</h2><button
                type="button"
                class="profile-settings-row"
                @click="activePanel = activePanel === 'profile' ? null : 'profile'"
                :aria-expanded="activePanel === 'profile'"
            ><x-icon name="profile" /><span>Edit profil</span><span>→</span></button><button
                type="button"
                class="profile-settings-row"
                @click="activePanel = activePanel === 'password' ? null : 'password'"
                :aria-expanded="activePanel === 'password'"
            ><x-icon name="help" /><span>Ubah password</span><span>→</span></button>
        </section>
        <form
            id="profile-edit"
            method="POST"
            enctype="multipart/form-data"
            action="{{ route('profile.update') }}"
            class="profile-settings-card profile-form form-stack"
            x-show="activePanel === 'profile'"
            x-cloak
        >@csrf @method('PUT')<h2>Perbarui data Anda</h2><x-input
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
                label="Nomor WhatsApp (62812...)"
                :value="auth()->user()->phone"
            />
            @if (in_array(auth()->user()->role, ['agent', 'external_agent'], true))
                <x-input
                    name="position"
                    label="Posisi"
                    :value="auth()->user()->position"
                /><label class="field"><span>Bio</span>
                    <textarea
                        name="bio"
                        rows="4"
                    >{{ old('bio', auth()->user()->bio) }}</textarea>
                </label>
            @endif
            <x-button>Simpan profil</x-button>
        </form>
        <form
            id="profile-password"
            class="profile-settings-card profile-form form-stack"
            method="POST"
            action="{{ route('profile.password') }}"
            x-show="activePanel === 'password'"
            x-cloak
        >
            @csrf @method('PUT')
            <h2>Ubah password</h2>
            <x-input
                name="current_password"
                label="Password saat ini"
                type="password"
                autocomplete="current-password"
                required
            />
            <x-input
                name="password"
                label="Password baru (min. 8, huruf dan angka)"
                type="password"
                autocomplete="new-password"
                required
            />
            <x-input
                name="password_confirmation"
                label="Konfirmasi password baru"
                type="password"
                autocomplete="new-password"
                required
            />
            <x-button>Simpan password</x-button>
        </form>
        <section class="profile-settings-card">
            <h2>Tentang</h2><a
                class="profile-settings-row"
                href="{{ route('contact') }}"
            ><x-icon name="help" /><span>Hubungi GadingPro</span><span>→</span></a><a
                class="profile-settings-row"
                href="{{ route('install.help') }}"
            ><x-icon name="project" /><span>Cara pasang aplikasi</span><span>→</span></a>
        </section>
        <form
            class="profile-settings-card profile-logout"
            method="POST"
            action="{{ route('logout') }}"
        >@csrf<button><x-icon name="logout" />Keluar</button></form>
    </section>
</x-layout>
