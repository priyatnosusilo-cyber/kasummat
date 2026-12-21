@extends('layouts.app')
@section('judul', 'Beranda')
@section('subjudul', 'Ringkasan · ' . $lembaga->nama)
@section('kelas_isi', 'penuh')

@section('kpi')
@if ($punyaKas)
@include('keuangan._kpi')
@endif
@endsection

@section('isi')
@if ($pintasan !== [])
    <div style="padding:0 var(--pad);margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
        @foreach ($pintasan as $p)
            <a href="{{ $p['url'] }}" class="{{ $loop->first ? 'btn' : 'btn-garis' }}">{{ $p['label'] }}</a>
        @endforeach
    </div>
@endif

@if (count($catatan) > 0)
    <div class="ff-seksi" style="margin-top:24px"><h2>Perlu perhatian</h2><span class="meta">{{ count($catatan) }} hal</span></div>
    <ul style="list-style:none;margin:12px 0 0;padding:0 var(--pad);display:grid;gap:10px;max-width:820px">
        @foreach ($catatan as $c)
            <li style="display:flex;justify-content:space-between;gap:16px;align-items:baseline;border-bottom:1px solid var(--hairline);padding-bottom:10px">
                <span>{{ $c['teks'] }}</span>
                @if ($c['rute'] ?? null)<a href="{{ route($c['rute']) }}" style="color:var(--primary);text-decoration:underline;white-space:nowrap">{{ $c['tautan'] }}</a>@endif
            </li>
        @endforeach
    </ul>
@endif

@if ($jadwalMinggu)
    <div class="ff-seksi" style="margin-top:24px"><h2>Jadwal ibadah pekan ini</h2><span class="meta">{{ $jadwalMinggu['pekan'] }} · {{ $jadwalMinggu['belumDiisi'] }} belum diisi</span></div>
    <table class="tabel">
        <thead><tr><th>Tugas</th><th>Tanggal</th><th>Petugas</th></tr></thead>
        <tbody>
        @foreach ($jadwalMinggu['baris'] as $b)
            <tr>
                <td class="c-utama">{{ $b['jenis'] }}</td>
                <td class="c-sub" data-label="Tanggal">{{ $b['tanggal'] }}</td>
                <td data-label="Petugas">
                    {{ $b['nama'] }}
                    @if ($b['pengganti'])<div class="id">Pengganti: {{ $b['pengganti'] }}</div>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div style="padding:0 var(--pad);margin-top:8px"><a href="{{ route('jadwal-ibadah') }}" style="color:var(--primary);text-decoration:underline">Buka jadwal ibadah</a></div>
@endif

@if ($pintasan === [] && count($catatan) === 0 && ! $jadwalMinggu && ! $punyaKas)
    <x-kosong apa="Belum ada ringkasan untuk ditampilkan" lalu="Pilih menu di samping untuk mulai" />
@endif
@endsection
