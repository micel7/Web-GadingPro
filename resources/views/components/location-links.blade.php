<nav aria-label="Rumah berdasarkan wilayah" class="section">
    <h2>Rumah di Surabaya</h2>
    <ul>
        @foreach (array_keys(\App\Services\PropertyLocations::REGIONS) as $region)
            <li>
                <a href="{{ route('properties.location', ['jual', $region]) }}">Rumah dijual di {{ ucwords(str_replace('-', ' ', $region)) }}</a>
                · <a href="{{ route('properties.location', ['sewa', $region]) }}">Disewa</a>
            </li>
        @endforeach
    </ul>
</nav>
