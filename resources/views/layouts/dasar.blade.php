<!DOCTYPE html>
@php $tema = \App\Support\TemaWarna::aktif(); @endphp
<html lang="id" class="h-full antialiased" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ \App\Support\TemaWarna::PILIHAN[$tema][2] }}">
    {{-- Isi @section sudah di-escape sekali; di-decode dulu agar tidak ter-escape dua kali di judul tab. --}}
    <title>{{ ($judul ?? html_entity_decode(trim($__env->yieldContent('judul')), ENT_QUOTES)) ?: config('brand.nama') }} — {{ isset($lembaga) ? $lembaga->nama : config('brand.nama') }}</title>
    @include('layouts._ikon-merek')
    <meta property="og:title" content="{{ ($judul ?? html_entity_decode(trim($__env->yieldContent('judul')), ENT_QUOTES)) ?: config('brand.nama') }} — {{ isset($lembaga) ? $lembaga->nama : config('brand.nama') }}">
    <meta property="og:description" content="{{ config('brand.nama') }}: {{ config('brand.tagline') }}">
    @stack('kepala')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col">
    @yield('badan')
    <script src="{{ asset('js/tanggal-id.js') }}" defer></script>
</body>
</html>
