@extends('layouts.daftar')
@section('judul', 'Daftar · Lembaga')
@section('langkah', 2)
@section('judul_form', 'Data lembaga')
@section('sub_form', 'Lembaga dibuka di alamat sendiri setelah pendaftaran selesai.')

@section('isi')
<form method="POST" action="{{ route('daftar.lembaga.simpan') }}" class="ff-daftar-form">
    @csrf

    <div class="ff-field">
        <label for="nama">Nama lembaga</label>
        <input id="nama" class="input" name="nama" value="{{ old('nama', $d['nama'] ?? '') }}" required maxlength="150" autocomplete="off">
        @error('nama')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-daftar-baris">
        <div class="ff-field">
            <label for="tipe">Tipe lembaga</label>
            <select id="tipe" class="input" name="tipe" required>
                <option value="">Pilih tipe</option>
                @foreach (\App\Support\Lembaga::TIPE as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('tipe', $d['tipe'] ?? '') === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
            @error('tipe')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="ff-field">
            <label for="kode">Alamat web (link)</label>
            <input id="kode" class="input" name="kode" value="{{ old('kode', $d['kode'] ?? '') }}" required minlength="3" maxlength="40" pattern="[a-z0-9]+(-[a-z0-9]+)*" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="mis. masjid-al-huda" title="Huruf kecil, angka, dan tanda hubung, tanpa spasi" data-slug-dari="nama" aria-describedby="kode-bantu">
            @error('kode')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="ff-daftar-bantu" id="kode-bantu">Link lembaga Anda: <span style="overflow-wrap:anywhere">{{ url('l') }}/<b data-slug-pratinjau="kode">{{ old('kode', $d['kode'] ?? '') ?: 'nama-lembaga' }}</b></span><br>Terisi otomatis dari nama dan boleh diubah. Ini bukan alamat rumah; alamat rumah diisi di bawah.</p>

    @if ($indukPilihan->isNotEmpty())
    <div class="ff-field">
        <label for="induk_id">Induk lembaga (opsional)</label>
        <select id="induk_id" class="input" name="induk_id">
            <option value="">Tanpa induk</option>
            @foreach ($indukPilihan as $induk)
                <option value="{{ $induk->id }}" @selected(old('induk_id', $d['induk_id'] ?? '') === $induk->id)>{{ $induk->nama }} ({{ \App\Support\Lembaga::TIPE[$induk->tipe] ?? '' }})</option>
            @endforeach
        </select>
        @error('induk_id')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    <p class="ff-daftar-bantu">Boleh dikosongkan. Isi hanya bila lembaga ini berada di bawah lembaga lain.</p>
    @endif

    <div class="ff-daftar-baris">
        <div class="ff-field">
            <label for="ormas">Ormas</label>
            <select id="ormas" class="input" name="ormas">
                <option value="">Belum dipilih</option>
                @foreach (\App\Support\Lembaga::ORMAS as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('ormas', $d['ormas'] ?? '') === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
            @error('ormas')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="ff-field">
            <label for="sistem_hijriah">Kalender Hijriah</label>
            <select id="sistem_hijriah" class="input" name="sistem_hijriah" required>
                @foreach (\App\Support\Lembaga::HIJRIAH as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('sistem_hijriah', $d['sistem_hijriah'] ?? 'khgt') === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="ff-field">
        <label for="alamat">Alamat rumah / gedung (opsional)</label>
        <input id="alamat" class="input" name="alamat" value="{{ old('alamat', $d['alamat'] ?? '') }}" maxlength="255" autocomplete="off">
        @error('alamat')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-daftar-baris">
        <div class="ff-field">
            <label for="lintang">Lintang (opsional)</label>
            <input id="lintang" class="input" type="number" step="any" name="lintang" value="{{ old('lintang', $d['lintang'] ?? '') }}" min="-90" max="90">
            @error('lintang')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="ff-field">
            <label for="bujur">Bujur (opsional)</label>
            <input id="bujur" class="input" type="number" step="any" name="bujur" value="{{ old('bujur', $d['bujur'] ?? '') }}" min="-180" max="180">
            @error('bujur')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="ff-daftar-baris">
        <div class="ff-field">
            <label for="penyalur">Penyalur zakat fitrah</label>
            <input id="penyalur" class="input" name="penyalur" value="{{ old('penyalur', $d['penyalur'] ?? '') }}" maxlength="120" autocomplete="off">
            @error('penyalur')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="ff-field">
            <label for="nomor_mandat">Nomor mandat (jika ada)</label>
            <input id="nomor_mandat" class="input" name="nomor_mandat" value="{{ old('nomor_mandat', $d['nomor_mandat'] ?? '') }}" maxlength="60" autocomplete="off">
            @error('nomor_mandat')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="ff-daftar-aksi">
        <a href="{{ route('daftar.akun') }}" class="btn-garis">Kembali</a>
        <button class="btn" type="submit">Lanjut</button>
    </div>
</form>
@endsection
