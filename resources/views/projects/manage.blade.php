<x-layout
    title="Kelola Proyek Primary"
    dashboard
>
    <div class="section-heading">
        <h1>Proyek Primary.</h1><x-button :href="route('admin.projects.create')">+ Tambah proyek</x-button>
    </div>
    <section class="panel">
        <div class="table-scroll">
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
                            <td>{{ $project->title }}<small>{{ $project->developer }}</small></td>
                            <td>{{ $project->city }}</td>
                            <td>{{ $project->price_label }}</td>
                            <td>{{ $project->status === 'published' ? 'Dipublikasikan' : 'Draft' }}
                            </td>
                            <td><a href="{{ route('admin.projects.edit', $project) }}">Edit</a>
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
