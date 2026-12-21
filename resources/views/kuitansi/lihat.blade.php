@extends('layouts.app')
@section('judul', 'Kuitansi')
@section('subjudul')
<span class="kal-judul-m">{{ $k->nomor }}</span>@if ($k->status !== 'aktif') <span class="kal-judul-h">Dibatalkan</span>@endif
@endsection
@section('kembali', route('kuitansi.daftar', ['tahun' => $k->tahun]))
@section('kembali_teks', 'Kuitansi')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<table class="tabel" style="margin-top:12px">
    <tbody>
        <tr><td class="c-utama">Nomor</td><td class="mono">{{ $k->nomor }}</td></tr>
        <tr><td class="c-utama">Tanggal</td><td>{{ $k->tanggal->translatedFormat('d F Y') }}</td></tr>
        @if ($k->unit)<tr><td class="c-utama">Sub lembaga</td><td>{{ $k->unit->nama }}</td></tr>@endif
        <tr><td class="c-utama">Donatur</td><td>{{ $k->anonim ? 'Hamba Allah (nama tidak dicetak)' : ($k->donatur ?? '—') }}</td></tr>
        <tr><td class="c-utama">Jumlah</td><td>{{ \App\Support\Rupiah::format($k->jumlah) }}</td></tr>
        <tr><td class="c-utama">Terbilang</td><td>{{ ucfirst($k->terbilang) }}</td></tr>
        <tr><td class="c-utama">Materai</td><td>{{ $k->bermaterai ? 'Ya' : 'Tidak' }}</td></tr>
        <tr><td class="c-utama">Status</td><td>{{ $k->status === 'aktif' ? 'Aktif' : 'Dibatalkan: '.$k->void_alasan }}</td></tr>
    </tbody>
</table>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0">
    <a href="{{ route('kuitansi.pdf', $k) }}" target="_blank" rel="noopener" class="btn" style="min-height:48px;display:inline-flex;align-items:center">Cetak / unduh PDF</a>
    <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Bagikan lewat WhatsApp</a>
</div>

<p class="kal-catatan">Tautan verifikasi untuk QR: <span class="mono">{{ $urlVerifikasi }}</span></p>

@if ($bisaBatalkan)
    <div class="ff-seksi" style="margin-top:24px"><h2>Batalkan kuitansi</h2></div>
    <form method="POST" action="{{ route('kuitansi.batalkan', $k) }}" style="display:grid;gap:10px;max-width:560px;margin-top:10px">
        @csrf
        <div class="ff-field"><label for="alasan">Alasan pembatalan</label><input id="alasan" class="input" name="alasan" required minlength="5" maxlength="255"></div>
        <p class="kal-catatan" style="margin:0">Kuitansi tidak dihapus. Pembatalan mencatat kas keluar sebesar nominal ini sebagai koreksi di buku kas.</p>
        <div><button class="btn-garis bahaya" type="submit" style="min-height:48px">Batalkan kuitansi</button></div>
    </form>
@endif
@endsection
