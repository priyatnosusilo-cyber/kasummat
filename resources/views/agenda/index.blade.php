@extends('layouts.app')
@section('judul', 'Agenda kalender')
@section('subjudul')
<span class="kal-judul-m">Jadwal · agenda {{ $bulan->translatedFormat('F Y') }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi">
        <a href="{{ route('agenda.daftar', ['bulan' => $sebelumnya]) }}" class="btn-garis" aria-label="Bulan sebelumnya">‹</a>
        <form method="GET" class="ff-field" style="width:170px">
            <label for="bulan" class="sr-only">Pilih bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="input" onchange="this.form.submit()">
        </form>
        <a href="{{ route('agenda.daftar', ['bulan' => $berikutnya]) }}" class="btn-garis" aria-label="Bulan berikutnya">›</a>
    </div>
    @if ($bisaUbah)
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('kalender', ['bulan' => $bulan->format('Y-m')]) }}#tambah-agenda" class="btn-garis">Tambah lewat Kalender</a>
        </div>
    @endif
@endsection

@section('isi')
<div class="ff-seksi"><h2>Agenda bulan ini</h2><span class="meta">{{ $daftar->count() }} agenda</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada agenda di bulan ini" lalu="Agenda ditambahkan dari halaman Kalender" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Agenda</th><th class="c-hidden">Jenis</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $a)
            <tr>
                <td class="mono">{{ $a->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $a->judul }}</td>
                <td class="c-hidden">{{ $jenis[$a->jenis] ?? $a->jenis }}</td>
                <td class="c-aksi">
                    @if ($bisaUbah)
                        <form method="POST" action="{{ route('agenda.hapus', $a) }}">@csrf @method('DELETE')
                            <button class="btn-garis bahaya" type="submit">Hapus</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
