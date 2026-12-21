@props(['p'])
@if ($p->total() > 0)
    <div class="ff-pager">
        <span class="hitung" role="status" aria-live="polite">Menampilkan {{ number_format($p->firstItem(), 0, ',', '.') }}–{{ number_format($p->lastItem(), 0, ',', '.') }} dari {{ number_format($p->total(), 0, ',', '.') }}</span>
        @if ($p->hasPages())
            <div class="tombol">
                @if ($p->onFirstPage()) <span class="btn-garis mati" aria-disabled="true">Sebelumnya</span>
                @else <a href="{{ $p->previousPageUrl() }}" class="btn-garis" rel="prev">Sebelumnya</a> @endif
                @if ($p->hasMorePages()) <a href="{{ $p->nextPageUrl() }}" class="btn-garis" rel="next">Berikutnya</a>
                @else <span class="btn-garis mati" aria-disabled="true">Berikutnya</span> @endif
            </div>
        @endif
    </div>
@endif
