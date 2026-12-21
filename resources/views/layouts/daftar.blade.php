{{-- Kerangka pendaftaran lembaga: satu kartu terpusat, tiga langkah, kaki merek. --}}
@extends('layouts.dasar')

@section('badan')
@php
    $nomorLangkah = (int) trim($__env->yieldContent('langkah', '1'));
    $langkahPendaftaran = ['Akun', 'Lembaga', 'Modul'];
@endphp
<div class="ff-daftar">
    <header class="ff-daftar-top">
        <a href="{{ route('pusat') }}" class="ff-daftar-merek"><img class="ff-logo-img" src="{{ asset('img/logo-kasummat.png') }}" alt="" aria-hidden="true"><x-merek /></a>
    </header>

    <main class="ff-daftar-kartu">
        <ol class="ff-langkah" aria-label="Langkah pendaftaran">
            @foreach ($langkahPendaftaran as $i => $nama)
                @php $no = $i + 1; @endphp
                <li class="{{ $no === $nomorLangkah ? 'aktif' : ($no < $nomorLangkah ? 'lewat' : '') }}" @if ($no === $nomorLangkah) aria-current="step" @endif>
                    <span>{{ $no }}</span>{{ $nama }}
                </li>
            @endforeach
        </ol>

        <h1>@yield('judul_form')</h1>
        @hasSection('sub_form')<p class="ff-daftar-sub">@yield('sub_form')</p>@endif

        @yield('isi')
    </main>

    <footer class="ff-daftar-kaki">
        <span>{{ config('brand.didukung') }} <x-merek /></span>
        <span>{{ config('brand.tagline') }}</span>
    </footer>
</div>
@endsection
