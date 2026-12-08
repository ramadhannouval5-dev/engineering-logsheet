@props(['rows'])
@if($rows->total())
<div class="pagination">
    <span>{{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} data</span>
    @if($rows->hasPages())
    <nav aria-label="Halaman tabel">
        @if($rows->previousPageUrl())<a class="button secondary small" href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
        @if($rows->nextPageUrl())<a class="button secondary small" href="{{ $rows->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
    @endif
</div>
@endif
