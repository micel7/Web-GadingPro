@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Halaman daftar agent">
        <p class="muted">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} agent</p>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px;">
            @if ($paginator->onFirstPage())
                <span class="button button-outline" aria-disabled="true">← Sebelumnya</span>
            @else
                <a class="button button-outline" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Sebelumnya</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span>{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="button button-primary" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="button button-outline" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="button button-outline" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya →</a>
            @else
                <span class="button button-outline" aria-disabled="true">Berikutnya →</span>
            @endif
        </div>
    </nav>
@endif
