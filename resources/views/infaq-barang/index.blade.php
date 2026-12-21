@extends('layouts.app')
@section('judul', 'Infaq barang')
@section('subjudul')
<span class="kal-judul-m">Keuangan · infaq berupa barang</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi" role="group" aria-label="Filter status">
        <a href="{{ route('infaq-barang.daftar') }}" class="{{ $status === null ? 'btn' : 'btn-garis' }}">Semua ({{ $total }})</a>
        @foreach (\App\Models\InfaqBarang::STATUS as $kunci => $label)
            <a href="{{ route('infaq-barang.daftar', ['status' => $kunci]) }}" class="{{ $status === $kunci ? 'btn' : 'btn-garis' }}">{{ $label }} ({{ $jumlahPerStatus[$kunci] ?? 0 }})</a>
        @endforeach
    </div>
@endsection

@section('kpi')
<div class="ff-kpi-band" style="--n: 3">
    <x-kpi label="Jenis barang" :nilai="(string) $total" catatan="Infaq barang tercatat" />
    <x-kpi label="Belum dipakai" :nilai="(string) ($jumlahPerStatus['diterima'] ?? 0)" catatan="Masih tersimpan" />
    <x-kpi label="Perkiraan nilai" :nilai="\App\Support\Rupiah::format($totalNilai)" catatan="Hanya perkiraan, bukan kas" />
</div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@if ($bisaCatat)
    <div class="ff-seksi" style="margin-top:14px"><h2>Catat infaq barang</h2></div>
    <form method="POST" action="{{ route('infaq-barang.simpan') }}" enctype="multipart/form-data">
        @csrf
        @include('infaq-barang._form', ['infaq' => new \App\Models\InfaqBarang(), 'awalan' => 'ib'])
        <div style="padding:0 var(--pad);margin-top:12px"><button class="btn" type="submit" style="min-height:48px">Simpan infaq barang</button></div>
    </form>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Daftar infaq barang</h2><span class="meta">{{ $daftar->count() }} catatan · terbaru di atas</span></div>
@if ($daftar->isEmpty())
    <x-kosong :apa="$status === null ? 'Belum ada infaq barang' : 'Tidak ada infaq barang dengan status ini'" lalu="{{ $bisaCatat && $status === null ? 'Catat infaq barang pertama di atas' : '' }}" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Barang</th><th class="c-hidden">Donatur</th><th class="c-hidden">Untuk apa</th><th class="num">Sisa</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $i)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $i->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama"><div class="nama potong">{{ $i->nama_barang }}</div><div class="c-sub">{{ number_format($i->jumlah, 0, ',', '.') }} {{ $i->satuan }}</div></td>
                <td class="c-hidden">{{ $i->anonim ? 'Hamba Allah' : ($i->donatur ?? '—') }}</td>
                <td class="c-hidden">{{ $i->peruntukan ?? '—' }}</td>
                <td class="num c-kanan">{{ number_format($i->sisa(), 0, ',', '.') }} {{ $i->satuan }}</td>
                <td>{{ $i->labelStatus() }}</td>
                <td class="c-aksi"><a href="{{ route('infaq-barang.lihat', $i) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Rincian</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
