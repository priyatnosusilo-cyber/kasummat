@extends('layouts.app')
@section('judul', 'Laporan zakat fitrah')
@section('subjudul')
<span class="kal-judul-m">Zakat fitrah · {{ $tahun }}</span>
@endsection
@section('kembali', route('zakat.daftar'))
@section('kembali_teks', 'Zakat fitrah')
@section('kelas_isi', 'penuh')

@section('kpi')
<div class="ff-kpi-band" style="--n: 4">
    <x-kpi label="Penerimaan" :nilai="\App\Support\Rupiah::format($penerimaan)" :catatan="$jiwa.' jiwa'" />
    <x-kpi label="Setoran" :nilai="\App\Support\Rupiah::format($setoran)" catatan="Tahun {{ $tahun }}" />
    <x-kpi label="Saldo saat ini" :nilai="\App\Support\Rupiah::format($saldo)" catatan="Semua tahun" />
    <x-kpi label="Mandat" :nilai="$nomorMandat ?: '—'" catatan="Penyalur" />
</div>
@endsection

@section('isi')
<div style="padding:0 var(--pad);margin-top:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <form method="GET" action="{{ route('zakat.laporan') }}" style="display:flex;gap:8px;align-items:center">
        <label for="tahun" class="sr-only">Tahun</label>
        <input id="tahun" class="input" type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" style="width:120px" onchange="this.form.submit()">
    </form>
    <button type="button" class="btn-garis" onclick="window.print()" style="min-height:44px">Cetak laporan</button>
</div>

<div class="ff-seksi" style="margin-top:14px"><h2>Rincian {{ $namaLembaga }}@if (\App\Support\SubLembaga::nama('zakat')) · {{ \App\Support\SubLembaga::nama('zakat') }}@endif</h2><span class="meta">{{ $daftar->count() }} catatan</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada catatan zakat di tahun ini" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="num">Nilai</th></tr></thead>
        <tbody>
        @foreach ($daftar as $z)
            <tr>
                <td class="mono">{{ $z->tanggal->format('d/m/Y') }}</td>
                <td>{{ $z->jenis === 'penerimaan' ? 'Penerimaan' : 'Setoran' }}</td>
                <td class="c-utama">{{ $z->jenis === 'penerimaan' ? $z->muzakki.' · '.$z->jumlah_jiwa.' jiwa' : 'Ke '.$z->penyalur }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($z->nilai) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
