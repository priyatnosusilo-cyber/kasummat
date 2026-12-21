@extends('layouts.app')
@section('judul', 'Buat kuitansi')
@section('subjudul')
<span class="kal-judul-m">Buku kas · Kuitansi untuk kas masuk yang sudah tercatat</span>
@endsection
@section('kembali', route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')]))
@section('kembali_teks', 'Buku kas')

@section('isi')
<div style="max-width:560px;margin-top:18px">
    <table class="tabel" style="margin-bottom:14px">
        <tbody>
            <tr><td>Tanggal</td><td>{{ $transaksi->tanggal->format('d/m/Y') }}</td></tr>
            <tr><td>Uraian</td><td>{{ $transaksi->uraian }}</td></tr>
            <tr><td>Akun</td><td>{{ $transaksi->akun->nama }}</td></tr>
            @if ($transaksi->unit)<tr><td>Pos</td><td>{{ $transaksi->unit->nama }}</td></tr>@endif
            @if ($transaksi->proyek)<tr><td>Proyek</td><td>{{ $transaksi->proyek->nama }}</td></tr>@endif
            <tr><td>Jumlah</td><td class="num"><b>{{ \App\Support\Rupiah::format($transaksi->jumlah) }}</b></td></tr>
        </tbody>
    </table>
    <p class="kal-catatan">Kuitansi memakai tanggal dan jumlah kas masuk ini. Kas tidak dicatat lagi, jadi saldo tidak berubah.</p>
    @error('transaksi')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror

    <form method="POST" action="{{ route('kas.kuitansi.simpan', $transaksi) }}" class="ff-daftar-form" style="display:grid;gap:14px">
        @csrf
        @include('kas._isi-kuitansi', ['jenisAwal' => 'infaq'])
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a href="{{ route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')]) }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
            <button class="btn" type="submit" style="min-height:48px">Terbitkan kuitansi</button>
        </div>
    </form>
</div>
@endsection
