@extends('layouts.dasar')

@section('badan')
@php
    use App\Support\KalenderKhgt;
    use App\Support\Peran;

    // Tanggal hari ini: hari (Ahad, Senin, ...), pasaran Jawa, dan tanggal Hijriah KHGT.
    $hariIni = (new KalenderKhgt((string) config('kalender.khgt_tambahan', '')))->lengkap(now());

    $pengguna = auth()->user();
    $inisial = isset($lembaga) ? $lembaga->inisial() : '?';
    $adaLogo = \App\Support\LogoLembaga::ada();
    $ketua = $pengguna?->hasRole('ketua') ?? false;
    $peranNama = Peran::label($pengguna?->roles->first()?->name);
    $namaInisial = collect(preg_split('/\s+/', trim((string) $pengguna?->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');

    // Menu mengikuti modul yang aktif. Rute yang belum dibuat juga disembunyikan (Route::has).
    $grup = [
        ['judul' => null, 'item' => [
            ['beranda', 'Beranda', 'beranda', fn () => request()->routeIs('beranda'), true],
        ]],
        ['judul' => 'Jadwal', 'item' => [
            ['kalender', 'Kalender hijriah', 'kalender', fn () => request()->routeIs('kalender*'), isset($lembaga) && ($lembaga->punyaModul('D1') || $lembaga->punyaModul('D2'))],
            ['agenda.daftar', 'Agenda', 'agenda', fn () => request()->routeIs('agenda*'), isset($lembaga) && $lembaga->punyaModul('D2')],
            ['jadwal-ibadah', 'Jadwal ibadah', 'jadwal', fn () => request()->routeIs('jadwal-ibadah*'), isset($lembaga) && $lembaga->punyaModul('A1')],
        ]],
        ['judul' => 'Organisasi', 'item' => [
            ['takmir', 'Pengurus takmir', 'takmir', fn () => request()->routeIs('takmir*'), isset($lembaga) && $lembaga->punyaModul('C1')],
            ['rapat.daftar', 'Rapat', 'rapat', fn () => request()->routeIs('rapat*'), isset($lembaga) && $lembaga->punyaModul('C2')],
            ['data-jamaah.daftar', 'Data jamaah', 'jamaah', fn () => request()->routeIs('data-jamaah*'), true],
            ['santri.daftar', 'Data santri dan guru', 'santri', fn () => request()->routeIs('santri*'), isset($lembaga) && $lembaga->punyaModul('E1')],
            ['aset.daftar', 'Daftar aset', 'lembaga', fn () => request()->routeIs('aset*'), isset($lembaga) && $lembaga->punyaModul('C3')],
            ['impor', 'Impor dari Excel', 'import', fn () => request()->routeIs('impor*'), (bool) $pengguna?->hasAnyRole(['ketua', 'bendahara', 'sekretaris', 'petugas-jadwal'])],
            ['pengumuman', 'Pengumuman', 'megafon', fn () => request()->routeIs('pengumuman*'), true],
            ['jamaah', 'Halaman publik', 'halaman', fn () => request()->routeIs('jamaah*'), true],
        ]],
        ['judul' => 'Keuangan', 'item' => [
            ['keuangan.dashboard', 'Ringkasan dana', 'dana', fn () => request()->routeIs('keuangan*'), isset($lembaga) && $lembaga->punyaModul('B1')],
            ['kas', 'Buku kas', 'buku', fn () => request()->routeIs('kas*'), isset($lembaga) && $lembaga->punyaModul('B1')],
            ['kuitansi.daftar', 'Kuitansi', 'tagihan', fn () => request()->routeIs('kuitansi*'), isset($lembaga) && $lembaga->punyaModul('B2')],
            ['akuntansi', 'Jurnal dan laporan', 'buku', fn () => request()->routeIs('akuntansi*'), isset($lembaga) && $lembaga->punyaModul('B1') && ($pengguna?->hasAnyRole(['ketua', 'bendahara']) ?? false)],
            ['qurban.daftar', 'Tabungan qurban', 'tabungan', fn () => request()->routeIs('qurban*'), isset($lembaga) && $lembaga->punyaModul('B3')],
            ['zakat.daftar', 'Zakat fitrah', 'zakat', fn () => request()->routeIs('zakat*'), isset($lembaga) && $lembaga->punyaModul('B4')],
            ['proyek.daftar', 'Proyek', 'proyek', fn () => request()->routeIs('proyek*'), isset($lembaga) && $lembaga->punyaModul('B4')],
            ['infaq-barang.daftar', 'Infaq barang', 'barang', fn () => request()->routeIs('infaq-barang*'), isset($lembaga) && $lembaga->punyaModul('B2')],
        ]],
        ['judul' => 'Pengaturan', 'item' => [
            ['modul', 'Modul', 'modul', fn () => request()->routeIs('modul*'), $ketua],
            ['pengguna.daftar', 'Pengguna & akses', 'pengguna', fn () => request()->routeIs('pengguna*'), $ketua],
            ['lembaga.pengaturan', 'Profil lembaga', 'lembaga', fn () => request()->routeIs('lembaga*'), $ketua],
        ]],
    ];

    // Tab yang boleh dibuka pengguna ini (ketua: semua). Rute tanpa tab tidak disaring.
    $tabSaya = \App\Support\TabAkses::untuk($pengguna);
    $tabRute = [
        'kas' => 'kas', 'keuangan.dashboard' => 'keuangan', 'kuitansi.daftar' => 'kuitansi', 'akuntansi' => 'akuntansi', 'infaq-barang.daftar' => 'infaq-barang', 'zakat.daftar' => 'zakat', 'proyek.daftar' => 'proyek',
        'qurban.daftar' => 'qurban', 'jadwal-ibadah' => 'jadwal', 'takmir' => 'takmir', 'rapat.daftar' => 'rapat',
        'agenda.daftar' => 'agenda', 'pengumuman' => 'pengumuman', 'data-jamaah.daftar' => 'jamaah',
        'santri.daftar' => 'santri', 'aset.daftar' => 'aset',
    ];

    $grup = collect($grup)
        ->map(fn ($g) => [...$g, 'item' => array_values(array_filter($g['item'], fn ($i) => $i[4] && Route::has($i[0]) && (! isset($tabRute[$i[0]]) || in_array($tabRute[$i[0]], $tabSaya, true))))])
        ->filter(fn ($g) => count($g['item']) > 0)
        ->values()
        ->all();
@endphp
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:z-[60] focus:bg-white focus:p-2">Lompat ke isi</a>
<div class="ff-shell">
    <aside class="ff-rail" id="rail" aria-label="Navigasi utama">
        {{-- Merek lembaga pengguna (white-label) tampil utama. Merek KasUmmat ada di kaki sidebar. --}}
        <div class="ff-lockup">
            <a href="{{ route('beranda') }}" class="ff-merek" title="{{ $lembaga->nama }}">
                @if ($adaLogo)
                    <img src="{{ route('lembaga.logo') }}" alt="" class="ff-merek-logo">
                @else
                    <span class="ff-merek-inisial" aria-hidden="true">{{ $inisial }}</span>
                @endif
                <span class="ff-merek-nama">{{ $lembaga->nama }}</span>
            </a>
        </div>
        <nav class="ff-nav">
            @foreach ($grup as $g)
                <div class="ff-grup" @if ($g['judul']) role="group" aria-label="{{ $g['judul'] }}" @endif>
                    @if ($g['judul'])<div class="ff-grup-judul">{{ $g['judul'] }}</div>@endif
                    @foreach ($g['item'] as [$rute, $nama, $ikon, $aktif])
                        <a href="{{ route($rute) }}" class="ff-item {{ $g['judul'] ? '' : 'tanpa-indent' }}" title="{{ $nama }}" @if ($aktif()) aria-current="page" @endif>
                            <x-ikon :nama="$ikon" :class="$g['judul'] ? 'ik-grup' : ''" />
                            <span class="lbl">{{ $nama }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        @if ($pengguna)
            <div class="ff-rail-bawah">
                <div class="info mb-1 text-white"><b>{{ $pengguna->name }}</b><br><span class="text-[11px] uppercase tracking-wider text-white/60">{{ $peranNama }}</span></div>
                <a href="{{ route('akun.sandi') }}" class="ff-rail-tautan" title="Ganti kata sandi"><x-ikon nama="kunci" /><span class="lbl">Ganti kata sandi</span></a>
                <form method="POST" action="{{ route('keluar') }}" @if (session()->has(\App\Services\KunciHpService::SESI)) onsubmit="return confirm('Keluar dari HP ini? Kunci HP ikut dicabut, jadi untuk masuk lagi perlu tautan baru dari ketua atau email dan sandi.')" @endif>@csrf<button type="submit" title="Keluar" aria-label="Keluar"><x-ikon nama="keluar" /><span class="lbl">Keluar</span></button></form>
            </div>
        @endif
        <div class="ff-powered">
            <div class="ff-powered-merek">
                <span class="ff-powered-teks">{{ config('brand.didukung') }} <x-merek /></span>
                <span class="ff-powered-tag">{{ config('brand.tagline') }}</span>
            </div>
        </div>
    </aside>
    <div class="ff-latar" data-rail-tutup></div>

    <div class="ff-main">
        <header class="ff-header">
            <button class="ff-menu-btn" type="button" data-rail-buka aria-label="Buka menu" aria-controls="rail"><x-ikon nama="menu" /></button>
            @hasSection('kembali')
                @php $teksKembali = html_entity_decode(trim($__env->yieldContent('kembali_teks')), ENT_QUOTES); @endphp
                <a href="@yield('kembali')" class="ff-kembali" aria-label="Kembali ke {{ $teksKembali ?: 'halaman sebelumnya' }}">
                    <x-ikon nama="kembali" /><span class="ff-kembali-teks">{{ $teksKembali ?: 'Kembali' }}</span>
                </a>
            @endif
            @if ($adaLogo)<img src="{{ route('lembaga.logo') }}" alt="" class="ff-header-logo">@endif
            <div class="ff-judul"><h1>@yield('judul')</h1><span class="ff-sub">@yield('subjudul')</span></div>
            <div class="ff-header-kanan">
                <span class="ff-jam">
                    <span class="ff-jam-baris">{{ mb_strtoupper($hariIni['hari'].' '.now()->translatedFormat('d M Y')) }} · {{ $hariIni['pasaran'] }} · {{ now()->format('H:i') }}</span>
                    @if ($hariIni['hijriah'])<span class="ff-jam-baris">{{ $hariIni['hijriah'] }}</span>@endif
                </span>
                @if ($pengguna)
                    <span class="ff-sekat"></span>
                    <div class="ff-user"><span class="ff-inisial" aria-hidden="true">{{ $namaInisial }}</span><span class="ff-user-teks"><b>{{ $pengguna->name }}</b><span>{{ $peranNama }}</span></span></div>
                @endif
            </div>
        </header>

        @hasSection('filter')<div class="ff-bar" role="search">@yield('filter')</div>@endif
        @yield('kpi')

        <main id="isi" class="ff-content @yield('kelas_isi')">
            @if (isset($lembaga) && $lembaga->dihapus_pada)
                <p class="ff-galat" role="alert">Lembaga ini dijadwalkan dihapus pada {{ $lembaga->dihapus_pada->translatedFormat('d F Y') }}.@if ($pengguna) <a href="{{ route('lembaga.pengaturan') }}" style="text-decoration:underline">Lihat pengaturan</a>@endif</p>
            @endif
            @if (session('ok'))
                <p role="status" class="ff-info" style="margin-left:0;margin-right:0">{{ session('ok') }}</p>
            @endif
            @yield('isi')
        </main>
        @yield('pager')
    </div>
</div>
@endsection
