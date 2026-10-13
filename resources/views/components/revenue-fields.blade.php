@props(['revenue' => null, 'agents'])
<div class="form-grid"><x-select
        name="agent_id"
        label="Agent"
        :options="$agents"
        :value="$revenue?->agent_id"
        required
    /><x-select
        name="status"
        label="Status transaksi"
        :options="['proses' => 'Proses', 'selesai' => 'Selesai', 'batal' => 'Batal']"
        :value="$revenue?->status ?? 'proses'"
        required
    /><x-select
        name="transaction_type"
        label="Tipe transaksi"
        :options="['sell' => 'Jual', 'rent' => 'Sewa']"
        :value="$revenue?->transaction_type ?? 'sell'"
        required
    /><x-select
        name="property_type"
        label="Jenis properti"
        :options="array_combine(\App\Models\Property::TYPES, \App\Models\Property::TYPES)"
        :value="$revenue?->property_type"
        required
    /><x-input
        name="address"
        label="Alamat"
        :value="$revenue?->address"
        required
    /><x-input
        name="deal_price"
        label="Harga deal (Rp)"
        type="number"
        min="1"
        step="0.01"
        :value="$revenue?->deal_price"
        required
    /><x-input
        name="contract_date"
        label="Tanggal akad (wajib untuk selesai)"
        type="date"
        :value="$revenue?->contract_date?->format('Y-m-d')"
    /><x-input
        name="rental_months"
        label="Masa sewa (bulan, wajib untuk sewa)"
        type="number"
        min="1"
        :value="$revenue?->rental_months"
    /><x-input
        name="fee_percent"
        label="Fee (%)"
        type="number"
        min="0"
        max="100"
        step="0.01"
        :value="$revenue?->fee_percent ?? 0"
        required
    /><x-input
        name="fee_amount"
        label="Nominal fee (Rp)"
        type="number"
        min="0"
        step="0.01"
        :value="$revenue?->fee_amount ?? 0"
        required
    /></div>
