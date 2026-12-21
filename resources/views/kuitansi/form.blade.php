@extends('layouts.app')
@section('judul', 'Terbitkan kuitansi')
@section('subjudul')
<span class="kal-judul-m">Kuitansi · {{ \App\Services\KuitansiService::JENIS[$jenis]['nama'] }}</span>
@endsection
@section('kembali', route('kuitansi.daftar'))
@section('kembali_teks', 'Kuitansi')

@section('isi')
<form method="POST" action="{{ route('kuitansi.simpan') }}" style="display:grid;gap:14px;max-width:560px;margin-top:18px">
    @csrf
    <div class="ff-field">
        <label for="jenis">Jenis</label>
        <select id="jenis" class="input" name="jenis" required>
            @foreach (\App\Services\KuitansiService::JENIS as $kunci => $j)
                <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $j['nama'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="ff-field">
        <label for="kategori_id">Kategori (untuk infaq dan sedekah)</label>
        <select id="kategori_id" class="input" name="kategori_id">
            <option value="">Sesuai jenis</option>
            @foreach ($kategori as $kat)
                <option value="{{ $kat->id }}" @selected(old('kategori_id') == $kat->id)>{{ $kat->nama }}</option>
            @endforeach
        </select>
        <p class="kal-catatan" style="margin:4px 0 0">Pilih mis. Infaq parkir supaya masuk rekap per nama. Kategori baru ditambah di Pengaturan kas.</p>
    </div>
    <div class="ff-field">
        <label for="tanggal">Tanggal</label>
        <input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}">
        @error('tanggal')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    <div class="ff-field">
        <label for="akun_id">Masuk ke akun</label>
        <select id="akun_id" class="input" name="akun_id" required>
            <option value="">Pilih akun</option>
            @foreach ($akun as $a)
                <option value="{{ $a->id }}" @selected(old('akun_id') == $a->id)>{{ $a->nama }}</option>
            @endforeach
        </select>
        @error('akun_id')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    @if ($unit->isNotEmpty())
    <div class="ff-field">
        <label for="unit_id">Pos sub lembaga</label>
        <select id="unit_id" class="input" name="unit_id">
            <option value="">Umum ({{ tenant()?->nama }})</option>
            @foreach ($unit as $u)
                <option value="{{ $u->id }}" @selected(old('unit_id') == $u->id)>{{ $u->nama }}</option>
            @endforeach
        </select>
        <p class="kal-catatan" style="margin:4px 0 0">Infaq pendidikan dan zakat otomatis mengikuti unit yang diatur di Profil lembaga.</p>
    </div>
    @endif
    <div class="ff-field">
        <label for="jumlah">Jumlah (rupiah, tanpa titik)</label>
        <input id="jumlah" class="input" type="number" min="1" step="1" name="jumlah" required value="{{ old('jumlah') }}">
        @error('jumlah')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    <div class="ff-field">
        <label for="donatur">Nama donatur</label>
        <input id="donatur" class="input" name="donatur" maxlength="120" value="{{ old('donatur') }}" autocomplete="off" list="daftar-donatur">
        <datalist id="daftar-donatur">@foreach ($namaDonatur as $n)<option value="{{ $n }}"></option>@endforeach</datalist>
    </div>
    <label style="display:flex;gap:8px;align-items:center;font-size:14px">
        <input type="checkbox" name="anonim" value="1" @checked(old('anonim'))> Atas nama Hamba Allah (nama tidak dicetak)
    </label>
    <div class="ff-field">
        <label for="uraian">Untuk (opsional)</label>
        <input id="uraian" class="input" name="uraian" maxlength="255" value="{{ old('uraian') }}" autocomplete="off" placeholder="Mis. Infaq pembangunan">
    </div>
    <p class="kal-catatan" style="margin:0">
        @if ($ambangMaterai > 0)
            Kuitansi dengan nominal Rp {{ number_format($ambangMaterai, 0, ',', '.') }} atau lebih diberi materai.
        @endif
        Kuitansi tidak bisa diedit setelah diterbitkan.
    </p>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('kuitansi.daftar') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Terbitkan kuitansi</button>
    </div>
</form>
@endsection
