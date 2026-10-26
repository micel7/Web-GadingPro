<x-layout
    title="Leads pengunjung"
    dashboard
>
    <div class="section-heading">
        <div>
            <p class="eyebrow">INBOX AGENT</p>
            <h1>Leads pengunjung.</h1>
            <p>{{ $unread }} kunjungan belum dibaca</p>
        </div>
        @if ($unread > 0)
            <form
                method="POST"
                action="{{ route('agent.leads.read-all') }}"
            >
                @csrf
                <input
                    type="hidden"
                    name="last_id"
                    value="{{ $lastId }}"
                >
                <x-button>Tandai semua dibaca</x-button>
            </form>
        @endif
    </div>
    <p class="muted">Pembeli/customer dan agent eksternal yang login dan membuka detail listing Anda tercatat di sini. Setiap
        kunjungan ditampilkan dengan waktunya; kunjungan bukan permintaan untuk dihubungi.</p>
    <div class="listing-scope-tabs">
        <a
            href="{{ route('agent.leads.index') }}"
            class="{{ request('filter') !== 'unread' ? 'active' : '' }}"
        >Semua leads</a>
        <a
            href="{{ route('agent.leads.index', ['filter' => 'unread']) }}"
            class="{{ request('filter') === 'unread' ? 'active' : '' }}"
        >Belum dibaca ({{ $unread }})</a>
    </div>
    <div class="form-stack">
        @forelse ($leads as $lead)
            <article class="panel form-stack">
                <div>
                    @if (!$lead->agent_read_at)
                        <span class="badge badge-orange">Baru</span>
                    @endif
                    <h2>{{ $lead->customer->name }}</h2>
                    <p>{{ $lead->customer->email }}</p>
                    @if ($lead->customer->phone)
                        <p>WhatsApp: {{ $lead->customer->phone }}</p>
                    @endif
                </div>
                <p>Membuka <strong>{{ $lead->property->title }}</strong></p>
                <p>{{ $lead->property->listing_code }}</p>
                <time
                    datetime="{{ $lead->viewed_at->toIso8601String() }}">{{ $lead->viewed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                    WIB</time>
                <div class="table-actions">
                    <a href="{{ route('agent.properties.edit', $lead->property) }}">Lihat listing
                        →</a>
                    @if ($lead->customer->whatsapp_url)
                        <a
                            href="{{ $lead->customer->whatsapp_url }}"
                            target="_blank"
                            rel="noopener"
                        >Hubungi via WhatsApp ↗</a>
                    @endif
                    @if (!$lead->agent_read_at)
                        <form
                            method="POST"
                            action="{{ route('agent.leads.read', $lead) }}"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="orange"
                            >Tandai dibaca</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <x-empty-state
                title="Belum ada leads"
                description="Kunjungan customer ke listing Anda akan muncul di sini."
            />
        @endforelse
    </div>
    <x-pagination :items="$leads" />
</x-layout>
