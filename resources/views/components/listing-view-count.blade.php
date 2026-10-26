@props(['property'])
@php
    $viewCount = (int) ($property->views_count ?? $property->views()->count());
@endphp
<span
    class="listing-view-count"
    aria-label="{{ number_format($viewCount, 0, ',', '.') }} kali dilihat"
>
    <x-icon name="eye" />
    <span>{{ number_format($viewCount, 0, ',', '.') }} kali dilihat</span>
</span>
