@props(['properties'])

@once
    <style>
        @media (min-width: 768px) {
            .responsive-listing-table {
                overflow-x: auto;
            }

            .responsive-listing-table table {
                min-width: 1200px;
                table-layout: auto;
            }

            .responsive-listing-table th:first-child,
            .responsive-listing-table .listing-summary {
                min-width: 380px;
                width: 40%;
            }

            .responsive-listing-table .table-property {
                max-width: none;
                align-items: flex-start;
            }

            .responsive-listing-table .table-property > div {
                flex: 1;
                min-width: 280px;
            }

            .responsive-listing-table .table-property strong {
                display: block;
                white-space: normal;
                overflow-wrap: break-word;
            }

            .responsive-listing-table td:nth-child(2),
            .responsive-listing-table .listing-price,
            .responsive-listing-table td:nth-child(5) {
                white-space: nowrap;
            }

            .responsive-listing-table .listing-status {
                min-width: 125px;
            }

            .responsive-listing-table .listing-status > a {
                display: block;
                margin-top: 8px;
            }

            .responsive-listing-table .listing-review {
                min-width: 145px;
            }
        }
    </style>
@endonce


<div class="table-scroll responsive-listing-table">
    <table>
        <thead>
            <tr>
                <th>Properti</th>
                <th>Kode / tipe</th>
                <th>Harga</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($properties as $property)
                @php
                    $isPublic = $property->approval_status === 'approved'
                        && in_array($property->status, ['active', 'sold', 'rented']);
                    $detailUrl = auth()->user()->role === 'admin' && !$isPublic
                        ? route('admin.properties.preview', $property)
                        : route('properties.show', $property);
                @endphp
                <tr>
                    <td class="listing-summary">
                        <div class="table-property"><img
                                src="{{ $property->cover_url }}"
                                alt=""
                            >
                            <div><strong>{{ $property->title }}</strong><small>{{ $property->agent->name }}
                                    · {{ $property->area }}</small>
                                <x-listing-view-count :property="$property" />
                            </div>
                        </div>
                    </td>
                    <td data-label="Kode / tipe">
                        {{ $property->listing_code }}<small>{{ $property->property_type }} ·
                            {{ $property->transaction_label }}</small></td>
                    <td
                        data-label="Harga"
                        class="listing-price"
                    >{{ $property->price_label }}</td>
                    <td
                        data-label="Status"
                        class="listing-status"
                    ><x-badge :tone="$property->status === 'active' ? 'orange' : 'default'">{{ $property->status_label }}</x-badge>
                        @if ($property->approval_note)
                            <small>{{ $property->approval_note }}</small>
                        @endif
                        <a
                            class="orange"
                            href="{{ $detailUrl }}"
                        >Lihat detail →</a>
                    </td>
                    <td data-label="Tanggal">{{ $property->created_at->format('d/m/Y') }}</td>
                    <td
                        class="listing-review"
                        data-label="Aksi"
                    >
                        @if (auth()->user()->role !== 'admin' && auth()->user()->can('update', $property))
                            <div class="table-actions"><a
                                    class="orange"
                                    href="{{ url('/' . auth()->user()->role . '/properties/' . $property->slug . '/edit') }}"
                                >Edit</a>
                                <form
                                    method="POST"
                                    action="{{ url('/' . auth()->user()->role . '/properties/' . $property->slug) }}"
                                    onsubmit="return confirm('Hapus listing ini beserta fotonya?')"
                                >@csrf @method('DELETE')<button class="danger">Hapus</button></form>
                            </div>
                        @endif
                        <x-listing-share :property="$property" />
                    </td>
            </tr>@empty<tr>
                    <td colspan="6"><x-empty-state title="Belum ada listing" /></td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
