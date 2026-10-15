<x-layout
    title="Kelola Proyek Primary"
    dashboard
>
    <div class="section-heading">
        <h1>Proyek Primary.</h1><x-button :href="route('admin.projects.create')">+ Tambah proyek</x-button>
    </div>
    <section class="panel">
        <div class="table-scroll responsive-activity-table">
            <table>
                <thead>
                    <tr>
                        <th>Proyek</th>
                        <th>Kota</th>
                        <th>Harga mulai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $project)
                        <tr>
                            <td data-label="Proyek">{{ $project->title }}<small>{{ $project->developer }}</small></td>
                            <td data-label="Kota">{{ $project->city }}</td>
                            <td data-label="Harga mulai">{{ $project->price_label }}</td>
                            <td data-label="Status">{{ $project->status === 'published' ? 'Dipublikasikan' : 'Draft' }}
                            </td>
                            <td data-label="Aksi"><a href="{{ route('admin.projects.edit', $project) }}">Edit</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.projects.destroy', $project) }}"
                                >@csrf @method('DELETE')<button class="danger">Arsipkan</button>
                                </form>
                            </td>
                    </tr>@empty<tr>
                            <td colspan="5">Belum ada proyek primary.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><x-pagination :items="$projects" />
    </section>
</x-layout>
