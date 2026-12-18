@props(['items'])
@if ($items->hasPages())
    <nav class="ws-pager" aria-label="Halaman hasil">
        <span>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }}</span>
        <div class="ws-actions">
            @if ($items->previousPageUrl())
                <x-ui.button icon="chevron-left" :href="$items->previousPageUrl()" aria-label="Halaman sebelumnya" rel="prev" />
            @endif
            <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
            @if ($items->nextPageUrl())
                <x-ui.button icon="chevron-right" :href="$items->nextPageUrl()" aria-label="Halaman berikutnya" rel="next" />
            @endif
        </div>
    </nav>
@endif
