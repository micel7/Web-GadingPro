@props(['province' => '', 'city' => '', 'area' => ''])
<div
    class="location-picker"
    x-data="locationPicker(@js(old('province', $province)), @js(old('city', $city)), @js(old('area', $area)))"
>
    <div class="two-columns">
        @foreach (['province' => 'Provinsi', 'city' => 'Kota / Kabupaten', 'area' => 'Kecamatan'] as $field => $label)
            <div class="location-field"><label class="field"><span>{{ $label }} <span
                            class="required-marker"
                            aria-hidden="true"
                        >*</span></span><input
                        name="{{ $field }}"
                        x-model="{{ $field }}"
                        @input.debounce.250ms="search('{{ $field }}')"
                        @keydown.escape="close()"
                        autocomplete="off"
                        required
                        placeholder="Ketik nama {{ strtolower($label) }}"
                        role="combobox"
                        :aria-expanded="open === '{{ $field }}'"
                        aria-controls="location-results-{{ $field }}"
                    ></label>
                <ul
                    id="location-results-{{ $field }}"
                    class="location-results"
                    role="listbox"
                    x-show="open === '{{ $field }}'"
                    x-cloak
                    @click.outside="close()"
                ><template
                        x-for="row in results"
                        :key="row.province + '|' + row.city + '|' + row.area"
                    >
                        <li><button
                                type="button"
                                role="option"
                                @click="choose(row,'{{ $field }}')"
                            ><strong x-text="row['{{ $field }}']"></strong><small
                                    x-text="[row.city,row.province].filter(Boolean).join(', ')"
                                ></small></button></li>
                    </template>
                    <li x-show="!loading && results.length===0">Tidak ada hasil. Periksa ejaan atau
                        masukkan lokasi lengkap.</li>
                    <li x-show="loading">Mencari lokasi...</li>
                </ul>
                @error($field)
                    <small class="orange">{{ $message }}</small>
                @enderror
            </div>
        @endforeach
    </div>
    <p
        class="muted location-message"
        x-show="error"
        x-text="error"
    ></p>
</div>
