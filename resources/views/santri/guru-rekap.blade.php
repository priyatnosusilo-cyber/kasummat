@extends('layouts.app')
@section('judul', 'Rekap absen guru')
@section('subjudul')
<span class="kal-judul-m">{{ $bulan->translatedFormat('F Y') }}</span>
@endsection
@section('kembali', route('santri.guru'))
@section('kembali_teks', 'Guru & absen')
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('santri.guru.rekap') }}" class="ff-aksi">
        <label for="bulan" class="sr-only">Bulan</label>
        <input id="bulan" class="input" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" onchange="this.form.submit()" style="width:200px">
        <button class="btn-garis" type="submit">Tampilkan</button>
    </form>
@endsection

@section('isi')
<div class="ff-seksi" style="margin-top:20px"><h2>Kehadiran</h2><span class="meta">{{ $hari->count() }} hari tercatat · H hadir, I izin, S sakit, A alpa</span></div>
@if ($guru->isEmpty() || $hari->isEmpty())
    <x-kosong apa="Belum ada absen di bulan ini" lalu="Absen diisi di halaman Guru & absen atau lewat HP bersama" />
@else
    <div style="overflow-x:auto">
        <style>
            .rekap-tabel { width: 100%; border-collapse: collapse; font-size: 13px; }
            .rekap-tabel th, .rekap-tabel td { padding: 10px 10px; border-bottom: 1px solid var(--hairline); white-space: nowrap; text-align: center; }
            .rekap-tabel th { font-size: 10.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--text-meta); }
            .rekap-tabel tr > :first-child { position: sticky; left: 0; background: #fff; padding-left: var(--pad); text-align: left; }
            @media (max-width: 767px) { .rekap-tabel th, .rekap-tabel td { padding: 10px 6px; font-size: 12px; } .rekap-tabel tr > :first-child { white-space: normal; max-width: 100px; } }
        </style>
        <table class="rekap-tabel">
            <thead>
                <tr>
                    <th>Nama</th>
                    @foreach (\App\Models\AbsenGuru::STATUS as $label)<th>{{ $label }}</th>@endforeach
                    @foreach ($hari as $h)<th>{{ \Carbon\Carbon::parse($h)->format('d/m') }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
            @foreach ($guru as $g)
                @php $milik = $perGuru->get($g->id, collect()); @endphp
                <tr>
                    <td style="font-weight:600">{{ $g->nama }}</td>
                    @foreach (array_keys(\App\Models\AbsenGuru::STATUS) as $s)<td class="mono" style="font-weight:700">{{ $milik->where('status', $s)->count() }}</td>@endforeach
                    @foreach ($hari as $h)
                        @php $a = $milik->get($h); @endphp
                        <td class="mono">
                            @if ($a === null) —
                            @elseif ($a->status === 'hadir') {{ $a->jamPendek() ?: 'H' }}
                            @else {{ strtoupper(substr($a->status, 0, 1)) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
