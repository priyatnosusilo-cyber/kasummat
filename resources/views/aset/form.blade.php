@extends('layouts.app')
@section('judul', $judul)
@section('kembali', $aset->exists ? route('aset.lihat', $aset) : route('aset.daftar'))
@section('kembali_teks', $aset->exists ? 'Detail aset' : 'Daftar aset')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif
<form method="POST" action="{{ $aksi }}" class="ff-daftar-form" style="max-width:640px;margin-top:18px;display:grid;gap:14px">
    @csrf
    @method($metode)

    <div class="ff-field"><label for="nama">Nama aset</label><input id="nama" class="input" name="nama" required maxlength="150" value="{{ old('nama', $aset->nama) }}" placeholder="Mis. Tanah wakaf utara masjid" autocomplete="off"></div>
    <div style="display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="ff-field"><label for="jenis">Jenis</label>
            <select id="jenis" class="input" name="jenis" required>@foreach (\App\Models\Aset::JENIS as $k => $label)<option value="{{ $k }}" @selected(old('jenis', $aset->jenis) === $k)>{{ $label }}</option>@endforeach</select></div>
        <div class="ff-field"><label for="unit_id">Milik pos</label>
            <select id="unit_id" class="input" name="unit_id"><option value="">Umum</option>@foreach ($unit as $u)<option value="{{ $u->id }}" @selected((string) old('unit_id', $aset->unit_id) === (string) $u->id)>{{ $u->nama }}</option>@endforeach</select></div>
        <div class="ff-field"><label for="kondisi">Kondisi</label>
            <select id="kondisi" class="input" name="kondisi" required>@foreach (\App\Models\Aset::KONDISI as $k => $label)<option value="{{ $k }}" @selected(old('kondisi', $aset->kondisi) === $k)>{{ $label }}</option>@endforeach</select></div>
        <div class="ff-field"><label for="penanggung_jawab">Penanggung jawab</label><input id="penanggung_jawab" class="input" name="penanggung_jawab" maxlength="120" value="{{ old('penanggung_jawab', $aset->penanggung_jawab) }}"></div>
    </div>

    <div class="ff-seksi" style="padding:0;margin-top:8px"><h2>Perolehan</h2></div>
    <div style="display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="ff-field"><label for="asal">Asal</label>
            <select id="asal" class="input" name="asal"><option value="">—</option>@foreach (\App\Models\Aset::ASAL as $k => $label)<option value="{{ $k }}" @selected(old('asal', $aset->asal) === $k)>{{ $label }}</option>@endforeach</select></div>
        <div class="ff-field"><label for="pemberi">Dari (wakif / pemberi / toko)</label><input id="pemberi" class="input" name="pemberi" maxlength="150" value="{{ old('pemberi', $aset->pemberi) }}"></div>
        <div class="ff-field"><label for="tanggal_perolehan">Tanggal perolehan</label><input id="tanggal_perolehan" class="input" type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', $aset->tanggal_perolehan?->toDateString()) }}"></div>
        <div class="ff-field"><label for="nilai">Nilai (rupiah, boleh kosong)</label><input id="nilai" class="input" type="number" min="0" step="1" name="nilai" value="{{ old('nilai', $aset->nilai) }}"></div>
    </div>

    <div class="ff-seksi" style="padding:0;margin-top:8px"><h2>Surat</h2></div>
    <div style="display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="ff-field"><label for="surat_jenis">Jenis surat</label>
            <input id="surat_jenis" class="input" name="surat_jenis" maxlength="80" list="daftar-surat" value="{{ old('surat_jenis', $aset->surat_jenis) }}" autocomplete="off">
            <datalist id="daftar-surat">@foreach (['Sertifikat wakaf', 'Akta Ikrar Wakaf', 'SHM', 'BPKB', 'STNK', 'Surat hibah', 'Nota pembelian'] as $s)<option value="{{ $s }}">@endforeach</datalist></div>
        <div class="ff-field"><label for="surat_nomor">Nomor surat</label><input id="surat_nomor" class="input" name="surat_nomor" maxlength="120" value="{{ old('surat_nomor', $aset->surat_nomor) }}" autocomplete="off"></div>
        <div class="ff-field"><label for="surat_tanggal">Tanggal surat</label><input id="surat_tanggal" class="input" type="date" name="surat_tanggal" value="{{ old('surat_tanggal', $aset->surat_tanggal?->toDateString()) }}"></div>
    </div>

    <div class="ff-seksi" style="padding:0;margin-top:8px"><h2>Lokasi</h2></div>
    <div class="ff-field"><label for="alamat">Alamat / tempat</label><input id="alamat" class="input" name="alamat" maxlength="255" value="{{ old('alamat', $aset->alamat) }}" placeholder="Mis. Ruang takmir, atau alamat tanah"></div>
    <div class="ff-field">
        <label for="lokasi">Titik peta (koordinat atau tautan Google Maps)</label>
        <input id="lokasi" class="input" name="lokasi" maxlength="500" value="{{ old('lokasi', $aset->lokasi) }}" placeholder="-6.921000, 110.204000" autocomplete="off">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:8px">
            <button type="button" class="btn-garis" data-lokasi-saya="lokasi">Pakai lokasi saya</button>
            <span class="kal-catatan" style="margin:0" data-lokasi-pesan aria-live="polite">Tekan saat berdiri di tempat aset.</span>
        </div>
    </div>

    <div class="ff-field"><label for="catatan">Catatan</label><textarea id="catatan" class="input" name="catatan" rows="3" maxlength="2000" style="min-height:80px">{{ old('catatan', $aset->catatan) }}</textarea></div>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ $aset->exists ? route('aset.lihat', $aset) : route('aset.daftar') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Simpan</button>
    </div>
</form>
@endsection
