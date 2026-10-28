@props(['name', 'label', 'type' => 'text', 'value' => ''])
<div class="field">
    <label for="{{ $attributes->get('id', $name) }}">
        {{ $label }}
        @if ($attributes->has('required'))
            <span
                class="required-marker"
                aria-hidden="true"
            >*</span>
        @elseif ($attributes->has('x-bind:required'))
            <span
                class="required-marker"
                aria-hidden="true"
                x-show="{{ $attributes->get('x-bind:required') }}"
                x-cloak
            >*</span>
        @endif
    </label>
    @if ($type === 'password')
        <div
            class="password-field"
            x-data="{ visible: false }"
        >
            <input
                id="{{ $attributes->get('id', $name) }}"
                name="{{ $name }}"
                type="password"
                :type="visible ? 'text' : 'password'"
                {{ $attributes->except('id') }}
            >
            <button
                type="button"
                class="password-toggle"
                @click="visible = !visible"
                :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'"
                :aria-pressed="visible"
            >
                <span x-show="!visible"><x-icon name="eye" /></span>
                <span
                    x-show="visible"
                    x-cloak
                ><x-icon name="eye-off" /></span>
            </button>
        </div>
    @else
        <input
            id="{{ $attributes->get('id', $name) }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            {{ $attributes->except('id') }}
        >
    @endif
    @error($name)
        <small class="orange">{{ $message }}</small>
    @enderror
</div>
