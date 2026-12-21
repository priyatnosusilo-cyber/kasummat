@extends('layouts.jamaah')
@section('judul', 'Laporan kas '.$bulan->translatedFormat('F Y'))
@section('merek', $namaLembaga)

@section('isi')
<h1>Laporan kas {{ $bulan->translatedFormat('F Y') }}</h1>
<p class="ff-daftar-sub">Ringkasan keuangan yang sudah ditutup. Nama donatur tidak ditampilkan.</p>

<div class="ff-kpi-band" style="--n: 4;margin:18px 0">
    <x-kpi label="Saldo awal" :nilai="\App\Support\Rupiah::format($rekap['saldo_awal'])" />
    <x-kpi label="Penerimaan" :nilai="\App\Support\Rupiah::format($rekap['masuk'])" />
    <x-kpi label="Penggunaan" :nilai="\App\Support\Rupiah::format($rekap['keluar'])" />
    <x-kpi label="Saldo akhir" :nilai="\App\Support\Rupiah::format($rekap['saldo_akhir'])" />
</div>

@if ($rekap['pinjaman'] !== 0)
    <p class="kal-catatan" style="margin:0 0 12px">Saldo akhir sudah termasuk pinjaman dan talangan: <b>{{ $rekap['pinjaman'] > 0 ? '+' : '−' }} {{ \App\Support\Rupiah::format(abs($rekap['pinjaman'])) }}</b> (bukan penerimaan atau penggunaan).</p>
@endif

<div class="ff-seksi"><h2>Per kelompok</h2></div>
@if ($perKelompok->isEmpty())
    <x-kosong apa="Tidak ada transaksi di bulan ini" />
@else
    <table class="tabel">
        <thead><tr><th>Kelompok</th><th class="num">Masuk</th><th class="num">Keluar</th></tr></thead>
        <tbody>
        @foreach ($perKelompok as $k)
            <tr>
                <td class="c-utama">{{ $k['kelompok'] }}</td>
                <td class="num c-kanan">{{ $k['masuk'] ? \App\Support\Rupiah::format($k['masuk']) : '—' }}</td>
                <td class="num c-kanan">{{ $k['keluar'] ? \App\Support\Rupiah::format($k['keluar']) : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($rincian->isNotEmpty())
    <div class="ff-seksi" style="margin-top:24px"><h2>Rincian transaksi</h2><span class="meta">{{ $rincian->count() }} transaksi</span></div>
    <div style="overflow-x:auto">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Uraian</th>
                    <th class="c-hidden">Kategori</th>
                    <th class="num">Masuk</th>
                    <th class="num">Keluar</th>
                    <th class="num">Saldo</th>
                    @if ($level === \App\Support\PengaturanLembaga::LAPORAN_RINCIAN_BUKTI)<th>Bukti</th>@endif
                </tr>
            </thead>
            <tbody>
            @foreach ($rincian as $r)
                <tr>
                    <td class="mono">{{ $r['tanggal']->translatedFormat('d M') }}</td>
                    <td class="c-utama">
                        {{ $r['uraian'] ?: '—' }}
                        @if ($r['sumber'])<div class="c-sub">{{ $r['sumber'] }}</div>@endif
                    </td>
                    <td class="c-hidden">{{ $r['kategori'] }}</td>
                    <td class="num c-kanan">{{ $r['masuk'] ? \App\Support\Rupiah::format($r['masuk']) : '—' }}</td>
                    <td class="num c-kanan">{{ $r['keluar'] ? \App\Support\Rupiah::format($r['keluar']) : '—' }}</td>
                    <td class="num c-kanan">{{ \App\Support\Rupiah::format($r['saldo']) }}</td>
                    @if ($level === \App\Support\PengaturanLembaga::LAPORAN_RINCIAN_BUKTI)
                        <td>@if ($r['bukti'])<a href="{{ $r['bukti'] }}" target="_blank" rel="noopener" style="font-weight:600;color:var(--primary);text-decoration:underline">Lihat bukti</a>@else—@endif</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<div style="margin-top:24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
    <div>{!! $qr !!}</div>
    <div>
        <a href="{{ route('jamaah') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Kembali ke halaman jamaah</a>
        <div class="kal-catatan" style="margin-top:8px">Pindai untuk membuka laporan ini di HP.</div>
    </div>
</div>
@endsection
