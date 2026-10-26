<div
    class="field location-field"
    x-data="locationFilter(@js(route('locations.search')), @js((string) request('location', '')))"
    x-id="['location-options']"
    @click.outside="close()"
>
    <label :for="$id('location-options') + '-input'">Lokasi</label>
    <input
        :id="$id('location-options') + '-input'"
        x-ref="input"
        type="text"
        name="location"
        value="{{ request('location') }}"
        x-model="query"
        autocomplete="off"
        maxlength="100"
        placeholder="Ketik kecamatan, kota, atau kawasan"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="open"
        :aria-controls="$id('location-options')"
        :aria-activedescendant="open && active >= 0 ? $id('location-options') + '-' + active : null"
        @input="invalidate()"
        @input.debounce.200ms="search()"
        @focus="if(query.trim()) search()"
        @keydown.arrow-down.prevent="move(1)"
        @keydown.arrow-up.prevent="move(-1)"
        @keydown.enter="if(open && active >= 0) { $event.preventDefault(); choose(results[active]); }"
        @keydown.escape.stop="close()"
    >
    <small
        x-show="loading"
        x-cloak
        role="status"
    >Mencari lokasi...</small>
    <ul
        class="location-results"
        :id="$id('location-options')"
        role="listbox"
        aria-label="Pilihan lokasi"
        x-show="open"
        x-cloak
    >
        <template
            x-for="(item, index) in results"
            :key="item.value + '|' + item.context"
        >
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :id="$id('location-options') + '-' + index"
                    :aria-selected="active === index"
                    :class="{ 'location-option-active': active === index }"
                    @click="choose(item)"
                ><strong x-text="item.value"></strong><small x-text="item.context"></small></button>
            </li>
        </template>
        <li
            x-show="!results.length && !error"
            role="presentation"
        >Tidak ada pilihan yang cocok. Kata ini tetap bisa digunakan untuk mencari.</li>
        <li
            x-show="error"
            role="presentation"
            x-text="error"
        ></li>
    </ul>
</div>
