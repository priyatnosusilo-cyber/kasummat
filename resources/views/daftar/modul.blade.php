@extends('layouts.daftar')
@section('judul', 'Daftar · Modul')
@section('langkah', 3)
@section('judul_form', 'Pilih modul')
@section('sub_form', 'Modul bisa diubah nanti di menu Pengaturan. Mematikan modul tidak menghapus data.')

@section('isi')
@php
    $pilihanAwal = old('modul', $d['modul'] ?? $modulBawaan);
@endphp

<form method="POST" action="{{ route('daftar.simpan') }}" class="ff-daftar-form">
    @csrf

    <div class="ff-daftar-modul">
        @foreach ($modulPilihan as $kode)
            <label class="ff-daftar-cek">
                <input type="checkbox" name="modul[]" value="{{ $kode }}" @checked(in_array($kode, (array) $pilihanAwal, true)) style="margin-top:3px">
                <span>
                    <b>{{ config('modul.'.$kode.'.nama') }}</b>
                    @if (config('modul.'.$kode.'.syarat'))
                        <span class="ff-daftar-bantu" style="display:block">Membutuhkan {{ collect(config('modul.'.$kode.'.syarat'))->map(fn ($s) => config('modul.'.$s.'.nama'))->implode(', ') }}</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>
    @error('modul')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    @error('modul.*')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror

    <label class="ff-daftar-cek">
        <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required style="margin-top:3px">
        <span>Saya sudah membaca dan menyetujui <a href="{{ route('kebijakan') }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline">kebijakan privasi KasUmmat</a>, termasuk penggunaan data lembaga untuk pengelolaan kas.</span>
    </label>
    @error('setuju')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror

    <div class="ff-daftar-aksi">
        <a href="{{ route('daftar.lembaga') }}" class="btn-garis">Kembali</a>
        <button class="btn" type="submit">Daftarkan lembaga</button>
    </div>
</form>
@endsection
