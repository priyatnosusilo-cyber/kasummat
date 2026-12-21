@extends('layouts.auth')
@section('judul', 'Kebijakan privasi')
@section('judul_form', 'Kebijakan privasi')

@section('isi')
<div class="kal-tentang" style="padding:0;font-size:14px">
    <h2>Data yang kami simpan</h2>
    <p>Nama dan email pendaftar, nama dan data dasar lembaga, serta catatan keuangan, kuitansi, jadwal, dan struktur pengurus yang dimasukkan lembaga.</p>
    <h2>Untuk apa data dipakai</h2>
    <p>Hanya untuk mengelola kas dan administrasi lembaga, menerbitkan kuitansi, menampilkan laporan kepada jamaah, dan mengirim pemberitahuan yang diminta lembaga.</p>
    <h2>Siapa yang bisa melihat</h2>
    <p>Pengurus lembaga sesuai perannya. Laporan untuk jamaah hanya menampilkan ringkasan bulan yang sudah ditutup, tanpa nama donatur. Data tidak dijual atau dibagikan kepada pihak lain.</p>
    <h2>Penyimpanan dan penghapusan</h2>
    <p>Data disimpan di database terpisah untuk setiap lembaga. Ketua dapat mengunduh semua data, dan dapat mengajukan penghapusan lembaga dengan masa tenggang 30 hari.</p>
    <h2>Akses oleh pengelola aplikasi</h2>
    <p>Pengelola aplikasi tidak membuka data lembaga secara langsung. Bila diperlukan untuk dukungan teknis, akses hanya baca, berbatas waktu, atas izin ketua, dan tercatat.</p>
    <h2>Hubungi kami</h2>
    <p>Pertanyaan tentang data: <a href="mailto:{{ config('brand.email') }}">{{ config('brand.email') }}</a> atau WhatsApp {{ config('brand.wa_tampil') }}.</p>
    <p><a href="{{ route('daftar.modul') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Kembali ke pendaftaran</a></p>
</div>
@endsection
