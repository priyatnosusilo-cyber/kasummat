@extends('layouts.app')
@section('judul', 'Ringkasan rapat')
@section('subjudul')
<span class="kal-judul-m">Organisasi · rapat takmir</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    @if (request()->user()?->hasAnyRole(['ketua', 'sekretaris']))
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('rapat.baru') }}" class="btn">+ Ringkasan rapat baru</a>
        </div>
    @endif
@endsection

@section('isi')
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada ringkasan rapat" lalu="Catat rapat pertama dengan tombol di atas" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Rapat</th><th class="num">Tindak lanjut terbuka</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $r)
            <tr>
                <td class="mono">{{ $r->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $r->judul }}</td>
                <td class="num c-kanan">{{ $r->terbuka }}</td>
                <td class="c-aksi"><a href="{{ route('rapat.lihat', $r) }}" style="color:var(--primary);text-decoration:underline">Buka</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
