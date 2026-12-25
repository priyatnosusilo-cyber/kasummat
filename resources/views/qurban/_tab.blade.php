{{-- Pindah antara daftar penabung dan arsip tanda terima setoran. --}}
<nav class="ff-aksi" aria-label="Tabungan qurban" style="padding:12px var(--pad) 0;flex-wrap:wrap">
    <a href="{{ route('qurban.daftar') }}" class="{{ $tab === 'penabung' ? 'btn' : 'btn-garis' }}" @if ($tab === 'penabung') aria-current="page" @endif>Penabung</a>
    <a href="{{ route('qurban.tanda-terima.daftar') }}" class="{{ $tab === 'tanda-terima' ? 'btn' : 'btn-garis' }}" @if ($tab === 'tanda-terima') aria-current="page" @endif>Tanda terima</a>
</nav>
