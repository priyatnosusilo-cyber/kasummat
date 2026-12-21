@extends('layouts.app')
@section('judul', 'Ubah jadwal')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\JenisIbadah::label($jadwal->jenis) }} · {{ $jadwal->tanggal->translatedFormat('l, d F Y') }}</span>
@endsection
@section('kembali', route('jadwal-ibadah'))
@section('kembali_teks', 'Jadwal ibadah')

@section('isi')
<form method="POST" action="{{ route('jadwal-ibadah.simpan', $jadwal) }}" class="ff-daftar-form" style="max-width:520px;margin-top:18px;display:grid;gap:14px">
    @csrf
    @method('PUT')

    <div class="ff-field">
        <label for="petugas_id">Petugas</label>
        <select id="petugas_id" class="input" name="petugas_id">
            <option value="">Belum diisi</option>
            @foreach ($petugas as $p)
                <option value="{{ $p->id }}" @selected(old('petugas_id', $jadwal->petugas_id) == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        @error('petugas_id')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="pengganti_id">Pengganti (jika petugas berhalangan)</label>
        <select id="pengganti_id" class="input" name="pengganti_id">
            <option value="">Tidak ada</option>
            @foreach ($petugas as $p)
                <option value="{{ $p->id }}" @selected(old('pengganti_id', $jadwal->pengganti_id) == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        @error('pengganti_id')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="catatan">Catatan (opsional)</label>
        <input id="catatan" class="input" name="catatan" maxlength="255" value="{{ old('catatan', $jadwal->catatan) }}">
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('jadwal-ibadah', ['bulan' => $jadwal->tanggal->format('Y-m')]) }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Simpan jadwal</button>
    </div>
</form>
@endsection
