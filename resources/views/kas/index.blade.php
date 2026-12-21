@extends('layouts.app')
@section('judul', 'Buku kas')
@section('subjudul')
<span class="kal-judul-m">Keuangan · {{ $label }}</span>@if ($sudahDitutup) <span class="kal-judul-h">Sudah ditutup</span>@endif
@endsection
@section('kelas_isi', 'penuh')

@php
    use App\Support\Rupiah;
    $bisaTutup = $mode === 'bulan' && $bisaAtur && ! $sudahDitutup && $bulan->format('Y-m') < now()->format('Y-m');
    $parameterPeriode = $mode === 'minggu' ? ['mode' => 'minggu', 'minggu' => $awal->format('Y-m-d')] : ['bulan' => $bulan->format('Y-m')];
@endphp

@section('filter')
    <div class="ff-aksi" role="group" aria-label="Jenis periode">
        <a href="{{ route('kas', ['bulan' => $mode === 'bulan' ? $bulan->format('Y-m') : now()->format('Y-m')]) }}" class="{{ $mode === 'bulan' ? 'btn' : 'btn-garis' }}" @if ($mode === 'bulan') aria-current="page" @endif>Bulan</a>
        <a href="{{ route('kas', ['mode' => 'minggu', 'minggu' => $mode === 'minggu' ? $awal->format('Y-m-d') : now()->format('Y-m-d')]) }}" class="{{ $mode === 'minggu' ? 'btn' : 'btn-garis' }}" @if ($mode === 'minggu') aria-current="page" @endif>Minggu</a>
    </div>
    @if ($mode === 'minggu')
    <div class="ff-aksi">
        <a href="{{ route('kas', ['mode' => 'minggu', 'minggu' => $mingguSebelumnya]) }}" class="btn-garis" aria-label="Minggu sebelumnya">‹</a>
        <form method="GET" class="ff-aksi">
            <input type="hidden" name="mode" value="minggu">
            <label for="minggu" class="sr-only">Pilih tanggal dalam minggu</label>
            <input id="minggu" type="date" name="minggu" value="{{ $awal->format('Y-m-d') }}" class="input" style="width:170px">
            <button class="btn-garis" type="submit">Tampilkan</button>
        </form>
        <a href="{{ route('kas', ['mode' => 'minggu', 'minggu' => $mingguBerikutnya]) }}" class="btn-garis" aria-label="Minggu berikutnya">›</a>
    </div>
    @else
    <div class="ff-aksi">
        <a href="{{ route('kas', ['bulan' => $sebelumnya]) }}" class="btn-garis" aria-label="Bulan sebelumnya">‹</a>
        <form method="GET" class="ff-field" style="width:170px">
            <label for="bulan" class="sr-only">Pilih bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="input" onchange="this.form.submit()">
        </form>
        <a href="{{ route('kas', ['bulan' => $berikutnya]) }}" class="btn-garis" aria-label="Bulan berikutnya">›</a>
    </div>
    @endif
    <div class="ff-aksi">
        <a href="{{ route('kas.ekspor', ['format' => 'xlsx'] + $parameterPeriode) }}" class="btn-garis">Unduh Excel</a>
        <a href="{{ route('kas.ekspor', ['format' => 'pdf'] + $parameterPeriode) }}" class="btn-garis">Unduh PDF</a>
    </div>
    @if ($bisaCatat && ! $sudahDitutup)
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('kas.baru', ['jenis' => 'masuk']) }}" class="btn btn-masuk">+ Kas masuk</a>
            <a href="{{ route('kas.baru', ['jenis' => 'keluar']) }}" class="btn btn-keluar">− Kas keluar</a>
        </div>
    @endif
    @if ($bisaAtur)
        <div class="ff-aksi">
            <a href="{{ route('kas.mutasi') }}" class="btn-garis">Pindah kas ↔ bank</a>
            @if ($bisaPindahDana)<a href="{{ route('kas.pindah') }}" class="btn-garis">Pindah dana</a>@endif
            <a href="{{ route('kas.pinjaman') }}" class="btn-garis">Pinjaman</a>
            <a href="{{ route('kas.pengaturan') }}" class="btn-garis">Pengaturan kas</a>
        </div>
    @endif
