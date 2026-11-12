<x-layout title="Simulasi KPR" dashboard>
    @php
        $rupiah = fn ($amount) => 'Rp ' . number_format($amount, 0, ',', '.');
        $moneyInput = fn ($value) => is_numeric($value) ? number_format((float) $value, 0, ',', '.') : '';
        $tierInputs = collect(old('tiers', $values['tiers'] ?? []))
            ->take(10)
            ->filter(fn ($tier) => is_array($tier))
            ->map(fn ($tier) => [
                'start_year' => is_scalar($tier['start_year'] ?? null) ? $tier['start_year'] : '',
                'rate' => is_scalar($tier['rate'] ?? null) ? $tier['rate'] : '',
            ])->values();
        $role = auth()->user()->role;
    @endphp
    <style>
        .kpr { --kpr-border: #dbe4ed; --kpr-muted: #49617a; --kpr-accent-text: #a34313; max-width: 760px; margin-inline: auto; padding: clamp(12px, 3vw, 22px); color: var(--gp-navy); }
        .kpr header, .kpr-actions, .kpr-row, .kpr-range-labels { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .kpr header { margin-bottom: 18px; padding: 10px 14px; border-radius: 14px; background: var(--gp-navy); color: #fff; }
        .kpr h1 { font-size: 1.3rem; margin: 0; }
        .kpr h2 { font-size: 1.05rem; margin: 0 0 14px; }
        .kpr h2 svg { display: inline; vertical-align: middle; margin-right: 5px; color: var(--kpr-accent-text); }
        .kpr-card { margin-bottom: 16px; padding: clamp(12px, 3vw, 20px); border: 1px solid var(--kpr-border); border-radius: 14px; background: #fff; }
        .kpr-card:last-child { margin-bottom: 0; }
        .kpr label, .kpr small, .kpr dt, .kpr-note { color: var(--kpr-muted); }
        .kpr label { display: block; font-size: .88rem; }
        .kpr input:not([type=range]), .kpr textarea { width: 100%; min-width: 0; color: var(--gp-navy); background: #fff; border: 1px solid #b4c5d8; border-radius: 10px; padding: 10px 12px; }
        .kpr label input { margin-top: 4px; }
        .kpr input[type=range] { width: 100%; accent-color: var(--gp-orange); margin: 10px 0 0; }
        .kpr-range-labels { font-size: .75rem; color: var(--kpr-muted); }
        .kpr-dp, .kpr-tier { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 8px; }
        .kpr-tier { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; align-items: end; margin-top: 10px; }
        .kpr-field { margin-bottom: 16px; }
        .kpr-field:last-child { margin-bottom: 0; }
        .kpr button, .kpr-link { display: inline-flex; justify-content: center; align-items: center; padding: 9px 12px; border: 1px solid #b4c5d8; border-radius: 10px; background: #fff; color: var(--gp-navy); font-weight: 650; }
        .kpr-link { border-color: #6a829d; background: var(--gp-navy-deep); color: #fff; }
        .kpr button:disabled { opacity: .5; cursor: default; }
        .kpr button.kpr-primary { background: var(--gp-orange); border-color: var(--gp-orange); color: var(--gp-navy-deep); }
        .kpr-add { margin-top: 12px; width: 100%; }
        .kpr-calculate { width: 100%; margin-bottom: 16px; }
        .kpr-row { padding: 9px 0; border-bottom: 1px solid var(--kpr-border); }
        .kpr-row dd { margin: 0; text-align: right; }
        .kpr-money { color: var(--kpr-accent-text); font-weight: 750; }
        .kpr-actions { margin-top: 14px; flex-wrap: wrap; }
        .kpr-comparison { padding: 8px 10px; background: #f1f5fa; border: 1px solid transparent; border-radius: 10px; margin-top: 7px; }
        .kpr-comparison.active { color: var(--kpr-accent-text); border-color: var(--gp-orange); background: #fff3e9; }
        .kpr-table { overflow: auto; max-height: 420px; margin-top: 12px; }
        .kpr-table table { width: 100%; border-collapse: collapse; white-space: nowrap; font-size: .84rem; }
        .kpr-table :is(th, td) { padding: 8px; text-align: right; color: inherit; border-bottom: 1px solid var(--kpr-border); }
        .kpr-table thead { position: sticky; top: 0; }
        .kpr-table thead th { background: var(--gp-navy); color: #fff; }
        .kpr-table tr:focus { outline: 2px solid var(--kpr-accent-text); outline-offset: -2px; }
        .kpr-note { font-size: .83rem; margin: 12px 0 0; }
        .kpr-errors { color: var(--kpr-accent-text); border-color: var(--gp-orange); background: #fff3e9; }
    </style>

    <div class="kpr" x-data="kprForm(@js($moneyInput(old('price', $values['price'] ?? 1000000000))), @js($moneyInput(old('down_payment', $values['down_payment'] ?? 200000000))), @js(old('years', $values['years'] ?? 20)), @js($tierInputs))">
        <header>
            <a class="kpr-link" href="{{ route($role . '.dashboard') }}" aria-label="Kembali ke dashboard">←</a>
            <h1>Simulasi KPR</h1>
            <a class="kpr-link" href="{{ route($role . '.kpr') }}" aria-label="Atur ulang simulasi">↻</a>
        </header>

        @if ($errors->any())
            <ul class="kpr-card kpr-errors" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route($role . '.kpr.calculate') }}#hasil-kpr">
            @csrf
            <section class="kpr-card" aria-label="Harga, uang muka, dan tenor">
                <label class="kpr-field">Harga properti (Rp)
                    <input name="price" inputmode="numeric" x-model="price" @input="price = formatMoney($event.target.value)"
                        value="{{ $moneyInput(old('price', $values['price'] ?? 1000000000)) }}" required>
                </label>
                <div class="kpr-field">
                    <div class="kpr-dp">
                        <label>DP (%)
                            <input type="number" min="0" max="99.99" step="0.01"
                                :value="downPercent" @change="setPercent($event.target.value)">
                        </label>
                        <label>Uang muka (Rp)
                            <input name="down_payment" inputmode="numeric" x-model="downPayment"
                                @input="downPayment = formatMoney($event.target.value)"
                                value="{{ $moneyInput(old('down_payment', $values['down_payment'] ?? 200000000)) }}" required>
                        </label>
                    </div>
                    <input type="range" min="0" max="99" step="1" :value="downPercent"
                        @input="setPercent($event.target.value)" aria-label="Geser persentase uang muka">
                    <div class="kpr-range-labels"><span>0%</span><span>99%</span></div>
                </div>
                <div class="kpr-field">
                    <label>Tenor (tahun)
                        <input type="number" name="years" min="1" max="50" step="1" x-model.number="years"
                            value="{{ old('years', $values['years'] ?? 20) }}" required>
                    </label>
                    <input type="range" min="1" max="50" step="1" x-model.number="years" aria-label="Geser tenor">
                    <div class="kpr-range-labels"><span>1 tahun</span><span>50 tahun</span></div>
                </div>
            </section>

            <section class="kpr-card" aria-labelledby="bunga-kpr">
                <h2 id="bunga-kpr"><x-icon name="calculator" width="19" height="19" /> Suku Bunga</h2>
                <label>Bunga tahun pertama (% per tahun)
                    <input name="annual_rate" type="number" min="0" max="100" step="any" inputmode="decimal"
                        value="{{ old('annual_rate', $values['annual_rate'] ?? 5) }}" required>
                </label>
                <template x-for="(tier, index) in tiers" :key="tier.id">
                    <div class="kpr-tier">
                        <label>Mulai tahun ke
                            <input :name="'tiers[' + index + '][start_year]'" type="number" min="2" :max="years"
                                step="1" x-model.number="tier.start_year" required>
                        </label>
                        <label>Bunga (% per tahun)
                            <input :name="'tiers[' + index + '][rate]'" type="number" min="0" max="100"
                                step="any" inputmode="decimal" x-model="tier.rate" required>
                        </label>
                        <button type="button" @click="tiers.splice(index, 1)" :aria-label="'Hapus tahap ' + (index + 2)">×</button>
                    </div>
                </template>
                <button class="kpr-add" type="button" @click="addTier()" :disabled="tiers.length >= 10 || nextTierYear > years">
                    + Tambah tahap bunga
                </button>
            </section>
            <button class="kpr-primary kpr-calculate" type="submit">Hitung simulasi</button>
        </form>

        @isset($monthlyPayment)
            @php
                $summary = [
                    'Simulasi KPR GadingPro',
                    'Harga properti: ' . $rupiah($values['price']),
                    'Uang muka: ' . $rupiah($values['down_payment']),
                    'Tenor: ' . $values['years'] . ' tahun',
                    'Jumlah pinjaman: ' . $rupiah($principal),
                ];
                foreach ($stages as $year => $stage) {
                    $summary[] = 'Mulai tahun ' . $year . ' (' . $stage['rate'] . '%): ' . $rupiah($stage['payment']) . '/bulan';
                }
                $summary[] = 'Total bunga: ' . $rupiah($totalInterest);
                $summary[] = 'Total cicilan: ' . $rupiah($totalPayments);
                $summary[] = 'Estimasi anuitas di luar uang muka, biaya bank, pajak, dan asuransi.';
            @endphp
            <section class="kpr-card" id="hasil-kpr" aria-labelledby="judul-hasil-kpr">
                <h2 id="judul-hasil-kpr">Hasil Simulasi</h2>
                <dl>
                    <div class="kpr-row"><dt>Jumlah pinjaman</dt><dd>{{ $rupiah($principal) }}</dd></div>
                    @foreach ($stages as $year => $stage)
                        <div class="kpr-row">
                            <dt>Cicilan per bulan<br><small>Mulai tahun {{ $year }} · {{ $stage['rate'] }}%</small></dt>
                            <dd class="kpr-money">{{ $rupiah($stage['payment']) }}</dd>
                        </div>
                    @endforeach
                    <div class="kpr-row"><dt>Total bunga</dt><dd>{{ $rupiah($totalInterest) }}</dd></div>
                    <div class="kpr-row"><dt>Total cicilan</dt><dd>{{ $rupiah($totalPayments) }}</dd></div>
                </dl>
                <div class="kpr-actions">
                    <button type="button" @click="copyResult()">Salin hasil</button>
                    <button class="kpr-primary" type="button" @click="shareResult()">Bagikan</button>
                </div>
                <textarea x-ref="summary" x-show="manualCopy" x-cloak readonly rows="6" aria-label="Teks hasil simulasi">{{ implode("\n", $summary) }}</textarea>
                <p class="kpr-note" role="status" x-text="message"></p>
                <p class="kpr-note">Estimasi anuitas. Saat bunga berubah, cicilan dihitung ulang dari sisa pokok dan tenor. Total cicilan di luar uang muka, biaya bank, pajak, dan asuransi.</p>
            </section>

            <section class="kpr-card" aria-labelledby="banding-tenor">
                <h2 id="banding-tenor">Perbandingan Tenor</h2>
                @foreach ($comparisons as $term => $payment)
                    <div @class(['kpr-row', 'kpr-comparison', 'active' => $term === (int) $values['years']])>
                        <span>{{ $term }} tahun{{ $term === (int) $values['years'] ? ' · Dipilih' : '' }}</span>
                        <strong>{{ $rupiah($payment) }}/bln</strong>
                    </div>
                @endforeach
                @if (count($stages) > 1)
                    <p class="kpr-note">Perbandingan memakai cicilan tahap bunga pertama.</p>
                @endif
            </section>

            <section class="kpr-card" aria-labelledby="amortisasi-kpr">
                <h2 id="amortisasi-kpr">Tabel Amortisasi</h2>
                <div class="kpr-actions">
                    <button type="button" @click="showMonths = !showMonths" x-text="showMonths ? 'Lihat per tahun' : 'Lihat per bulan'">Lihat per bulan</button>
                    <form class="kpr-actions" style="margin: 0" @submit.prevent="jumpToMonth()">
                        <input type="number" x-model.number="jumpMonth" min="1" max="{{ $values['years'] * 12 }}"
                            placeholder="Lompat ke bulan" aria-label="Lompat ke bulan" required>
                        <button type="submit">Lompat</button>
                    </form>
                </div>
                <div class="kpr-table">
                    <table aria-label="Rincian amortisasi">
                        <thead><tr><th scope="col">Periode</th><th scope="col">Cicilan</th><th scope="col">Pokok</th><th scope="col">Bunga</th><th scope="col">Sisa</th></tr></thead>
                        @foreach ($schedule as $year => $months)
                            <tbody x-show="!showMonths">
                                <tr>
                                    <th scope="row">Tahun {{ $year }}</th>
                                    @foreach (['payment', 'principal', 'interest'] as $field)
                                        <td>{{ $rupiah(array_sum(array_column($months, $field))) }}</td>
                                    @endforeach
                                    <td>{{ $rupiah(end($months)['balance']) }}</td>
                                </tr>
                            </tbody>
                            <tbody x-show="showMonths" x-cloak>
                                @foreach ($months as $month => $amounts)
                                    <tr id="kpr-month-{{ $month }}" tabindex="-1">
                                        <th scope="row">Bulan {{ $month }}</th>
                                        @foreach ($amounts as $amount)
                                            <td>{{ $rupiah($amount) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>
            </section>
        @endisset
    </div>

    <script>
        function kprForm(price, downPayment, years, tiers) {
            const formatter = new Intl.NumberFormat('id-ID', { useGrouping: true });
            const digits = value => String(value).replace(/\D/g, '');
            return {
                price, downPayment, years,
                tiers: tiers.map((tier, id) => ({ ...tier, id })),
                nextId: tiers.length,
                showMonths: false,
                jumpMonth: '',
                manualCopy: false,
                message: '',
                formatMoney(value) {
                    const amount = digits(value).slice(0, 14);
                    return amount ? formatter.format(Number(amount)) : '';
                },
                get downPercent() {
                    const price = Number(digits(this.price));
                    return price ? Number((Number(digits(this.downPayment)) / price * 100).toFixed(2)) : 0;
                },
                setPercent(value) {
                    const percent = Math.max(0, Math.min(99.99, Number(value)));
                    this.downPayment = formatter.format(Math.round(Number(digits(this.price)) * percent / 100));
                },
                get nextTierYear() {
                    return Math.max(1, ...this.tiers.map(tier => Number(tier.start_year))) + 1;
                },
                addTier() {
                    this.tiers.push({ id: this.nextId++, start_year: this.nextTierYear, rate: '' });
                },
                jumpToMonth() {
                    this.showMonths = true;
                    this.$nextTick(() => {
                        const row = document.getElementById('kpr-month-' + this.jumpMonth);
                        row?.scrollIntoView({ block: 'center' });
                        row?.focus({ preventScroll: true });
                    });
                },
                async copyResult() {
                    try {
                        await navigator.clipboard.writeText(this.$refs.summary.value);
                        this.message = 'Hasil simulasi disalin.';
                    } catch {
                        this.manualCopy = true;
                        this.$nextTick(() => this.$refs.summary.select());
                        this.message = 'Pilih dan salin teks hasil simulasi.';
                    }
                },
                async shareResult() {
                    if (!navigator.share) return this.copyResult();
                    try {
                        await navigator.share({ title: 'Simulasi KPR', text: this.$refs.summary.value });
                    } catch (error) {
                        if (error.name !== 'AbortError') await this.copyResult();
                    }
                },
            };
        }
    </script>
</x-layout>
