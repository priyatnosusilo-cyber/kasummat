@extends('layouts.app')
@section('judul', 'Daftar aset')
@section('subjudul')
<span class="kal-judul-m">{{ $aset->count() }} aset</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('aset.daftar') }}" class="ff-aksi">
        <label for="cari" class="sr-only">Cari nama atau nomor surat</label>
        <input id="cari" class="input" name="cari" value="{{ $cari }}" placeholder="Cari nama / no. surat" style="width:220px">
        <label for="jenis" class="sr-only">Jenis aset</label>
        <select id="jenis" class="input" name="jenis" onchange="this.form.submit()" style="width:180px">
            <option value="">Semua jenis</option>
            @foreach (\App\Models\Aset::JENIS as $k => $label)<option value="{{ $k }}" @selected($jenis === $k)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn-garis" type="submit">Tampilkan</button>
    </form>
    <div class="ff-aksi ff-spacer">
        <a href="{{ route('aset.ekspor') }}" class="btn-garis">Unduh Excel</a>
        @if ($bisaUbah)<a href="{{ route('aset.baru') }}" class="btn">+ Tambah aset</a>@endif
    </div>
@endsection

@section('isi')
@if ($aset->isEmpty())
    <x-kosong apa="Belum ada aset" :lalu="$cari !== '' || $jenis !== '' ? 'Ubah saringan di atas' : 'Tambahkan lewat tombol Tambah aset'" />
@else
    <table class="tabel">
        <thead><tr><th>Aset</th><th>Jenis</th><th class="c-hidden">Pos</th><th>Kondisi</th><th class="c-hidden">No. surat</th><th></th></tr></thead>
        <tbody>
        @foreach ($aset as $a)
            <tr>
                <td class="c-utama"><div class="nama potong">{{ $a->nama }}</div><div class="id">{{ $a->nomor() }}</div></td>
                <td data-label="Jenis">{{ \App\Models\Aset::JENIS[$a->jenis] ?? $a->jenis }}</td>
                <td class="c-hidden">{{ $a->unit?->nama ?? 'Umum' }}</td>
                <td data-label="Kondisi">{{ \App\Models\Aset::KONDISI[$a->kondisi] ?? $a->kondisi }}</td>
                <td class="c-hidden">{{ $a->surat_nomor ?? '—' }}</td>
                <td class="c-aksi"><a href="{{ route('aset.lihat', $a) }}" style="color:var(--primary);text-decoration:underline">Lihat</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
