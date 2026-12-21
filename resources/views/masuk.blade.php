{{-- Halaman masuk lembaga (subdomain lembaga). --}}
@extends('layouts.auth')
@section('judul', 'Masuk')
@section('judul_form', 'Masuk')
@section('sub_form', 'Masuk ke '.$lembaga->nama.' dengan email dan kata sandi pengurus.')

@section('isi')
@if (request()->boolean('baru'))
    <p role="status" class="ff-info" style="margin-left:0;margin-right:0">Lembaga sudah dibuat. Masuk dengan email dan kata sandi yang tadi didaftarkan.</p>
@endif

<form method="POST" action="{{ route('masuk.simpan') }}" class="ff-form" style="display:grid;gap:14px;margin-top:14px">
    @csrf
    <div class="ff-field">
        <label for="email">Email</label>
        <input id="email" class="input" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus>
        @error('email')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    </div>
    <div class="ff-field">
        <label for="password">Kata sandi</label>
        <input id="password" class="input" type="password" name="password" required autocomplete="current-password">
    </div>
    <label style="display:flex;gap:8px;align-items:center;font-size:14px">
        <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))> Ingat saya di perangkat ini
    </label>
    <button class="btn" type="submit" style="min-height:48px">Masuk</button>
</form>
@endsection
