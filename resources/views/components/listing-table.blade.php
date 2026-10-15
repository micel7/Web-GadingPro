@props(['properties'])

<div class="table-scroll responsive-listing-table">
    <table>
        <thead>
            <tr>
                <th>Properti</th>
                <th>Kode / tipe</th>
                <th>Harga</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>{{ auth()->user()->role === 'admin' ? 'View / Persetujuan' : 'Aksi' }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($properties as $property)
                <tr>
                    <td class="listing-summary">
                        <div class="table-property"><img
                                src="{{ $property->cover_url }}"
                                alt=""
                            >
                            <div><strong>{{ $property->title }}</strong><small>{{ $property->agent->name }}
                                    · {{ $property->area }}</small></div>
                        </div>
                    </td>
                    <td data-label="Kode / tipe">{{ $property->listing_code }}<small>{{ $property->property_type }} ·
                            {{ $property->transaction_label }}</small></td>
                    <td data-label="Harga" class="listing-price">{{ $property->price_label }}</td>
                    <td data-label="Status" class="listing-status"><x-badge
                            :tone="$property->status === 'active' ? 'orange' : 'default'">{{ $property->status_label }}</x-badge><small>{{ ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$property->approval_status] }}</small>
                        @if ($property->approval_note)
                            <small>{{ $property->approval_note }}</small>
                        @else
                            <a
                                class="orange"
                                href="{{ route('properties.show', $property) }}"
                            >Lihat detail →</a>
                        @endif
                    </td>
                    <td data-label="Tanggal">{{ $property->created_at->format('d/m/Y') }}</td>
                    <td class="listing-review" data-label="{{ auth()->user()->role === 'admin' ? 'View / Persetujuan' : 'Aksi' }}">
                        @if (auth()->user()->role === 'admin')
                            <a
                                class="orange"
                                href="{{ route('admin.properties.views', $property) }}"
                            >{{ $property->views_count ?? 0 }} view ↗</a><br><a
                                href="{{ route('admin.properties.preview', $property) }}"
                            >Tinjau listing ↗</a>
                            <form
                                method="POST"
                                action="{{ route('admin.properties.review', $property) }}"
                                class="form-stack"
                            >@csrf<input
                                    name="approval_note"
                                    aria-label="Catatan review {{ $property->listing_code }}"
                                    placeholder="Catatan review"
                                    maxlength="2000"
                                >
                                <div class="table-actions"><button
                                        name="approval_status"
                                        value="approved"
                                        class="orange"
                                    >Setujui</button><button
                                        name="approval_status"
                                        value="rejected"
                                        class="danger"
                                    >Tolak</button></div>
                            </form>
                        @elseif(auth()->user()->can('update', $property))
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
                        @else
                            <a
                                class="orange"
                                href="{{ route('properties.show', $property) }}"
                            >Lihat detail →</a>
                        @endif
                    </td>
            </tr>@empty<tr>
                    <td colspan="6"><x-empty-state title="Belum ada listing" /></td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
