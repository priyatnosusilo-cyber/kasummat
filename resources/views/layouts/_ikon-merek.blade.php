{{-- Ikon tab, ikon layar utama (pintasan), dan pratinjau tautan (WhatsApp dll). Satu tempat untuk semua halaman.
     Angka ?v mengikuti waktu ubah berkas, jadi peramban memuat ulang bila logo diganti. --}}
@php
    $ik = fn (string $berkas): string => asset($berkas).'?v='.@filemtime(public_path($berkas));
@endphp
<link rel="icon" href="{{ $ik('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="192x192" href="{{ $ik('icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ $ik('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ $ik('manifest.webmanifest') }}">
<meta property="og:site_name" content="{{ config('brand.nama') }}">
<meta property="og:image" content="{{ $ik('img/og-kasummat.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
