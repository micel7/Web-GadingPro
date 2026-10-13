<form
    class="hero-search"
    method="GET"
    action="{{ route('properties.index') }}"
    x-data="{ transaction: 'sell' }"
>
    <div class="search-tabs"><button
            type="button"
            @click="transaction='sell'"
            :class="{ 'selected': transaction === 'sell' }"
        >Beli properti</button><button
            type="button"
            @click="transaction='rent'"
            :class="{ 'selected': transaction === 'rent' }"
        >Sewa properti</button><span>Temukan tempat yang terasa seperti rumah.</span></div><input
        type="hidden"
        name="transaction_type"
        :value="transaction"
    >
    <div class="search-fields"><label class="field"><span>KATA KUNCI</span><input
                name="keyword"
                placeholder="Nama properti atau kode listing"
            ></label><label class="field"><span>LOKASI</span><input
                name="location"
                placeholder="Surabaya & sekitarnya"
            ></label><x-select
            name="property_type"
            label="TIPE PROPERTI"
            :options="array_combine(\App\Models\Property::TYPES, \App\Models\Property::TYPES)"
            placeholder="Semua tipe"
        /><x-select
            name="max_price"
            label="ANGGARAN MAKSIMAL"
            :options="[
                100000000 => 'Rp 100 juta',
                1000000000 => 'Rp 1 miliar',
                3000000000 => 'Rp 3 miliar',
                5000000000 => 'Rp 5 miliar',
            ]"
            placeholder="Semua harga"
        /><x-button>Cari Properti <span>↗</span></x-button></div>
</form>
