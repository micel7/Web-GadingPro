<x-layout
    title="Omzet agent"
    dashboard
>
    <p class="eyebrow">ADMIN AREA</p>
    <h1>Omzet agent.</h1>
    <p class="muted">Pencatatan manual · Total berikut hanya mencakup transaksi selesai.</p>
    <div class="dashboard-stats"><x-statistics-card
            label="Harga deal selesai"
            :value="'Rp ' . number_format($totals->deals, 0, ',', '.')"
        /><x-statistics-card
            label="Nominal fee selesai"
            :value="'Rp ' . number_format($totals->fees, 0, ',', '.')"
        /></div>
    <section class="panel">
        <h2>Catat transaksi</h2>
        <form
            method="POST"
            action="{{ route('admin.revenues.store') }}"
            class="form-stack"
        >@csrf<x-revenue-fields :agents="$agents" /><x-button>Simpan transaksi</x-button></form>
    </section>
    <section class="panel">
        <h2>Riwayat omzet</h2>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Status</th>
                        <th>Transaksi / Properti</th>
                        <th>Alamat</th>
                        <th>Harga deal</th>
                        <th>Akad / Masa sewa</th>
                        <th>Fee / Nominal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($revenues as $revenue)
                        <tr>
                            <td>{{ $revenue->agent->name }}</td>
                            <td>{{ ucfirst($revenue->status) }}</td>
                            <td>{{ $revenue->transaction_type === 'sell' ? 'Jual' : 'Sewa' }}<small>{{ $revenue->property_type }}</small>
                            </td>
                            <td>{{ $revenue->address }}</td>
                            <td>Rp {{ number_format($revenue->deal_price, 0, ',', '.') }}</td>
                            <td>{{ $revenue->contract_date?->format('d/m/Y') ?? '—' }}<small>{{ $revenue->rental_months ? $revenue->rental_months . ' bulan' : '—' }}</small>
                            </td>
                            <td>{{ $revenue->fee_percent }}%<small>Rp
                                    {{ number_format($revenue->fee_amount, 0, ',', '.') }}</small>
                            </td>
                            <td>
                                <details>
                                    <summary class="orange">Perbarui</summary>
                                    <form
                                        class="form-stack"
                                        method="POST"
                                        action="{{ route('admin.revenues.update', $revenue) }}"
                                    >@csrf @method('PUT')<x-revenue-fields
                                            :agents="$agents"
                                            :revenue="$revenue"
                                        /><x-button>Simpan perubahan</x-button></form>
                                </details>
                            </td>
                    </tr>@empty<tr>
                            <td colspan="8">Belum ada transaksi dicatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><x-pagination :items="$revenues" />
    </section>
</x-layout>
