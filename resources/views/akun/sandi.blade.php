@extends('layouts.app')
@section('judul', 'Ganti kata sandi')
@section('subjudul')
<span class="kal-judul-m">Akun saya · {{ auth()->user()->email }}</span>
@endsection
@section('kembali', route('beranda'))
@section('kembali_teks', 'Beranda')

@section('isi')
<form method="POST" action="{{ route('akun.sandi.ubah') }}" style="display:grid;gap:14px;padding:14px var(--pad);max-width:420px">
    @csrf
    @method('PUT')
    <div class="ff-field">
        <label for="password_lama">Kata sandi lama</label>
        <input id="password_lama" class="input" type="password" name="password_lama" required autocomplete="current-password">
        @error('password_lama')<p class="ff-galat" role="alert" style="margin:4px 0 0">{{ $message }}</p>@enderror
    </div>
    <div class="ff-field">
        <label for="password">Kata sandi baru (minimal 8)</label>
        <input id="password" class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
        @error('password')<p class="ff-galat" role="alert" style="margin:4px 0 0">{{ $message }}</p>@enderror
    </div>
    <div class="ff-field">
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" class="input" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>
    <div><button class="btn" type="submit" style="min-height:48px">Ganti kata sandi</button></div>
</form>
@endsection
