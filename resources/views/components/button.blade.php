@props(['href' => null, 'variant' => 'primary'])
@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->class(['button', 'button-' . $variant]) }}
>{{ $slot }}</a>@else<button
        {{ $attributes->class(['button', 'button-' . $variant]) }}>{{ $slot }}</button>
@endif
