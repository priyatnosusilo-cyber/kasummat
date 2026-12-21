@extends('layouts.app')
@section('judul', 'Tentang KHGT')
@section('subjudul', 'Jadwal · Kalender Hijriah Global Tunggal')
@section('kembali', route('kalender'))
@section('kembali_teks', 'Kalender')

@section('isi')
<div class="kal-tentang">
    <p class="kal-lead">KHGT (Kalender Hijriah Global Tunggal) adalah sistem kalender Hijriah yang dipakai sebagai acuan di aplikasi ini. Tanggal Hijriah ditampilkan dengan keterangan KHGT.</p>

    <h2>Penjelasan resmi Muhammadiyah</h2>
    <ul style="list-style:disc;padding-left:22px;display:grid;gap:8px;margin:8px 0">
        <li>KHGT adalah kalender Hijriah berdasarkan metode hisab hakiki kontemporer yang digunakan secara global oleh Persyarikatan Muhammadiyah. <a href="https://khgt.muhammadiyah.or.id/" target="_blank" rel="noopener">khgt.muhammadiyah.or.id</a></li>
        <li>Prinsip utama: satu hari memiliki satu tanggal yang sama di seluruh dunia. <a href="https://khgt.muhammadiyah.or.id/" target="_blank" rel="noopener">khgt.muhammadiyah.or.id</a></li>
        <li>Dalam penentuan awal bulan kamariah, hisab memiliki kedudukan yang sama dengan rukyat. Seluruh permukaan bumi dipandang sebagai satu kesatuan matlak. <a href="https://khgt.muhammadiyah.or.id/" target="_blank" rel="noopener">khgt.muhammadiyah.or.id</a></li>
        <li>Kriteria awal bulan: bulan baru dimulai apabila di suatu tempat di dunia, sebelum pukul 24.00 UT, sudah terpenuhi elongasi minimal 8 derajat dan tinggi hilal minimal 5 derajat saat matahari terbenam. <a href="https://khgt.muhammadiyah.or.id/" target="_blank" rel="noopener">khgt.muhammadiyah.or.id</a></li>
        <li>Durasi satu bulan kamariah tidak kurang dari 29 hari dan tidak lebih dari 30 hari. <a href="https://khgt.muhammadiyah.or.id/" target="_blank" rel="noopener">khgt.muhammadiyah.or.id</a></li>
        <li>Pengesahan KHGT diusulkan melalui Musyawarah Nasional Tarjih. Penetapan 1 Syawal 1447 H merujuk pada keputusan Munas XXXII Tarjih tentang KHGT. <a href="https://muhammadiyah.or.id/2026/03/berdasarkan-kalender-hijriah-global-tunggal-1-syawal-1447-h-jatuh-pada-20-maret-2026/" target="_blank" rel="noopener">muhammadiyah.or.id, 12 Maret 2026</a></li>
        <li>Contoh penetapan: 1 Syawal 1447 H ditetapkan jatuh pada Jumat Legi, 20 Maret 2026 M. <a href="https://muhammadiyah.or.id/2026/03/berdasarkan-kalender-hijriah-global-tunggal-1-syawal-1447-h-jatuh-pada-20-maret-2026/" target="_blank" rel="noopener">muhammadiyah.or.id, 12 Maret 2026</a></li>
        <li>Pimpinan Muhammadiyah menyatakan tahun pertama penerapan KHGT wajar diwarnai dinamika dan pertanyaan dari masyarakat. <a href="https://muhammadiyah.or.id/2026/02/kalender-hijriah-global-tunggal-gagasan-lama-yang-kini-menjadi-realistis/" target="_blank" rel="noopener">muhammadiyah.or.id, 21 Februari 2026</a></li>
    </ul>
    <p class="kal-catatan">Penjelasan di atas dikutip dari situs resmi Muhammadiyah, diakses 7 Desember 2026. Bila ada perubahan di situs resmi, teks ini perlu diperbarui.</p>

    <h2>Kalender pemerintah</h2>
    <p>Lembaga yang memilih kalender pemerintah (Kemenag) akan melihat tanggal KHGT, karena data kalender pemerintah belum tersedia di aplikasi ini.</p>

    <p><a href="{{ route('kalender') }}" class="btn-garis">Kembali ke kalender</a></p>
</div>
@endsection
