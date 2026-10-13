<x-layout
    title="View customer"
    dashboard
>
    <p class="eyebrow">AKTIVITAS CUSTOMER</p>
    <h1>{{ $property->title }}</h1>
    <p class="muted">{{ $total }} total view · {{ $customers->total() }} pengguna ·
        {{ $property->listing_code }}</p>
    <section class="panel">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Terdaftar</th>
                        <th>Jumlah view</th>
                        <th>Terakhir dilihat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>{{ $customer->name }}</td>
                            <td>{{ $customer->role_label }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->phone ?? '—' }}</td>
                            <td>{{ $customer->created_at->format('d/m/Y') }}</td>
                            <td>{{ $customer->listing_views_count }}</td>
                            <td>{{ \Carbon\Carbon::parse($customer->last_viewed_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                WIB</td>
                    </tr>@empty<tr>
                            <td colspan="7">Belum ada customer yang membuka listing ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><x-pagination :items="$customers" />
    </section>
</x-layout>
