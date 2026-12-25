@extends('layouts.auth')
@section('judul', 'Kunci HP')
@section('judul_form', $kunci ? 'Assalamu\'alaikum, '.$kunci->user->name : 'Tautan tidak berlaku')
@section('sub_form', $kunci
    ? 'Ketua '.$namaLembaga.' menyiapkan Kas-UMMAT untuk HP Anda. Tekan tombol di bawah sekali saja. Setelah itu cukup buka Kas-UMMAT, tanpa mengetik email dan kata sandi.'
    : 'Tautan ini sudah dipakai, sudah lewat '.\App\Services\KunciHpService::JAM_TAUTAN.' jam, atau dibatalkan ketua. Minta tautan baru ke ketua '.$namaLembaga.'.')

@section('isi')
@if ($kunci)
    <form method="POST" action="{{ route('kunci-hp.pasang', ['token' => $token]) }}" style="margin-top:16px">
        @csrf
        <button class="btn" type="submit" style="width:100%;min-height:52px;font-size:16px">Masuk dan ingat HP ini</button>
    </form>
    <p class="kal-catatan" style="margin:14px 0 0">Pakai HP milik sendiri. HP ini akan diingat sampai {{ now()->addDays(\App\Services\KunciHpService::HARI_HP)->translatedFormat('d F Y') }}. Bila HP hilang atau berganti, kabari ketua supaya kuncinya dicabut.</p>
@else
    <p style="margin:16px 0 0"><a href="{{ route('masuk') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Masuk dengan email dan sandi</a></p>
@endif
@endsection
