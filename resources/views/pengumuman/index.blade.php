@extends('layouts.app')
@section('judul', 'Pengumuman')
@section('subjudul')
<span class="kal-judul-m">Organisasi · untuk jamaah</span>
@endsection
@section('kelas_isi', 'penuh')

@section('isi')
<div class="ff-seksi"><h2>Pengumuman</h2><span class="meta">{{ $daftar->count() }} pengumuman</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada pengumuman" lalu="Tulis pengumuman pertama di bawah" />
@else
    <table class="tabel">
        <thead><tr><th>Judul</th><th class="c-hidden">Tampil</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $p)
            <tr>
                <td class="c-utama">{{ $p->judul }}</td>
                <td class="c-hidden">{{ $p->tampil_mulai?->format('d/m/Y') ?? 'Sejak dibuat' }} – {{ $p->tampil_sampai?->format('d/m/Y') ?? 'Tanpa batas' }}</td>
                <td>{{ $p->aktif ? 'Aktif' : 'Disembunyikan' }}</td>
                <td class="c-aksi">
                    <form method="POST" action="{{ route('pengumuman.status', $p) }}">
                        @csrf
                        @method('PUT')
                        <button class="btn-garis" type="submit">{{ $p->aktif ? 'Sembunyikan' : 'Tampilkan' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Tulis pengumuman</h2></div>
<form method="POST" action="{{ route('pengumuman.simpan') }}" style="display:grid;gap:12px;max-width:720px;padding:0 var(--pad)">
    @csrf
    <div class="ff-field"><label for="judul">Judul</label><input id="judul" class="input" name="judul" required maxlength="150"></div>
    <div class="ff-field"><label for="isi">Isi</label><textarea id="isi" class="input" name="isi" required maxlength="5000" rows="5"></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="ff-field"><label for="mulai">Tampil mulai (opsional)</label><input id="mulai" class="input" type="date" name="tampil_mulai"></div>
        <div class="ff-field"><label for="sampai">Tampil sampai (opsional)</label><input id="sampai" class="input" type="date" name="tampil_sampai"></div>
    </div>
    <div><button class="btn" type="submit" style="min-height:48px">Simpan pengumuman</button></div>
</form>
@endsection