@endsection

@section('kpi')
<div class="ff-kpi-band" style="--n: 4">
    <x-kpi label="Saldo awal" :nilai="Rupiah::format($rekap['saldo_awal'])" :catatan="$mode === 'minggu' ? 'Awal minggu' : 'Awal '.$bulan->translatedFormat('F Y')" />
    <x-kpi label="Penerimaan" :nilai="Rupiah::format($rekap['masuk'])" :catatan="$mode === 'minggu' ? 'Kas masuk minggu ini' : 'Kas masuk bulan ini'" />
    <x-kpi label="Penggunaan" :nilai="Rupiah::format($rekap['keluar'])" :catatan="$mode === 'minggu' ? 'Kas keluar minggu ini' : 'Kas keluar bulan ini'" />
    <x-kpi label="Saldo akhir" :nilai="Rupiah::format($rekap['saldo_akhir'])" :catatan="$sudahDitutup ? 'Bulan sudah ditutup' : 'Belum ditutup'" :tier="$rekap['saldo_akhir'] < 0 ? 'tunggak' : null" />
</div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@if ($rekap['pinjaman'] !== 0)
    <p class="kal-catatan" style="margin:12px 0 0;padding:0 var(--pad)">Saldo akhir sudah termasuk pinjaman dan talangan periode ini: <b>{{ $rekap['pinjaman'] > 0 ? '+' : '−' }} {{ Rupiah::format(abs($rekap['pinjaman'])) }}</b> (bukan penerimaan atau penggunaan).</p>
@endif
@if ($sisaPinjaman['utang'] > 0 || $sisaPinjaman['piutang'] > 0)
    <p class="kal-catatan" style="margin:6px 0 0;padding:0 var(--pad)">Belum lunas hari ini: Utang kas <b>{{ Rupiah::format($sisaPinjaman['utang']) }}</b> · Piutang kas <b>{{ Rupiah::format($sisaPinjaman['piutang']) }}</b></p>
@endif

@if ($bisaTutup)
    <form method="POST" action="{{ route('kas.tutup') }}" style="display:flex;gap:10px;align-items:center;margin:14px 0;flex-wrap:wrap">
        @csrf
        <input type="hidden" name="bulan" value="{{ $bulan->format('Y-m') }}">
        <span class="kal-catatan" style="margin:0">Setelah ditutup, transaksi bulan ini hanya bisa dibaca.</span>
        <button class="btn-garis" type="submit">Tutup buku {{ $bulan->translatedFormat('F Y') }}</button>
    </form>
@endif

<div class="ff-seksi"><h2>Transaksi</h2><span class="meta">{{ $transaksi->count() }} transaksi · terbaru di atas</span></div>
@if ($daftarUnit->isNotEmpty() || $pakaiKuitansi)
    <form method="GET" style="display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center;margin-top:8px;padding:0 var(--pad)">
        @foreach ($parameterPeriode as $nama => $nilai)<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endforeach
        @if ($daftarUnit->isNotEmpty())
            <label for="pos_unit" class="sr-only">Saring pos sub lembaga</label>
            <select id="pos_unit" name="pos_unit" class="input" style="width:auto;max-width:100%" onchange="this.form.submit()">
                <option value="">Semua pos</option>
                <option value="umum" @selected($posUnit === 'umum')>Umum</option>
                @foreach ($daftarUnit as $u)<option value="{{ $u->id }}" @selected($posUnit === (string) $u->id)>{{ $u->nama }}</option>@endforeach
            </select>
        @endif
        @if ($pakaiKuitansi)
            <label style="display:flex;gap:8px;align-items:center;font-size:14px;min-height:40px">
                <input type="checkbox" name="kuitansi" value="tanpa" @checked($saringKuitansi) onchange="this.form.submit()"> Hanya yang tanpa kuitansi
            </label>
        @endif
        <noscript><button class="btn-garis" type="submit">Saring</button></noscript>
        <span class="kal-catatan" style="margin:0;flex:1 1 220px">
            @if ($pakaiKuitansi)Kas masuk tanpa kuitansi: <b>{{ $idTanpaKuitansi->count() }}</b> · {{ Rupiah::format($totalTanpaKuitansi) }}.@endif
            Angka ringkasan di atas tetap untuk seluruh lembaga.
        </span>
    </form>
