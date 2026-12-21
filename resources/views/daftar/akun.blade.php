@extends('layouts.daftar')
@section('judul', 'Daftar · Akun')
@section('langkah', 1)
@section('judul_form', 'Buat akun pendaftar')
@section('sub_form', 'Akun ini dipakai untuk masuk ke lembaga yang Anda daftarkan.')

@section('isi')
<form method="POST" action="{{ route('daftar.akun.simpan') }}" class="ff-daftar-form">
    @csrf

    <div class="ff-field">
        <label for="nama_pendaftar">Nama lengkap</label>
        <input id="nama_pendaftar" class="input" name="nama_pendaftar" value="{{ old('nama_pendaftar', $d['nama_pendaftar'] ?? '') }}" required maxlength="100" autocomplete="name">
        @error('nama_pendaftar')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-field">
        <label for="email">Email</label>
        <input id="email" class="input" type="email" name="email" value="{{ old('email', $d['email'] ?? '') }}" required maxlength="150" autocomplete="email">
        @error('email')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="ff-daftar-baris">
        <div class="ff-field">
            <label for="password">Kata sandi (minimal 8)</label>
            <input id="password" class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
            @error('password')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="ff-field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" class="input" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>

    <div class="ff-daftar-aksi">
        <a href="{{ url('/') }}" class="btn-garis">Batal</a>
        <button class="btn" type="submit">Lanjut</button>
    </div>
</form>
@endsection
