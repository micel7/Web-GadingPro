@props(['name', 'label', 'options' => [], 'value' => '', 'placeholder' => null])<label class="field">
    <span>{{ $label }} @if ($attributes->has('required'))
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
    </span><select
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
