@extends('layouts.auth')
@section('judul', 'Cek tanda terima qurban')
@section('judul_form', 'Tanda terima sah')
@section('sub_form', 'Pemeriksaan keaslian tanda terima setoran tabungan qurban dari '.$namaLembaga.'.')

@section('isi')
<table class="tabel" style="margin-top:12px">
    <tbody>
        <tr><td class="c-utama">Nomor</td><td class="mono">{{ $b['nomor'] }}</td></tr>
        <tr><td class="c-utama">Tanggal setor</td><td>{{ $b['t']->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="c-utama">Jumlah</td><td>{{ \App\Support\Rupiah::format($b['t']->nilai) }}</td></tr>
        <tr><td class="c-utama">Status</td><td>Tercatat sebagai titipan tabungan qurban</td></tr>
    </tbody>
</table>
<p style="margin:14px 0 0"><a href="{{ $urlUnduh }}" target="_blank" rel="noopener" class="btn" style="min-height:48px;display:inline-flex;align-items:center">Buka PDF tanda terima</a></p>
@endsection