@endif
@if ($transaksi->isEmpty())
    @if ($saringKuitansi)
        <x-kosong apa="Semua kas masuk sudah berkuitansi" lalu="Hilangkan centang untuk melihat semua transaksi" />
    @else
    <x-kosong :apa="$mode === 'minggu' ? 'Belum ada transaksi di minggu ini' : 'Belum ada transaksi di bulan ini'" lalu="Catat kas masuk atau keluar dengan tombol di atas" />
    @endif
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Uraian</th><th class="c-hidden">Kategori</th><th class="c-hidden">Akun</th><th class="num">Jumlah</th><th></th></tr></thead>
        <tbody>
        @foreach ($transaksi as $t)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama"><div class="nama potong">{{ $t->uraian }}</div>@if ($t->unit)<span class="ff-pos">{{ $t->unit->nama }}</span>@endif @if ($idTanpaKuitansi->has($t->id))<span class="ff-pos" style="color:var(--belum-ink)">Tanpa kuitansi</span>@endif</td>
                <td class="c-hidden">{{ $t->kategori?->nama ?? '—' }}</td>
                <td class="c-hidden">{{ $t->akun->nama }}</td>
                <td class="num c-kanan" style="color:{{ $t->jenis === 'keluar' ? 'var(--tunggak-ink)' : 'var(--lunas-ink)' }}">{{ $t->jenis === 'keluar' ? '−' : '+' }}{{ Rupiah::format($t->jumlah) }}</td>
                <td class="c-aksi">
                    @if ($t->bukti_path)<a href="{{ route('kas.bukti', $t) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Bukti</a> @endif
                    @if ($kw = $kuitansiTransaksi[$t->id] ?? null)<a href="{{ route('kuitansi.lihat', $kw->id) }}" title="{{ $kw->nomor }}{{ $kw->status === 'void' ? ' (dibatalkan)' : '' }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px;margin-right:8px">Kuitansi</a>
                    @elseif ($bisaKuitansi && $idTanpaKuitansi->has($t->id))<a href="{{ route('kas.kuitansi', $t) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px;margin-right:8px">Buat kuitansi</a>
                    @endif
                    @if ($bisaCatat && ! $sudahDitutup)
                        @if (isset($terkunci[$t->id]))
                            <span title="Dicatat dari Tabungan qurban atau kuitansi. Koreksi lewat menu asalnya." style="font-size:12.5px;color:var(--text-meta)">Terkunci</span>
                        @else
                            <a href="{{ route('kas.ubah', $t) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Ubah</a>
                            @if ($bisaBatal && ! $t->koreksiKuitansi())
                                <a href="{{ route('kas.ubah', $t) }}#batalkan" style="color:var(--tunggak-ink);text-decoration:underline;font-size:12.5px;margin-left:8px">Batalkan</a>
                            @endif
                        @endif
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($dibatalkan->isNotEmpty())
<div class="ff-seksi"><h2>Dibatalkan</h2><span class="meta">{{ $dibatalkan->count() }} transaksi · tidak dihitung</span></div>
<ul style="list-style:none;margin:8px 0 0;padding:0 var(--pad);display:grid;gap:8px">
    @foreach ($dibatalkan as $b)
        <li style="border-bottom:1px solid var(--hairline);padding-bottom:8px">
            <div style="display:flex;justify-content:space-between;gap:12px">
                <span style="overflow-wrap:anywhere"><span class="mono">{{ $b->tanggal->format('d/m/Y') }}</span> <s>{{ $b->uraian }}</s></span>
                <s style="white-space:nowrap">{{ $b->jenis === 'keluar' ? '−' : '+' }}{{ Rupiah::format($b->jumlah) }}</s>
            </div>
            <div class="kal-catatan" style="margin:2px 0 0">{{ $b->alasan }} · {{ $b->dibatalkan_nama ?? 'Ketua' }}, {{ $b->created_at->translatedFormat('d M Y H:i') }}</div>
        </li>
    @endforeach
