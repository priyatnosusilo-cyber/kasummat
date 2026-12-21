{{-- Pindah antar laporan akuntansi dengan periode yang sedang dipilih. --}}
@php
    $tautan = [
        'jurnal' => ['akuntansi.jurnal', 'Jurnal umum'],
        'buku-besar' => ['akuntansi.buku-besar', 'Buku besar'],
        'neraca-saldo' => ['akuntansi.neraca-saldo', 'Neraca saldo'],
        'posisi' => ['akuntansi.posisi', 'Posisi keuangan'],
        'perubahan' => ['akuntansi.perubahan', 'Perubahan aset neto'],
    ];
    $kuery = ['dari' => $awal->toDateString(), 'sampai' => $akhir->toDateString()];
@endphp
<nav class="ff-aksi" aria-label="Laporan akuntansi" style="padding:12px var(--pad);flex-wrap:wrap">
    @foreach ($tautan as $kunci => [$rute, $nama])
        <a href="{{ route($rute, $kuery) }}" class="{{ $kunci === $laporan ? 'btn' : 'btn-garis' }}" @if ($kunci === $laporan) aria-current="page" @endif>{{ $nama }}</a>
    @endforeach
</nav>
