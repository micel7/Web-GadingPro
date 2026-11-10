<x-layout title="Simulasi KPR" dashboard>
    <div class="section-heading">
        <div>
            <h1>Simulasi KPR</h1>
            <p class="muted">Perkirakan cicilan bulanan dari harga properti, uang muka, bunga, dan tenor.</p>
        </div>
    </div>

    <section class="panel">
        <form method="POST" action="{{ route(auth()->user()->role . '.kpr.calculate') }}" class="form-stack">
            @csrf
            <div class="form-grid">
                <x-input name="price" label="Harga properti (Rp)" type="number" inputmode="numeric"
                    min="1" max="99999999999999" step="1" placeholder="500000000"
                    :value="$values['price'] ?? ''" required />
                <x-input name="down_payment" label="Uang muka (Rp)" type="number" inputmode="numeric"
                    min="0" step="1" :value="$values['down_payment'] ?? 0" required />
                <x-input name="annual_rate" label="Suku bunga per tahun (%)" type="number" inputmode="decimal"
                    min="0" max="100" step="any" :value="$values['annual_rate'] ?? ''" required />
                <x-input name="years" label="Tenor (tahun)" type="number" inputmode="numeric"
                    min="1" max="50" step="1" :value="$values['years'] ?? ''" required />
            </div>
            <div>
                <x-button type="submit">Hitung simulasi</x-button>
            </div>
        </form>
    </section>

    @isset($monthlyPayment)
        <section class="panel" aria-labelledby="kpr-result">
            <h2 id="kpr-result">Hasil simulasi</h2>
            <div class="dashboard-stats">
                <x-statistics-card label="Cicilan per bulan" :value="'Rp ' . number_format($monthlyPayment, 0, ',', '.')" />
                <x-statistics-card label="Pokok pinjaman" :value="'Rp ' . number_format($principal, 0, ',', '.')" />
                <x-statistics-card label="Total bunga" :value="'Rp ' . number_format($totalInterest, 0, ',', '.')" />
                <x-statistics-card label="Total cicilan selama tenor" :value="'Rp ' . number_format($totalPayments, 0, ',', '.')" />
            </div>
            <p class="muted">Simulasi anuitas dengan suku bunga yang sama sepanjang tenor. Total cicilan di luar uang muka, biaya bank, pajak, dan asuransi.</p>
        </section>
    @endisset
</x-layout>
