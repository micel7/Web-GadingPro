@props(['name', 'label', 'type' => 'text', 'value' => ''])<label class="field">
    <span>{{ $label }}</span><input
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        {{ $attributes }}
    >
    @error($name)
        <small class="orange">{{ $message }}</small>
    @enderror
</label>
