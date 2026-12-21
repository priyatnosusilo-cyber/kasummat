{{-- Kerangka tampilan jamaah: publik, tanpa login, satu kolom terpusat. --}}
@extends('layouts.dasar')

@section('badan')
<div class="ff-daftar">
    {{-- Halaman yang menaruh tombol pengurus di dalam kartu tidak memakai kepala ini. --}}
    @sectionMissing('tombol_di_kartu')
    {{-- Kepala selebar kartu di bawahnya, supaya tepi kiri dan kanannya segaris. --}}
    <header class="ff-daftar-top" style="display:flex;justify-content:space-between;align-items:center;gap:12px;max-width:none;width:min(820px, calc(100vw - 32px));padding:18px 0 0">
        {{-- Halaman yang sudah menampilkan logo dan nama di dalam kartu tidak mengulanginya di kepala. --}}
        @sectionMissing('identitas_di_kartu')
            <span class="ff-daftar-merek" style="min-width:0">
                @if (\App\Support\LogoLembaga::ada())<img src="{{ route('lembaga.logo') }}" alt="" style="width:40px;height:40px;flex:none;object-fit:contain">@endif
                @yield('merek')
            </span>
        @else
            <span></span>
        @endif
        @if (auth()->check())
            <a href="{{ route('beranda') }}" class="btn-garis" style="min-height:40px;display:inline-flex;align-items:center;white-space:nowrap">Beranda pengurus</a>
        @else
            <a href="{{ route('masuk') }}" class="btn-garis" style="min-height:40px;display:inline-flex;align-items:center;white-space:nowrap">Masuk pengurus</a>
        @endif
    </header>
    @endif
    <main class="ff-daftar-kartu" style="width:min(820px, calc(100vw - 32px));@hasSection('tombol_di_kartu')margin-top:18px;@endif">
        @yield('isi')
    </main>
    <footer class="ff-daftar-kaki">
        <span>{{ config('brand.didukung') }} <x-merek /></span>
        <span>{{ config('brand.tagline') }}</span>
    </footer>
</div>
@endsection
