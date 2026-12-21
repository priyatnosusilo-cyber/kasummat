@extends('layouts.app')
@section('judul', 'Data jamaah')
@section('subjudul')
<span class="kal-judul-m">Organisasi · daftar jamaah</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('data-jamaah.daftar') }}" class="ff-aksi">
        <label for="cari" class="sr-only">Cari nama</label>
        <input id="cari" class="input" name="cari" value="{{ $cari }}" placeholder="Cari nama" style="width:240px">
        <button class="btn-garis" type="submit">Cari</button>
    </form>
    @if ($bisaUbah)
        <div class="ff-aksi ff-spacer"><a href="{{ route('impor') }}#impor-jamaah" class="btn-garis">Impor dari Excel</a></div>
    @endif
@endsection

@section('isi')
{{-- Form tambah diletakkan di atas daftar agar langsung terlihat tanpa menggulir (terutama di HP). --}}
@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:14px"><h2>Tambah jamaah</h2></div>
    <form method="POST" action="{{ route('data-jamaah.simpan') }}" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));align-items:end;padding:0 var(--pad);margin-top:10px;max-width:800px">
        @csrf
        <div class="ff-field"><label for="jn">Nama</label><input id="jn" class="input" name="nama" required maxlength="120" autocomplete="off"></div>
        <div class="ff-field"><label for="jk">Kontak (opsional)</label><input id="jk" class="input" name="kontak" maxlength="60" inputmode="tel"></div>
        <div class="ff-field"><label for="ja">Alamat RT/RW (opsional)</label><input id="ja" class="input" name="alamat" maxlength="255" placeholder="Mis. Jl. Mawar No. 3, RT 02/RW 01" autocomplete="off"></div>
        <div class="ff-field"><label for="jd">Desa (opsional)</label><input id="jd" class="input" name="desa" maxlength="120" autocomplete="off"></div>
        <div><button class="btn" type="submit" style="min-height:48px">Tambah</button></div>
    </form>
@endif

<div class="ff-seksi" style="margin-top:22px"><h2>Jamaah</h2><span class="meta">{{ $daftar->count() }} orang</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada jamaah" lalu="Tambahkan jamaah di atas" />
@else
    <table class="tabel">
        <thead><tr><th>Nama</th><th class="c-hidden">Kontak</th><th class="c-hidden">Alamat RT/RW</th><th class="c-hidden">Desa</th></tr></thead>
        <tbody>
        @foreach ($daftar as $j)
            <tr><td class="c-utama">{{ $j->nama }}</td><td class="c-hidden">{{ $j->kontak ?? '—' }}</td><td class="c-hidden">{{ $j->alamat ?? '—' }}</td><td class="c-hidden">{{ $j->desa ?? '—' }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
