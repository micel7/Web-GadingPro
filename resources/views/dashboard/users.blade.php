<x-layout
    :title="$kind === 'agent' ? 'Kelola agent' : 'Customer'"
    dashboard
>
    <p class="eyebrow">ADMIN AREA</p>
    <h1>{{ $kind === 'agent' ? 'Tim agent Anda.' : 'Customer dan agent eksternal.' }}</h1>
    @if ($kind === 'agent')
        <section
            class="panel"
            x-data="{ open: false }"
        ><button
                class="text-link"
                @click="open=!open"
            >+ Tambah agent</button>
            <form
                method="POST"
                action="{{ url('/admin/agents') }}"
                x-show="open"
                x-cloak
                class="form-stack mt-8"
            >@csrf<div class="two-columns"><x-input
                        name="name"
                        label="Nama agent"
                        required
                    /><x-input
                        name="email"
                        label="Email"
                        type="email"
                        required
                    /><x-input
                        name="phone"
                        label="WhatsApp (62812...)"
                    /><x-input
                        name="joined_at"
                        label="Tanggal masuk GadingPro"
                        type="text"
                        placeholder="dd/mm/yyyy"
                        inputmode="numeric"
                        maxlength="10"
                        pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"
                        required
                    /><x-input
                        name="password"
                        label="Password awal (huruf & angka, min. 8)"
                        type="password"
                        minlength="8"
                        required
                    /></div><x-button>Tambah agent</x-button></form>
        </section>
    @endif
    <section class="panel">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        @if ($kind === 'agent')
                            <th>Bergabung GadingPro</th>
                        @endif
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>{{ $kind === 'agent' ? 'Listing' : 'Terdaftar' }}</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->role_label }}</td>
                            @if ($kind === 'agent')
                                <td>{{ $user->joined_at?->format('d/m/Y') ?? 'Belum diisi' }}</td>
                            @endif
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>{{ $kind === 'agent' ? $user->properties_count : $user->created_at->format('d/m/Y') }}
                            </td>
                            <td>
                                @if ($kind === 'agent')
                                    <details>
                                        <summary class="orange">Edit</summary>
                                        <form
                                            method="POST"
                                            action="{{ url('/admin/agents/' . $user->id) }}"
                                            class="form-stack"
                                        >@csrf @method('PUT')<x-input
                                                name="name"
                                                label="Nama"
                                                :value="$user->name"
                                                required
                                            /><x-input
                                                name="email"
                                                label="Email"
                                                type="email"
                                                :value="$user->email"
                                                required
                                            /><x-input
                                                name="phone"
                                                label="Telepon"
                                                :value="$user->phone"
                                            /><x-input
                                                name="joined_at"
                                                label="Tanggal masuk GadingPro"
                                                type="text"
                        placeholder="dd/mm/yyyy"
                        inputmode="numeric"
                        maxlength="10"
                        pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"
                                                :value="$user->joined_at?->format('d/m/Y')"
                                                required
                                            /><x-button>Simpan</x-button></form>
                                    </details>
                                    <form
                                        method="POST"
                                        action="{{ url('/admin/agents/' . $user->id) }}"
                                        onsubmit="return confirm('Hapus agent ini?')"
                                    >@csrf @method('DELETE')<button class="danger">Hapus</button>
                                    </form>
                                @endif
                                <x-admin-password-reset :user="$user" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($kind === 'agent')
            {{ $users->onEachSide(1)->links('components.agent-pagination') }}
        @else
            <x-pagination :items="$users" />
        @endif
    </section>
</x-layout>
