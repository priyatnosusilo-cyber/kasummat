@extends('layouts.app')
@section('judul', 'Rekap per nama')
@section('subjudul')
<span class="kal-judul-m">Kuitansi · {{ $dipilih?->nama ?? 'pilih kategori' }} {{ $tahun }}</span>
@endsection
@section('kembali', route('kuitansi.daftar'))
@section('kembali_teks', 'Kuitansi')
@section('kelas_isi', 'penuh')

@php $angka = fn (int $v) => number_format($v, 0, ',', '.'); @endphp

@section('filter')
    <form method="GET" action="{{ route('kuitansi.rekap') }}" class="ff-aksi">
        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" class="input" name="kategori" style="width:220px" onchange="this.form.submit()">
            @unless ($dipilih)<option value="">Pilih kategori</option>@endunless
            @foreach ($kategori as $kat)
                <option value="{{ $kat->id }}" @selected($dipilih?->id === $kat->id)>{{ $kat->nama }}</option>
            @endforeach
        </select>
        <label for="tahun" class="sr-only">Tahun</label>
        <input id="tahun" class="input" type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" style="width:120px" onchange="this.form.submit()">
    </form>
@endsection

@section('isi')
@if ($dipilih && $bisaAtur)
    <form method="POST" action="{{ route('kuitansi.rekap.target') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;padding:0 var(--pad);margin-top:16px">
        @csrf
        <input type="hidden" name="kategori" value="{{ $dipilih->id }}">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <div class="ff-field"><label for="target">Target per orang per bulan (rupiah)</label><input id="target" class="input" type="number" min="0" step="1" name="target" value="{{ $target ?: '' }}" placeholder="Mis. 60000"></div>
        <button class="btn-garis" type="submit" style="min-height:48px">Simpan target</button>
    </form>
@endif

<div class="ff-seksi" style="margin-top:20px"><h2>Per nama</h2>@if ($rekap)<span class="meta">{{ count($rekap['baris']) }} nama @if ($target > 0)· target Rp {{ $angka($target) }} per bulan @endif</span>@endif</div>
@if (! $rekap || $rekap['baris'] === [])
    <x-kosong apa="Belum ada kuitansi bernama di kategori ini" lalu="Terbitkan kuitansi dengan memilih kategori dan mengisi nama" />
@else
    {{-- Tabel nama x bulan tetap berbentuk tabel di HP: digeser ke samping, kolom nama tetap terlihat. --}}
    <style>
        .rekap-tabel { width: 100%; border-collapse: collapse; font-size: 13px; }
        .rekap-tabel th, .rekap-tabel td { padding: 10px 12px; border-bottom: 1px solid var(--hairline); white-space: nowrap; text-align: left; }
        .rekap-tabel .num { text-align: right; }
        .rekap-tabel th { font-size: 10.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--text-meta); }
        .rekap-tabel tr > :first-child { position: sticky; left: 0; background: #fff; padding-left: var(--pad); }
        @media (max-width: 767px) { .rekap-tabel th, .rekap-tabel td { padding: 10px 6px; font-size: 12px; } .rekap-tabel tr > :first-child { white-space: normal; max-width: 92px; } }
        .rekap-tabel tr > :last-child { padding-right: var(--pad); }
    </style>
    <div style="overflow-x:auto">
        <table class="rekap-tabel">
            {{-- Total dan kurang/lebih di depan: terbaca di HP tanpa menggeser 12 bulan. --}}
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="num">Total</th>
                    @if ($target > 0)<th class="num">Kurang / lebih</th>@endif
                    @foreach ($rekap['bulan'] as $b)<th class="num">{{ \Carbon\Carbon::create($tahun, $b, 1)->translatedFormat('M') }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
            @foreach ($rekap['baris'] as $r)
                <tr>
                    <td style="font-weight:600">{{ $r['nama'] }}</td>
                    <td class="num mono" style="font-weight:700">{{ $angka($r['total']) }}</td>
                    @if ($target > 0)
                        <td class="num" style="font-weight:600;color:{{ ($r['selisih'] ?? 0) < 0 ? 'var(--belum-ink)' : 'var(--lunas-ink)' }}">
                            @if ($r['selisih'] === null) —
                            @elseif ($r['selisih'] < 0) Kurang {{ $angka(-$r['selisih']) }}
                            @elseif ($r['selisih'] > 0) Lebih {{ $angka($r['selisih']) }}
                            @else Pas
                            @endif
                        </td>
                    @endif
                    @foreach ($rekap['bulan'] as $b)<td class="num mono">{{ $b < $r['mulai'] ? '—' : $angka($r['perBulan'][$b] ?? 0) }}</td>@endforeach
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>Jumlah</th>
                    <th class="num">{{ $angka($rekap['total']) }}</th>
                    @if ($target > 0)<th></th>@endif
                    @foreach ($rekap['bulan'] as $b)<th class="num">{{ $angka($rekap['totalBulan'][$b]) }}</th>@endforeach
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="kal-catatan" style="padding:0 var(--pad)">Hanya dari kuitansi yang aktif; kas masuk tanpa kuitansi tidak dihitung. Target dihitung sejak bulan pertama orang itu membayar.</p>
@endif
@if ($rekap && $rekap['tanpaNama']['jumlah'] > 0)
    <p class="kal-catatan" style="padding:0 var(--pad)">{{ $rekap['tanpaNama']['jumlah'] }} kuitansi tanpa nama (Rp {{ $angka($rekap['tanpaNama']['total']) }}) tidak masuk tabel.</p>
@endif
@endsection
