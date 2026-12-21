{{-- Pemilih berkas berbahasa Indonesia. Input asli disembunyikan; tombol dan nama berkas dipasang di sekitarnya.
     Bila kolom menerima gambar, ada tombol "Ambil foto" (kamera HP) dan gambar besar dikecilkan sebelum diunggah. --}}
@props(['kamera' => true])
@php
    $id = $attributes->get('id') ?? 'berkas-'.\Illuminate\Support\Str::random(6);
    $menerimaGambar = (bool) preg_match('/jpe?g|png|image\//i', (string) $attributes->get('accept', ''));
    $pakaiKamera = $kamera && $menerimaGambar;
@endphp
<div class="ff-berkas" data-berkas>
    <input type="file" {{ $attributes->merge(['id' => $id, 'class' => 'ff-berkas-input'])->merge($menerimaGambar ? ['data-kecilkan' => ''] : []) }}>
    @if ($pakaiKamera)
        <input type="file" id="{{ $id }}-kamera" class="ff-berkas-kamera" accept="image/*" capture="environment" tabindex="-1" aria-hidden="true">
        <label for="{{ $id }}-kamera" class="btn-garis ff-berkas-tombol">Ambil foto</label>
    @endif
    <label for="{{ $id }}" class="btn-garis ff-berkas-tombol">Pilih berkas</label>
    <span class="ff-berkas-nama" data-berkas-nama>Belum ada berkas dipilih</span>
</div>
