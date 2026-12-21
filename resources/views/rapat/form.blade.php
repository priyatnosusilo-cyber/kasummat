@extends('layouts.app')
@section('judul', 'Ringkasan rapat baru')
@section('subjudul')
<span class="kal-judul-m">Organisasi · rapat takmir</span>
@endsection
@section('kembali', route('rapat.daftar'))
@section('kembali_teks', 'Rapat')

@section('isi')
<form method="POST" action="{{ route('rapat.simpan') }}" style="display:grid;gap:14px;max-width:640px;margin-top:18px">
    @csrf
    <div class="ff-field"><label for="judul">Judul rapat</label><input id="judul" class="input" name="judul" required maxlength="150" value="{{ old('judul') }}"></div>
    <div class="ff-field"><label for="tanggal">Tanggal</label><input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', $rapat->tanggal->toDateString()) }}"></div>
    <div class="ff-field"><label for="agenda">Agenda</label><textarea id="agenda" class="input" name="agenda" rows="4">{{ old('agenda') }}</textarea></div>
    <div class="ff-field"><label for="peserta">Peserta</label><textarea id="peserta" class="input" name="peserta" rows="3">{{ old('peserta') }}</textarea></div>
    <div class="ff-field"><label for="keputusan">Keputusan</label><textarea id="keputusan" class="input" name="keputusan" rows="4">{{ old('keputusan') }}</textarea></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('rapat.daftar') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Simpan</button>
    </div>
</form>
@endsection
