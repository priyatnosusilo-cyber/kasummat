@php
    $rute = ['jurnal' => 'akuntansi.jurnal', 'buku-besar' => 'akuntansi.buku-besar', 'neraca-saldo' => 'akuntansi.neraca-saldo', 'posisi' => 'akuntansi.posisi', 'perubahan' => 'akuntansi.perubahan'][$laporan];
    $kuery = ['dari' => $awal->toDateString(), 'sampai' => $akhir->toDateString()] + (isset($kode) ? ['akun' => $kode] : []);
    $hanyaTanggal = $laporan === 'posisi';
@endphp
<form method="GET" action="{{ route($rute) }}" class="ff-aksi">
    @unless ($hanyaTanggal)
        <label for="dari" class="sr-only">Dari tanggal</label>
        <input id="dari" class="input" type="date" name="dari" value="{{ $awal->toDateString() }}" title="Dari tanggal" style="width:150px">
    @endunless
    <label for="sampai" class="sr-only">{{ $hanyaTanggal ? 'Per tanggal' : 'Sampai tanggal' }}</label>
    <input id="sampai" class="input" type="date" name="sampai" value="{{ $akhir->toDateString() }}" title="{{ $hanyaTanggal ? 'Per tanggal' : 'Sampai tanggal' }}" style="width:150px">
    @if ($laporan === 'buku-besar')
        <label for="akun" class="sr-only">Akun</label>
        <select id="akun" class="input" name="akun" style="width:260px">
            <option value="semua" @selected($kode === 'semua')>Semua akun</option>
            @foreach ($daftarAkun as $kd => $a)
                <option value="{{ $kd }}" @selected($kode === $kd)>{{ $kd }} · {{ $a['nama'] }}</option>
            @endforeach
        </select>
    @endif
    <button class="btn-garis" type="submit">Tampilkan</button>
</form>
<div class="ff-aksi ff-spacer">
    <a class="btn-garis" href="{{ route('akuntansi.ekspor', ['format' => 'pdf', 'laporan' => $laporan] + $kuery) }}">Unduh PDF</a>
    <a class="btn-garis" href="{{ route('akuntansi.ekspor', ['format' => 'xlsx', 'laporan' => 'semua'] + $kuery) }}" title="Satu berkas berisi kelima laporan">Unduh Excel</a>
</div>