</ul>
@endif

<div class="ff-seksi"><h2>Rincian per kategori</h2><span class="meta">{{ $label }}</span></div>
@if (empty($rekap['per_kategori']))
    <x-kosong apa="Belum ada rincian kategori" />
@else
    <table class="tabel">
        <thead><tr><th>Kategori</th><th>Jenis</th><th class="c-hidden">Kelompok</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
        @foreach ($rekap['per_kategori'] as $k)
            <tr>
                <td class="c-utama">{{ $k['kategori'] }}</td>
                <td>{{ $k['jenis'] === 'masuk' ? 'Masuk' : 'Keluar' }}</td>
                <td class="c-hidden">{{ $k['kelompok'] ?? '—' }}</td>
                <td class="num c-kanan">{{ Rupiah::format($k['total']) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($saldoUnit !== [])
<div class="ff-seksi"><h2>Saldo per pos sub lembaga</h2><span class="meta">Hari ini · di luar tabungan qurban</span></div>
<table class="tabel">
    <thead><tr><th>Pos</th><th class="num">Saldo</th></tr></thead>
    <tbody>
    @foreach ($saldoUnit as $b)
        <tr><td class="c-utama">{{ $b['nama'] }}</td><td class="num c-kanan">{{ Rupiah::format($b['saldo']) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif

@if ($arusPinjaman->isNotEmpty())
<div class="ff-seksi"><h2>Pinjaman dan talangan</h2><span class="meta">{{ $label }} · bukan penerimaan atau penggunaan</span></div>
<table class="tabel">
    <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="c-hidden">Catatan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
    @foreach ($arusPinjaman as $r)
        <tr>
            <td class="mono" style="white-space:nowrap">{{ $r['tanggal']->format('d/m/Y') }}</td>
            <td class="c-utama">{{ $r['jenis'] }} · {{ $r['nama'] }}</td>
            <td class="c-hidden">{{ $r['catatan'] }}</td>
            <td class="num c-kanan">{{ $r['nilai'] > 0 ? '+' : '−' }} {{ Rupiah::format(abs($r['nilai'])) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

@if ($pindah->isNotEmpty())
<div class="ff-seksi"><h2>Pindah dana</h2><span class="meta">{{ $label }} · antar pos dan proyek · bukan penerimaan atau penggunaan</span></div>
<table class="tabel">
    <thead><tr><th>Tanggal</th><th>Dari → ke</th><th class="c-hidden">Alasan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
    @foreach ($pindah as $p)
        <tr>
            <td class="mono" style="white-space:nowrap">{{ $p->tanggal->format('d/m/Y') }}</td>
            <td class="c-utama">{{ $p->namaDari() }} → {{ $p->namaKe() }}</td>
            <td class="c-hidden">{{ $p->alasan }}</td>
            <td class="num c-kanan">{{ Rupiah::format($p->jumlah) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

@if ($mutasi->isNotEmpty())
<div class="ff-seksi"><h2>Pindah antar akun</h2><span class="meta">{{ $label }} · total kas tidak berubah</span></div>
<table class="tabel">
    <thead><tr><th>Tanggal</th><th>Dari → ke</th><th class="c-hidden">Catatan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
    @foreach ($mutasi as $m)
        <tr>
            <td class="mono" style="white-space:nowrap">{{ $m->tanggal->format('d/m/Y') }}</td>
            <td class="c-utama">{{ $m->dari->nama }} → {{ $m->ke->nama }}</td>
            <td class="c-hidden">{{ $m->catatan }}</td>
            <td class="num c-kanan">{{ Rupiah::format($m->jumlah) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<div class="ff-seksi"><h2>Saldo per akun</h2><span class="meta">Hari ini</span></div>
<table class="tabel">
    <thead><tr><th>Akun</th><th>Jenis</th><th class="num">Saldo</th></tr></thead>
    <tbody>
    @foreach ($akun as $a)
        <tr>
            <td class="c-utama">{{ $a->nama }}</td>
            <td>{{ $a->jenis === 'bank' ? 'Bank' : 'Kas tunai' }}</td>
            <td class="num c-kanan">{{ Rupiah::format($saldoAkun[$a->id]) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
