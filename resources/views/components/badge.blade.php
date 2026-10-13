@props(['tone' => 'default'])<span
    {{ $attributes->class(['badge', 'badge-' . $tone]) }}>{{ $slot }}</span>
