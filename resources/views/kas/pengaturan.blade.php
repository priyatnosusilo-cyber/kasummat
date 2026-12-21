@extends('layouts.app')
@section('judul', 'Pengaturan kas')
@section('subjudul')
<span class="kal-judul-m">Buku kas · akun dan kategori</span>
@endsection
@section('kembali', route('kas'))
@section('kembali_teks', 'Buku kas')

@section('isi')
<div class="ff-seksi"><h2>Akun kas dan bank</h2><span class="meta">{{ $akun->count() }} akun</span></div>
<table class="tabel">
    <thead><tr><th>Nama</th><th>Jenis</th><th class="num">Saldo awal</th></tr></thead>
    <tbody>
    @foreach ($akun as $a)
        <tr><td class="c-utama">{{ $a->nama }}</td><td>{{ $a->jenis === 'bank' ? 'Bank' : 'Kas tunai' }}</td><td class="num c-kanan">{{ \App\Support\Rupiah::format($a->saldo_awal) }}</td></tr>
    @endforeach
    </tbody>
</table>
<form method="POST" action="{{ route('kas.akun.simpan') }}" style="display:grid;gap:12px;grid-template-columns:2fr 1fr 1fr auto;align-items:end;margin-top:14px;max-width:820px">
    @csrf
    <div class="ff-field"><label for="anama">Nama akun</label><input id="anama" class="input" name="nama" required maxlength="120" placeholder="Mis. Kas tunai"></div>
    <div class="ff-field"><label for="ajenis">Jenis</label><select id="ajenis" class="input" name="jenis"><option value="kas">Kas tunai</option><option value="bank">Bank</option></select></div>
    <div class="ff-field"><label for="asaldo">Saldo awal</label><input id="asaldo" class="input" type="number" min="0" name="saldo_awal" value="0" required></div>
    <button class="btn" type="submit">Tambah akun</button>
</form>

<div class="ff-seksi" style="margin-top:28px"><h2>Kategori</h2><span class="meta">{{ $kategori->count() }} kategori</span></div>
<table class="tabel">
    <thead><tr><th>Nama</th><th class="c-hidden">Kelompok</th></tr></thead>
    <tbody>
    @foreach ($kategori as $k)
        <tr><td class="c-utama">{{ $k->nama }}</td><td class="c-hidden">{{ $k->kelompok ?? '—' }}</td></tr>
    @endforeach
    </tbody>
</table>
<form method="POST" action="{{ route('kas.kategori.simpan') }}" style="display:grid;gap:12px;grid-template-columns:2fr 1fr auto;align-items:end;margin-top:14px;max-width:720px">
    @csrf
    <div class="ff-field"><label for="knama">Nama kategori</label><input id="knama" class="input" name="nama" required maxlength="80"></div>
    <div class="ff-field"><label for="kkel">Kelompok (opsional)</label><input id="kkel" class="input" name="kelompok" maxlength="80"></div>
    <button class="btn" type="submit">Tambah kategori</button>
</form>

<div class="ff-seksi" style="margin-top:28px"><h2>Riwayat perubahan transaksi</h2><span class="meta">20 terakhir</span></div>
@if ($riwayat->isEmpty())
    <x-kosong apa="Belum ada perubahan transaksi" />
@else
    <table class="tabel">
        <thead><tr><th>Waktu</th><th>Aksi</th><th class="c-hidden">Nomor</th></tr></thead>
        <tbody>
        @foreach ($riwayat as $r)
            <tr><td class="mono">{{ $r->created_at->format('d/m/Y H:i') }}</td><td>{{ $r->aksi === 'tambah' ? 'Tambah' : 'Ubah' }}</td><td class="c-hidden">#{{ $r->ref_id }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
