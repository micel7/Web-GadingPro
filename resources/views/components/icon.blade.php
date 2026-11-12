@props(['name' => 'home'])
@php
    $paths = [
        'eye' =>
            '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' =>
            '<path d="m3 3 18 18M10 5a13 13 0 0 1 12 7 20 20 0 0 1-4 5M6 6a20 20 0 0 0-4 6s4 7 10 7a12 12 0 0 0 5-1M10 10a3 3 0 0 0 4 4"/>',
        'install' =>
            '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M12 6v9m-4-4 4 4 4-4m-5 7h2"/>',
        'review' =>
            '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="m8 12 3 3 5-6M9 6h6"/>',
        'revenue' =>
            '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M12 7v10m3-8h-4a2 2 0 0 0 0 4h2a2 2 0 0 1 0 4H9"/>',
        'calculator' =>
            '<rect x="5" y="2" width="14" height="20" rx="2"/><rect x="8" y="5" width="8" height="4" rx="1"/><path d="M8 13h1m6 0h1m-8 4h1m6 0h1"/>',
        'team' =>
            '<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m1-16a3 3 0 0 1 0 6m3 10v-3a6 6 0 0 0-2-4"/>',
        'website' =>
            '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a18 18 0 0 1 0 18 18 18 0 0 1 0-18"/>',
        'home' => '<path d="m3 10 9-7 9 7v10h-6v-7H9v7H3z"/>',
        'listing' =>
            '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2m4 0h2M8 11h2m4 0h2M10 21v-6h4v6"/>',
        'project' =>
            '<rect x="3" y="6" width="18" height="15" rx="2"/><path d="M3 10h18M7 6V3h5v3m-5 9v3m5-5v5m5-3v3"/>',
        'profile' => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-3a8 8 0 0 1 16 0v3"/>',
        'rent' => '<path d="m3 10 9-7 9 7v10h-6v-7H9v7H3z"/>',
        'add' => '<path d="M4 6h12M4 12h8M4 18h12m3-9v6m-3-3h6"/>',
        'search' => '<circle cx="10" cy="10" r="7"/><path d="m16 16 5 5"/>',
        'camera' => '<path d="M3 7h4l2-3h6l2 3h4v14H3z"/><circle cx="12" cy="13" r="4"/>',
        'logout' => '<path d="M9 3H3v18h6m6-14 5 5-5 5m-8-5h13"/>',
        'help' =>
            '<circle cx="12" cy="12" r="10"/><path d="M9 8a3 3 0 0 1 6 1c0 2-3 2-3 5m0 3h.01"/>',
    ];
@endphp
<svg
    viewBox="0 0 24 24"
    width="24"
    height="24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    {{ $attributes }}
>{!! $paths[$name] ?? $paths['home'] !!}</svg>
