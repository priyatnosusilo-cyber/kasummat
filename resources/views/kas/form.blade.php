@extends('layouts.app')
@section('judul', $judul)
@section('subjudul')
<span class="kal-judul-m">Buku kas · {{ $transaksi->jenis === 'keluar' ? 'Kas keluar' : 'Kas masuk' }}</span>
@endsection
@section('kembali', route('kas'))
@section('kembali_teks', 'Buku kas')

@section('isi')
<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="ff-daftar-form" style="max-width:560px;margin-top:18px;display:grid;gap:14px">
    @csrf
    @method($metode)
    <input type="hidden" name="jenis" value="{{ old('jenis', $transaksi->jenis) }}">

    <div class="ff-field">
        <label for="tanggal">Tanggal</label>
        <input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', $transaksi->tanggal?->toDateString()) }}">
        @error('tanggal')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="akun_id">Akun</label>
        <select id="akun_id" class="input" name="akun_id" required>
            <option value="">Pilih akun</option>
            @foreach ($akun as $a)
                <option value="{{ $a->id }}" @selected(old('akun_id', $transaksi->akun_id) == $a->id)>{{ $a->nama }}</option>
            @endforeach
        </select>
        @error('akun_id')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="kategori_id">Kategori</label>
        <select id="kategori_id" class="input" name="kategori_id">
            <option value="">Tanpa kategori</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id }}" @selected(old('kategori_id', $transaksi->kategori_id) == $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>
    </div>

    @if ($unit->isNotEmpty())
    <div class="ff-field">
        <label for="unit_id">Pos sub lembaga</label>
        <select id="unit_id" class="input" name="unit_id">
            <option value="">Umum ({{ tenant()?->nama }})</option>
            @foreach ($unit as $u)
                @if ($u->aktif || $transaksi->unit_id === $u->id)
                    <option value="{{ $u->id }}" @selected(old('unit_id', $transaksi->unit_id) == $u->id)>{{ $u->nama }}</option>
                @endif
            @endforeach
        </select>
    </div>
    @endif

    <div class="ff-field">
        <label for="proyek_id">Proyek (opsional)</label>
        <select id="proyek_id" class="input" name="proyek_id">
            <option value="">Kas umum</option>
            @foreach ($proyek ?? [] as $p)
                <option value="{{ $p->id }}" @selected(old('proyek_id', $transaksi->proyek_id) == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        @if (($transaksi->jenis ?? null) === 'keluar')
            @include('kas._catatan-dana-bebas')
            @php $kurangProyek = old('proyek_id') && $errors->has('jumlah') ? max(0, (int) old('jumlah') - \App\Support\DanaKas::proyek((int) old('proyek_id'), now())) : 0; @endphp
            @if ($kurangProyek > 0)
                @if (auth()->user()?->hasRole('ketua'))
                    <a href="{{ route('kas.pindah', ['ke' => 'p:'.old('proyek_id'), 'jumlah' => $kurangProyek]) }}" class="btn-garis" style="margin-top:8px">Pindahkan {{ \App\Support\Rupiah::format($kurangProyek) }} dari dana bebas</a>
                @else
                    <p class="kal-catatan" style="margin:6px 0 0">Dana proyek kurang {{ \App\Support\Rupiah::format($kurangProyek) }}. Minta ketua memindahkan dana dari dana bebas dulu.</p>
                @endif
            @endif
        @endif
    </div>

    <div class="ff-field">
        <label for="pos_id">Pos target (opsional, sesuai proyek)</label>
        <select id="pos_id" class="input" name="pos_id">
            <option value="">Tanpa pos</option>
            @foreach ($pos ?? [] as $ps)
                <option value="{{ $ps->id }}" @selected(old('pos_id', $transaksi->pos_id) == $ps->id)>{{ $ps->proyek->nama }} — {{ $ps->nama }}</option>
            @endforeach
        </select>
    </div>

    <div class="ff-field">
        <label for="jumlah">Jumlah (rupiah, tanpa titik)</label>
        <input id="jumlah" class="input" type="number" min="1" step="1" name="jumlah" required value="{{ old('jumlah', $transaksi->jumlah) }}">
        @error('jumlah')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="uraian">Uraian</label>
        <input id="uraian" class="input" name="uraian" required maxlength="255" value="{{ old('uraian', $transaksi->uraian) }}" autocomplete="off">
        @error('uraian')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="bukti">Lampiran bukti (foto atau PDF, maks. 5 MB)</label>
        <x-berkas id="bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf" />
        @if ($transaksi->bukti_path)<p class="kal-catatan" style="margin:4px 0 0">Sudah ada bukti. <a href="{{ route('kas.bukti', $transaksi) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline">Buka bukti</a>. Unggah berkas baru untuk menggantinya.</p>@endif
        @error('bukti')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    @if ($pakaiKuitansi ?? false)
    <fieldset class="ff-field" style="border:1px solid var(--garis, #d9dee3);border-radius:10px;padding:12px 14px;display:grid;gap:10px">
        <legend style="padding:0 6px;font-weight:600">Kuitansi</legend>
        <label style="display:flex;gap:8px;align-items:center;font-size:14px">
            <input type="checkbox" name="terbitkan_kuitansi" value="1" @checked(old('terbitkan_kuitansi', $kuitansiDipilih ?? false)) onchange="document.getElementById('isi-kuitansi').hidden = ! this.checked">
            Terbitkan kuitansi untuk penyetor
        </label>
        <div id="isi-kuitansi" style="display:grid;gap:10px" @if (! old('terbitkan_kuitansi', $kuitansiDipilih ?? false)) hidden @endif>
            @include('kas._isi-kuitansi', ['jenisAwal' => $jenisKuitansi ?? 'infaq'])
        </div>
    </fieldset>
    @endif

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('kas', ['bulan' => ($transaksi->tanggal ?? now())->format('Y-m')]) }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn {{ ($transaksi->jenis ?? null) === 'keluar' ? 'btn-keluar' : 'btn-masuk' }}" type="submit" style="min-height:48px">Simpan</button>
    </div>
</form>

@if ($transaksi->exists && auth()->user()?->hasRole('ketua') && ! $transaksi->koreksiKuitansi())
<form id="batalkan" method="POST" action="{{ route('kas.batalkan', $transaksi) }}" onsubmit="return confirm('Batalkan transaksi ini? Saldo akan dihitung tanpa transaksi ini.')" class="ff-daftar-form" style="max-width:560px;margin-top:28px;display:grid;gap:10px">
    @csrf
    @method('DELETE')
    <div class="ff-seksi" style="padding:0"><h2>Batalkan transaksi</h2><span class="meta">Khusus ketua</span></div>
    <p class="kal-catatan" style="margin:0">Untuk catatan yang tidak seharusnya ada, misalnya tercatat dua kali. Jejaknya tetap tersimpan.</p>
    <div class="ff-field">
        <label for="alasan">Alasan</label>
        <input id="alasan" class="input" name="alasan" required maxlength="255" value="{{ old('alasan') }}" autocomplete="off">
        @error('alasan')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    <div><button class="btn-garis bahaya" type="submit" style="min-height:48px">Batalkan transaksi</button></div>
</form>
@endif
@endsection
