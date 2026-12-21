@extends('layouts.jamaah')
@section('judul', 'Beranda · '.$namaLembaga)
@section('identitas_di_kartu', '1')
@section('tombol_di_kartu', '1')

@php
    $rupiah = fn (int $n) => \App\Support\Rupiah::format($n);
    $hariLabel = ['Ahd', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $namaBulan = fn (string $b) => \Carbon\Carbon::createFromFormat('Y-m-d', $b.'-01')->translatedFormat('F Y');
@endphp

@section('isi')
{{-- Logo dan nama versi ringkas, menempel di atas begitu kepala besar tergulir lewat. --}}
<div class="pub-lengket" data-lengket aria-hidden="true">
    @if (\App\Support\LogoLembaga::ada())<img src="{{ route('lembaga.logo') }}" alt="">@endif
    <b>{{ $namaLembaga }}</b>
</div>
<div data-kepala style="display:flex;align-items:center;gap:14px">
    @if (\App\Support\LogoLembaga::ada())<img src="{{ route('lembaga.logo') }}" alt="Logo {{ $namaLembaga }}" style="width:68px;height:68px;flex:none;object-fit:contain">@endif
    <div style="min-width:0">
        <h1 style="margin:0;line-height:1.25;overflow-wrap:anywhere">{{ $namaLembaga }}</h1>
        @if ($daftarUnit->isNotEmpty())<p class="ff-daftar-sub" style="font-weight:600;color:var(--deep);margin-top:2px">{{ $daftarUnit->pluck('nama')->implode(' · ') }}</p>@endif
    </div>
</div>
<p class="ff-daftar-sub" style="margin-top:10px">Informasi untuk jamaah. Tidak perlu masuk.</p>

{{-- Tiga tombol seukuran dalam satu baris; yang tidak tampil, sisanya melebar sama rata. --}}
<div class="pub-tombol">
    @if (auth()->check())
        <a href="{{ route('beranda') }}" class="btn-garis">Beranda pengurus</a>
    @else
        <a href="{{ route('masuk') }}" class="btn-garis">Masuk pengurus</a>
    @endif
    @if ($kalender)<a href="{{ route('kalender') }}" class="btn-garis">Kalender lengkap</a>@endif
    <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="btn-garis">Bagikan ke WhatsApp</a>
</div>

@if ($saldo !== null)
    <div class="ff-seksi"><h2>Saldo kas</h2><span class="meta">Per {{ now()->translatedFormat('d F Y') }}</span></div>
    <p style="margin:10px 0 0;font-size:26px;font-weight:700;color:var(--deep)" data-hitung="{{ $saldo }}" data-awalan="Rp ">{{ $rupiah($saldo) }}</p>
    @if ($saldoUnit !== [])
        <ul style="list-style:none;margin:8px 0 0;padding:0;display:grid;gap:4px;max-width:360px">
            @foreach ($saldoUnit as $b)
                <li style="display:flex;justify-content:space-between;gap:12px"><span>{{ $b['nama'] }}</span><b data-hitung="{{ $b['saldo'] }}" data-awalan="Rp ">{{ $rupiah($b['saldo']) }}</b></li>
            @endforeach
        </ul>
    @endif
@endif

@if ($pinjaman !== null && ($pinjaman['utang'] > 0 || $pinjaman['piutang'] > 0))
    @if ($saldo === null)<div class="ff-seksi"><h2>Utang dan piutang kas</h2><span class="meta">Per {{ now()->translatedFormat('d F Y') }}</span></div>@endif
    <ul style="list-style:none;margin:10px 0 0;padding:0;display:grid;gap:4px">
        @if ($pinjaman['utang'] > 0)<li>{{ $saldo === null ? 'Talangan' : 'Saldo termasuk talangan' }} <b>{{ $rupiah($pinjaman['utang']) }}</b> yang masih harus dikembalikan.</li>@endif
        @if ($pinjaman['piutang'] > 0)<li>Uang kas <b>{{ $rupiah($pinjaman['piutang']) }}</b> sedang dipinjam dan belum kembali.</li>@endif
    </ul>
@endif

@if ($kalender)
    <div class="ff-seksi" style="margin-top:22px"><h2>Kalender {{ $kalender['judul'] }}</h2>@if ($kalender['hijriah'])<span class="meta">{{ $kalender['hijriah'] }}</span>@endif</div>
    <div class="ff-kal pub-kal" role="grid" aria-label="Kalender {{ $kalender['judul'] }}" style="margin-top:10px">
        @foreach ($hariLabel as $h)<div class="kal-hari {{ $loop->first ? 'kal-hari-merah' : '' }}" role="columnheader">{{ $h }}</div>@endforeach
        @foreach ($kalender['sel'] as $s)
            <div role="gridcell" class="{{ $s['luar'] ? 'kal-luar' : '' }} {{ $s['ini'] ? 'kal-ini' : '' }} {{ $s['merah'] ? 'kal-merah' : '' }}" @if ($s['ini']) aria-current="date" @endif>
                <span class="kal-tgl"><span @if ($s['agenda']) class="pub-ada" title="Ada agenda" @endif>{{ $s['hari'] }}</span></span>
                @if ($s['hijriah'] !== null)<span class="kal-h"><span class="kal-ar" lang="ar">{{ $s['hijriah'] }}</span>@if ($s['bulanH'])<span class="kal-bln-h">{{ $s['bulanH'] }}</span>@endif</span>@endif
            </div>
        @endforeach
    </div>
    @if ($kalender['keterangan']->isNotEmpty())
        <ul style="list-style:none;margin:12px 0 0;padding:0;display:grid;gap:6px">
            @foreach ($kalender['keterangan'] as $i)
                <li class="{{ $i['merah'] ? 'kal-teks-merah' : '' }}"><b>{{ $i['tanggal']->translatedFormat('j M') }}</b> · {{ $i['judul'] }} <span class="kal-catatan">({{ $i['jenis'] }})</span></li>
            @endforeach
        </ul>
    @endif
    <p class="kal-catatan" style="margin:8px 0 0">Merah: Ahad dan hari libur nasional (tanpa cuti bersama). Bila tanggal KHGT dan pemerintah berbeda, keduanya ditandai.</p>
@endif

@if ($jadwalPekan)
    <div class="ff-seksi" style="margin-top:22px"><h2>Petugas pekan ini{{ $namaUnit['jadwal'] ? ' · '.$namaUnit['jadwal'] : '' }}</h2><span class="meta">{{ $jadwalPekan['pekan'] }}</span></div>
    <table class="tabel">
        <thead><tr><th>Tugas</th><th>Tanggal</th><th>Petugas</th></tr></thead>
        <tbody>
        @foreach ($jadwalPekan['baris'] as $b)
            <tr>
                <td class="c-utama">{{ $b['jenis'] }}</td>
                <td class="c-sub" data-label="Tanggal">{{ $b['tanggal'] }}</td>
                <td data-label="Petugas">{{ $b['nama'] }}@if ($b['pengganti'])<div class="id">Pengganti: {{ $b['pengganti'] }}</div>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($ramadan)
    <div class="ff-seksi" style="margin-top:22px"><h2>Jadwal Ramadan {{ $ramadan['periode']['th'] }} H</h2><span class="meta">{{ $ramadan['mulaiDalam'] > 0 ? 'Mulai '.$ramadan['periode']['awal']->translatedFormat('d F').' · '.$ramadan['mulaiDalam'].' hari lagi' : 'Sedang berjalan' }}</span></div>
    @foreach ($ramadan['hari'] as $h)
        <p style="margin:12px 0 4px"><b>{{ $h['tanggal']->translatedFormat('l, d F') }}</b> <span class="kal-catatan">(Ramadan ke-{{ $h['ke'] }})</span></p>
        @if ($h['baris'] === [])
            <p class="kal-catatan" style="margin:0">Belum diisi.</p>
        @else
            <ul style="list-style:none;margin:0;padding:0;display:grid;gap:4px">
                @foreach ($h['baris'] as $b)
                    <li><span class="kal-catatan">{{ $b['label'] }}:</span> <b>{{ $b['nama'] }}</b></li>
                @endforeach
            </ul>
        @endif
    @endforeach
    <p style="margin:12px 0 0"><a href="{{ route('jamaah.ramadan') }}" class="btn-garis" style="min-height:44px;display:inline-flex;align-items:center">Jadwal Ramadan lengkap</a></p>
@endif

@if ($kajian !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Jadwal kajian</h2><span class="meta">30 hari ke depan</span></div>
    @if ($kajian->isEmpty())
        <x-kosong apa="Belum ada jadwal kajian" />
    @else
        <ul style="list-style:none;margin:10px 0 0;padding:0;display:grid;gap:8px">
            @foreach ($kajian as $k)
                <li style="padding-bottom:8px;border-bottom:1px solid var(--hairline)"><b>{{ $k->tanggal->translatedFormat('l, j F Y') }}</b><br>{{ $k->judul }}</li>
            @endforeach
        </ul>
    @endif
@endif

@if ($pengumuman !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Pengumuman</h2><span class="meta">{{ $pengumuman->count() }} pengumuman</span></div>
    @if ($pengumuman->isEmpty())
        <x-kosong apa="Belum ada pengumuman" />
    @else
        @foreach ($pengumuman as $p)
            <div style="padding:14px 0;border-bottom:1px solid var(--hairline)">
                <div style="font-weight:700;color:var(--text);font-size:16px">{{ $p->judul }}</div>
                <div class="id" style="margin:4px 0 8px">{{ $p->created_at->translatedFormat('d F Y') }}</div>
                <div style="white-space:pre-line;color:var(--text-body);line-height:1.6">{{ $p->isi }}</div>
            </div>
        @endforeach
    @endif
@endif

@if ($proyek !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Proyek</h2><span class="meta">{{ $proyek->count() }} proyek</span></div>
    @if ($proyek->isEmpty())
        <x-kosong apa="Belum ada proyek yang ditampilkan" />
    @else
        <div style="display:grid;gap:14px;margin-top:10px">
            @foreach ($proyek as $p)
                <div style="padding-bottom:12px;border-bottom:1px solid var(--hairline)">
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><b>{{ $p['nama'] }}</b><span class="kal-catatan" style="margin:0">{{ $p['status'] }}</span></div>
                    @if ($p['anggaran'] > 0)
                        <div class="pub-bar" role="img" aria-label="Terkumpul {{ $p['persen'] }} persen dari target"><i style="width:{{ $p['persen'] }}%"></i></div>
                        <div class="kal-catatan" style="margin:4px 0 0">Terkumpul {{ $rupiah($p['masuk']) }} dari target {{ $rupiah($p['anggaran']) }} ({{ $p['persen'] }}%)@if ($p['sisa'] > 0) · kurang {{ $rupiah($p['sisa']) }}@endif</div>
                    @else
                        <div class="kal-catatan" style="margin:4px 0 0">Terkumpul {{ $rupiah($p['masuk']) }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endif

@if ($santri !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Santri{{ $namaUnit['santri'] ? ' · '.$namaUnit['santri'] : '' }}</h2><span class="meta" data-hitung="{{ $santri['total'] }}" data-akhiran=" santri aktif">{{ $santri['total'] }} santri aktif</span></div>
    @if ($santri['perKelas']->isNotEmpty())
        <ul style="list-style:none;margin:10px 0 0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px">
            @foreach ($santri['perKelas'] as $k)
                <li style="border:1px solid var(--hairline-strong);border-radius:8px;padding:8px 12px"><b data-hitung="{{ $k->aktif_count }}">{{ $k->aktif_count }}</b> <span class="kal-catatan">{{ $k->nama }}</span></li>
            @endforeach
        </ul>
    @endif
@endif

@if ($infaq !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Infaq pendidikan{{ $namaUnit['santri'] ? ' · '.$namaUnit['santri'] : '' }}</h2><span class="meta">Tahun ajaran {{ $infaq['ta'] }}/{{ $infaq['ta'] + 1 }}</span></div>
    <p style="margin:10px 0 0;font-size:22px;font-weight:700;color:var(--deep)"><span data-hitung="{{ $infaq['total'] }}" data-awalan="Rp ">{{ $rupiah($infaq['total']) }}</span> <span class="kal-catatan" style="font-weight:400">terkumpul</span></p>
    <div style="display:grid;gap:6px;margin-top:10px">
        @foreach ($infaq['perBulan'] as $b => $n)
            <div style="display:grid;grid-template-columns:110px 1fr auto;gap:10px;align-items:center;font-size:13px">
                <span>{{ $namaBulan($b) }}</span>
                <div class="pub-bar" style="margin:0"><i style="width:{{ (int) round($n / $infaq['maks'] * 100) }}%"></i></div>
                <span>{{ $rupiah($n) }}</span>
            </div>
        @endforeach
    </div>
@endif

@if ($laporan !== null)
    <div class="ff-seksi" style="margin-top:22px"><h2>Laporan kas</h2><span class="meta">Bulan yang sudah ditutup</span></div>
    @if ($laporan->isEmpty())
        <x-kosong apa="Belum ada laporan kas yang sudah ditutup" />
    @else
        <table class="tabel">
            <thead><tr><th>Bulan</th><th></th></tr></thead>
            <tbody>
            @foreach ($laporan as $t)
                <tr>
                    <td class="c-utama">{{ \Carbon\Carbon::createFromFormat('Y-m', $t->bulan)->translatedFormat('F Y') }}</td>
                    <td class="c-aksi"><a href="{{ route('jamaah.laporan', ['bulan' => $t->bulan]) }}" style="color:var(--primary);text-decoration:underline">Lihat laporan</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
@endif

<div style="margin-top:24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
    <div>{!! $qr !!}</div>
    <div class="kal-catatan" style="margin:0">Pindai untuk membuka halaman ini di HP.</div>
</div>
@endsection
