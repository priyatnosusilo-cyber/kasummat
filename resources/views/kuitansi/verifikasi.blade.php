@extends('layouts.auth')
@section('judul', 'Verifikasi kuitansi')
@section('judul_form', $k->status === 'aktif' ? 'Kuitansi sah' : 'Kuitansi dibatalkan')
@section('sub_form', 'Pemeriksaan keaslian kuitansi dari '.$namaLembaga.'.')

@section('isi')
<table class="tabel" style="margin-top:12px">
    <tbody>
        <tr><td class="c-utama">Nomor</td><td class="mono">{{ $k->nomor }}</td></tr>
        <tr><td class="c-utama">Tanggal</td><td>{{ $k->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="c-utama">Jumlah</td><td>{{ \App\Support\Rupiah::format($k->jumlah) }}</td></tr>
        @if ($k->unit)<tr><td class="c-utama">Sub lembaga</td><td>{{ $k->unit->nama }}</td></tr>@endif
        <tr><td class="c-utama">Jenis</td><td>{{ \App\Services\KuitansiService::JENIS[$k->jenis]['nama'] ?? $k->jenis }}</td></tr>
        <tr><td class="c-utama">Status</td><td>{{ $k->status === 'aktif' ? 'Sah, tercatat di buku kas' : 'Dibatalkan' }}</td></tr>
    </tbody>
</table>
<p style="margin:14px 0 0"><a href="{{ $urlUnduh }}" target="_blank" rel="noopener" class="btn" style="min-height:48px;display:inline-flex;align-items:center">Unduh PDF kuitansi</a></p>
@if ($k->status !== 'aktif')
    <p class="ff-galat" role="alert" style="margin:12px 0 0">Alasan pembatalan: {{ $k->void_alasan }}</p>
@endif
@endsection
