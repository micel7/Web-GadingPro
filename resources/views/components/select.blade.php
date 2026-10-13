@props(['name', 'label', 'options' => [], 'value' => '', 'placeholder' => null])<label class="field">
    <span>{{ $label }}</span><select
        name="{{ $name }}"
        {{ $attributes }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
            @endif @foreach ($options as $key => $text)
                <option
                    value="{{ $key }}"
                    @selected((string) old($name, $value) === (string) $key)
                >{{ $text }}</option>
            @endforeach
    </select></label>
