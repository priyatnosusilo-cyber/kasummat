{{--
    Kerangka halaman pusat/masuk: panel merek (kiri di desktop, pita di atas di HP) + kartu form.
    Section: judul_form (h1), sub_form (kalimat pengantar), isi (form), kaki (tautan di bawah form).
--}}
@extends('layouts.dasar')

@section('badan')
<main class="ff-auth">
    <section class="ff-auth-merek" aria-label="{{ config('brand.nama') }}">
        <div class="ff-auth-merek-isi">
            <div class="ff-auth-wordmark"><img class="ff-logo-img" src="{{ asset('img/logo-ikon-putih.png') }}" alt="" aria-hidden="true"><x-merek /></div>
            <p class="ff-auth-tagline">{{ config('brand.tagline') }}</p>
            <ul class="ff-auth-poin">
                <li><x-ikon nama="kas" /><span>Buku kas dan rekap bulanan siap cetak</span></li>
                <li><x-ikon nama="tagihan" /><span>Kuitansi infaq dan sedekah bernomor seri</span></li>
                <li><x-ikon nama="kalender" /><span>Kalender Hijriah dan tampilan jamaah</span></li>
            </ul>
        </div>
        <svg class="ff-auth-ombak" viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 30c60-26 110 26 170 0s120-26 230 8v22H0Z" fill="rgba(255,255,255,.06)" />
            <path d="M0 42c70-22 120 18 190-2s130-14 210 10v10H0Z" fill="rgba(255,255,255,.08)" />
        </svg>
    </section>

    <section class="ff-auth-form">
        <div class="ff-auth-kartu">
            <h1>@yield('judul_form')</h1>
            @hasSection('sub_form')<p class="ff-auth-sub">@yield('sub_form')</p>@endif
            @yield('isi')
            @hasSection('kaki')<div class="ff-auth-kaki">@yield('kaki')</div>@endif
        </div>
        <div class="ff-powered ff-kaki-merek">
            <div class="ff-powered-merek">
                <span class="ff-powered-teks">{{ config('brand.didukung') }} <x-merek /></span>
                <span class="ff-powered-tag">{{ config('brand.tagline') }}</span>
            </div>
        </div>
    </section>
</main>
@endsection
