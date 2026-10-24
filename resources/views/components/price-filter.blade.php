@props(['name', 'label', 'value' => ''])
@php
    $digits = preg_replace('/[^0-9]/', '', (string) $value);
    $formatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $digits);
@endphp
<label
    class="field"
    x-data="{ amount: @js($formatted) }"
>
    <span>{{ $label }}</span>
    <input
        type="text"
        inputmode="numeric"
        autocomplete="off"
        value="{{ $formatted }}"
        x-model="amount"
        @input="amount = $event.target.value.replace(/[^0-9]/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
        placeholder="100.000.000.000"
    >
    <input
        type="hidden"
        name="{{ $name }}"
        value="{{ $digits }}"
        :value="amount.replace(/[^0-9]/g, '')"
    >
</label>
