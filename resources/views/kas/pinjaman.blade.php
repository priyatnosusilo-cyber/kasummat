@extends('layouts.app')
@section('judul', 'Pinjaman')
@section('subjudul')
<span class="kal-judul-m">Buku kas · pinjaman dan talangan</span>
@endsection
@section('kembali', route('kas'))
@section('kembali_teks', 'Buku kas')
@section('kelas_isi', 'penuh')

@php use App\Support\Rupiah; @endphp

@section('kpi')
<div class="ff-kpi-band" style="--n: 2">
    <x-kpi label="Utang kas" :nilai="Rupiah::format($sisa['utang'])" catatan="Talangan yang belum dikembalikan" />
    <x-kpi label="Piutang kas" :nilai="Rupiah::format($sisa['piutang'])" catatan="Dipinjam orang, belum kembali" />
</div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div class="ff-seksi"><h2>Catat pinjaman</h2><span class="meta">Bukan penerimaan atau penggunaan</span></div>
@if ($akun->isEmpty())
    <x-kosong apa="Belum ada akun kas" lalu="Tambahkan akun di Pengaturan kas dulu" />
@else
<form method="POST" action="{{ route('kas.pinjaman.simpan') }}" enctype="multipart/form-data" style="padding:0 var(--pad) 8px;max-width:720px;display:grid;gap:12px">
    @csrf
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <div class="ff-field">
            <label for="jenis">Jenis</label>
            <select id="jenis" class="input" name="jenis" required>
                @foreach (\App\Models\Pinjaman::JENIS as $k => $label)<option value="{{ $k }}" @selected(old('jenis') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="ff-field">
            <label for="nama">Nama orang</label>
            <input id="nama" class="input" name="nama" required maxlength="120" value="{{ old('nama') }}" autocomplete="off">
        </div>
        <div class="ff-field">
            <label for="jumlah">Jumlah (rupiah, tanpa titik)</label>
            <input id="jumlah" class="input" type="number" min="1" step="1" name="jumlah" required value="{{ old('jumlah') }}">
        </div>
        <div class="ff-field">
            <label for="tanggal">Tanggal</label>
            <input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}">
        </div>
        <div class="ff-field">
            <label for="akun_id">Akun kas</label>
            <select id="akun_id" class="input" name="akun_id" required>
                @foreach ($akun as $a)<option value="{{ $a->id }}" @selected((string) old('akun_id') === (string) $a->id)>{{ $a->nama }}</option>@endforeach
            </select>
        </div>
        @if ($unit->isNotEmpty())
            <div class="ff-field">
                <label for="unit_id">Pos sub lembaga</label>
                <select id="unit_id" class="input" name="unit_id">
                    <option value="">Umum</option>
                    @foreach ($unit as $u)<option value="{{ $u->id }}" @selected((string) old('unit_id') === (string) $u->id)>{{ $u->nama }}</option>@endforeach
                </select>
            </div>
        @endif
    </div>
    <div class="ff-field">
        <label for="catatan">Catatan (boleh diisi nanti)</label>
        <input id="catatan" class="input" name="catatan" maxlength="500" value="{{ old('catatan') }}" autocomplete="off" placeholder="Mis. untuk bayar listrik">
    </div>
    <fieldset style="border:1px solid var(--hairline);border-radius:var(--r-menu);padding:12px 14px;display:grid;gap:12px">
        <legend style="font-size:13px;font-weight:600;padding:0 6px">Khusus talangan (boleh dikosongkan)</legend>
        <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
            <div class="ff-field">
                <label for="rencana_selesai">Rencana lunas</label>
                <input id="rencana_selesai" class="input" type="date" name="rencana_selesai" value="{{ old('rencana_selesai') }}">
            </div>
            <div class="ff-field">
                <label for="cicilan_bulanan">Rencana cicilan per bulan</label>
                <input id="cicilan_bulanan" class="input" type="number" min="1" step="1" name="cicilan_bulanan" value="{{ old('cicilan_bulanan') }}">
            </div>
            @if ($proyek->isNotEmpty())
            <div class="ff-field">
                <label for="alokasi_proyek_id">Sebagian untuk proyek</label>
                <select id="alokasi_proyek_id" class="input" name="alokasi_proyek_id">
                    <option value="">Tidak, semua ke kas</option>
                    @foreach ($proyek as $pr)<option value="{{ $pr->id }}" @selected((string) old('alokasi_proyek_id') === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
                </select>
            </div>
            <div class="ff-field">
                <label for="alokasi_jumlah">Jumlah untuk proyek itu</label>
                <input id="alokasi_jumlah" class="input" type="number" min="1" step="1" name="alokasi_jumlah" value="{{ old('alokasi_jumlah') }}">
            </div>
            @endif
        </div>
        <div class="ff-field"><label for="akad">Akad tertulis (PDF atau foto)</label><x-berkas id="akad" name="akad" accept=".jpg,.jpeg,.png,.pdf" /></div>
        <p class="kal-catatan" style="margin:0">Talangan tetap utang walau pemberinya tidak menagih. Bagian untuk proyek menjadi dana proyek itu; sisanya menjadi dana bebas (mis. operasional). Cicilan dibayar dari dana bebas.</p>
    </fieldset>
    <div><button class="btn" type="submit" style="min-height:48px">Simpan pinjaman</button></div>
</form>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Daftar</h2><span class="meta">{{ $daftar->count() }} catatan · belum lunas di atas</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada pinjaman" lalu="Catat dengan formulir di atas" />
@endif
<div style="padding:0 var(--pad) 16px;max-width:720px;display:grid;gap:12px">
@foreach ($daftar as $p)
    @php $kurang = $p->sisa(); $target = $p->targetSampaiKini(); @endphp
    <section style="border:1px solid var(--hairline-strong);border-radius:var(--r-menu);padding:14px 16px;display:grid;gap:8px" aria-label="Pinjaman {{ $p->nama }}">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <b style="overflow-wrap:anywhere">{{ $p->nama }}</b>
            <b class="mono">{{ Rupiah::format($p->jumlah) }}</b>
        </div>
        <div class="kal-catatan" style="margin:0">{{ \App\Models\Pinjaman::JENIS[$p->jenis] ?? $p->jenis }} · {{ $p->tanggal->format('d/m/Y') }} · {{ $p->akun->nama }}@if ($p->unit) · {{ $p->unit->nama }}@endif</div>
        <div style="font-weight:600;color:{{ $kurang === 0 ? 'var(--lunas-ink)' : 'var(--belum-ink)' }}">{{ $kurang === 0 ? 'Lunas' : 'Sisa '.Rupiah::format($kurang) }}</div>
        @foreach ($p->alokasi as $al)
            <div class="kal-catatan" style="margin:0">Dialokasikan ke proyek {{ $al->keProyek?->nama }}: {{ Rupiah::format($al->jumlah) }}</div>
        @endforeach
        @if ($p->rencana_selesai || $p->cicilan_bulanan)
            <div class="kal-catatan" style="margin:0">Rencana: @if ($p->cicilan_bulanan){{ Rupiah::format($p->cicilan_bulanan) }}/bulan @endif @if ($p->rencana_selesai)· lunas {{ $p->rencana_selesai->translatedFormat('F Y') }}@endif
                @if ($target !== null && $kurang > 0 && $p->dibayar() + $p->diikhlaskan() < $target) · <b style="color:var(--belum-ink)">tertinggal {{ Rupiah::format($target - $p->dibayar() - $p->diikhlaskan()) }}</b>@endif
            </div>
        @endif
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn-garis" href="{{ route('kas.pinjaman.kartu', $p) }}">Unduh kartu {{ $p->jenis === 'talangan' ? 'utang' : 'piutang' }} (PDF)</a>
            @if ($p->akad_path)<a class="btn-garis" href="{{ route('kas.pinjaman.akad', $p) }}" target="_blank" rel="noopener">Lihat akad</a>@endif
        </div>

        @foreach ($p->bayar as $b)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid var(--hairline);padding-top:6px">
                <span style="overflow-wrap:anywhere">{{ $b->tanggal->format('d/m/Y') }} · {{ $b->jenis === 'ikhlas' ? 'diikhlaskan' : 'dibayar' }} {{ Rupiah::format($b->jumlah) }}@if ($b->catatan) · {{ $b->catatan }}@endif</span>
                <form method="POST" action="{{ route('kas.pinjaman.bayar.hapus', $b) }}">
                    @csrf @method('DELETE')
                    <button class="btn-garis bahaya" type="submit" aria-label="Hapus pembayaran {{ Rupiah::format($b->jumlah) }}">Hapus</button>
                </form>
            </div>
        @endforeach

        <details>
            <summary style="cursor:pointer;font-weight:600;color:var(--primary);min-height:32px">Ubah keterangan, rencana, atau akad</summary>
            <form method="POST" action="{{ route('kas.pinjaman.catatan', $p) }}" enctype="multipart/form-data" style="display:grid;gap:8px;margin-top:8px">
                @csrf @method('PUT')
                <input class="input" name="catatan" maxlength="500" value="{{ $p->catatan }}" placeholder="Catatan" aria-label="Catatan pinjaman {{ $p->nama }}">
                <div style="display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
                    <input class="input" type="date" name="rencana_selesai" value="{{ $p->rencana_selesai?->toDateString() }}" aria-label="Rencana lunas" title="Rencana lunas">
                    <input class="input" type="number" min="1" step="1" name="cicilan_bulanan" value="{{ $p->cicilan_bulanan }}" placeholder="Cicilan per bulan" aria-label="Rencana cicilan per bulan">
                </div>
                <x-berkas id="akad-{{ $p->id }}" name="akad" accept=".jpg,.jpeg,.png,.pdf" />
                <div><button class="btn-garis" type="submit">Simpan keterangan</button></div>
            </form>
        </details>

        @if ($bisaIkhlas && $p->jenis === 'talangan' && $kurang > 0)
        <details>
            <summary style="cursor:pointer;font-weight:600;color:var(--primary);min-height:32px">Diikhlaskan pemberi</summary>
            <form method="POST" action="{{ route('kas.pinjaman.ikhlas', $p) }}" style="display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-top:8px" onsubmit="return confirm('Catat bahwa {{ addslashes($p->nama) }} mengikhlaskan sebagian atau seluruh sisa utang? Tidak ada uang keluar.')">
                @csrf
                <input class="input" type="number" min="1" max="{{ $kurang }}" name="jumlah" required aria-label="Jumlah yang diikhlaskan" value="{{ $kurang }}">
                <input class="input" type="date" name="tanggal" required aria-label="Tanggal" value="{{ now()->toDateString() }}">
                <input class="input" name="catatan" required minlength="5" maxlength="500" placeholder="Dasar, mis. surat pernyataan 1 Jan 2027" aria-label="Dasar pengikhlasan" style="grid-column:1/-1">
                <button class="btn" type="submit">Simpan</button>
            </form>
            <p class="kal-catatan" style="margin:6px 0 0">Utang berkurang tanpa uang keluar; nilainya menjadi sumbangan. Simpan surat pernyataannya.</p>
        </details>
        @endif

        @if ($kurang > 0)
        <details>
            <summary style="cursor:pointer;font-weight:600;color:var(--primary);min-height:32px">Catat pembayaran</summary>
            <form method="POST" action="{{ route('kas.pinjaman.bayar', $p) }}" style="display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-top:8px">
                @csrf
                <input class="input" type="number" min="1" max="{{ $kurang }}" name="jumlah" required placeholder="Jumlah" aria-label="Jumlah pembayaran" value="{{ $kurang }}">
                <input class="input" type="date" name="tanggal" required aria-label="Tanggal pembayaran" value="{{ now()->toDateString() }}">
                <select class="input" name="akun_id" required aria-label="Akun kas">
                    @foreach ($akun as $a)<option value="{{ $a->id }}" @selected($a->id === $p->akun_id)>{{ $a->nama }}</option>@endforeach
                </select>
                <input class="input" name="catatan" maxlength="500" placeholder="Catatan" aria-label="Catatan pembayaran">
                <button class="btn" type="submit">Simpan pembayaran</button>
            </form>
        </details>
        @endif

        @if ($p->bayar->isEmpty())
            <form method="POST" action="{{ route('kas.pinjaman.hapus', $p) }}">
                @csrf @method('DELETE')
                <button class="btn-garis bahaya" type="submit">Hapus (salah catat)</button>
            </form>
        @endif
    </section>
@endforeach
</div>
@endsection
