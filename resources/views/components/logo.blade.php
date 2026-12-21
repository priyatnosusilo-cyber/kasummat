{{-- Merek teks KasUmmat. Prop: terang = teks putih, kecil = ukuran kecil, tagline = tampilkan tagline. --}}
@props(['terang' => false, 'kecil' => false, 'tagline' => false])
<span {{ $attributes->merge(['class' => 'inline-flex flex-col font-bold ' . ($terang ? 'text-white' : 'text-deep')]) }}>
    <span class="logo-teks tracking-tight {{ $kecil ? 'text-sm' : 'text-xl' }}">{{ config('brand.nama') }}</span>
    @if ($tagline)<span class="text-[11px] font-normal opacity-80">{{ config('brand.tagline') }}</span>@endif
</span>
