@props([
    'title' => 'Belum ada properti',
    'description' => 'Coba sesuaikan filter atau kembali lagi nanti.',
])<div class="empty-state"><span>⌂</span>
    <h3>{{ $title }}</h3>
    <p>{{ $description }}</p>{{ $slot }}
</div>
