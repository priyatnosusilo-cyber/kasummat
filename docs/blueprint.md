# Blueprint Aplikasi Lembaga Islam (Draf v2)

Aplikasi multi-lembaga untuk masjid, lembaga ngaji, PCM, PRM, dan AUM. Condong ke Muhammadiyah, tetapi bisa dipakai lintas ormas.

Status: draf v2, memuat semua keputusan sampai 2 Desember 2026. Referensi UI dari repo AlirKas menyusul.

---

## 1. Tujuan dan ruang lingkup

- Membantu lembaga mencatat kas, infaq, sedekah, kuitansi, kalender, dan proyek dengan mudah.
- Transparan kepada jamaah lewat laporan dan kalender yang bisa dilihat semua orang.
- Tidak mencakup: zakat maal, modul santri, dan jadwal sholat harian.

## 2. Tipe lembaga dan hierarki

Tipe lembaga: Masjid, Lembaga Ngaji (TPQ, TPA, Madrasah Diniyah), PCM, PRM (ranting), dan AUM (amal usaha).

Hierarki:

```
PCM
 |- PRM (ranting)
 |   |- AUM
 |   |- Masjid
 |- AUM
 |- Masjid
```

Aturan hierarki:
- Setiap lembaga punya satu induk. PCM tidak punya induk di dalam aplikasi.
- AUM dan masjid boleh berada di bawah PCM atau PRM.
- Lingkaran (A induk B, B induk A) harus ditolak sistem.
- Ringkasan naik satu tingkat. Setiap lembaga merangkum datanya dan anak-anaknya, lalu mengirim hasilnya ke induk. Dengan begitu tidak ada angka yang dihitung dua kali.
- Induk hanya melihat ringkasan anak yang sudah diizinkan anak tersebut.

## 3. Arsitektur teknis

| Lapisan | Isi |
|---|---|
| Database pusat | Tenant, akun pendaftar, paket, modul aktif, hierarki (parent_id), tagihan manual, log akses super admin |
| Database tenant | Satu database per lembaga: kas, infaq, sedekah, kuitansi, zakat fitrah, qurban, proyek, takmir, rapat, jadwal, kajian, kalender |
| Aplikasi | Laravel, dengan Livewire atau Filament, Spatie Permission untuk role, dompdf untuk kuitansi, queue untuk export dan notifikasi |
| Multi-tenant | Paket stancl/tenancy, mode database per tenant |
| Domain | Subdomain per lembaga, misalnya `alhuda.namaapp.id` |

Migrasi dan backup:
- Satu perintah menjalankan migrasi ke semua database tenant, dengan catatan status per tenant.
- Backup harian per database.
- Tes pemulihan satu kali sebelum rilis.
- Jumlah tenant dipantau. Saat jumlahnya sudah ratusan, arsitektur ditinjau ulang.

## 4. Keamanan, privasi, dan akses super admin

- Super admin tidak membuka database tenant secara langsung. Gunakan mode support:
  - Hanya aktif atas persetujuan ketua lembaga.
  - Berlaku dengan batas waktu.
  - Bersifat baca saja.
  - Setiap akses tercatat di log dan bisa dilihat oleh ketua lembaga.
- Kebijakan privasi dan persetujuan disetujui sebelum pendaftaran.
- Audit log untuk setiap perubahan data keuangan.

Ekspor dan hapus akun:
- Tombol "Unduh semua data" menghasilkan satu file ZIP berisi Excel dan PDF.
- Hapus lembaga diajukan oleh ketua. Ada masa tenggang 30 hari, lalu database dihapus.

## 5. Modul dengan toggle on/off

| Kode | Modul | Isi utama | Syarat |
|---|---|---|---|
| Inti | Profil lembaga, hierarki, user dan role, audit log, dashboard | Selalu aktif | - |
| A1 | Jadwal imam, muadzin, dan khatib Jumat | Jadwal bulanan, rotasi, pengganti, pengingat | - |
| A2 | Jadwal kajian | Tema, pemateri, tempat, waktu, materi, status hadir | - |
| B1 | Laporan kas | Akun kas dan bank, transaksi masuk dan keluar, kategori, rekap bulanan, tutup buku | - |
| B2 | Kuitansi infaq dan sedekah | Nomor seri, PDF, QR verifikasi, void dengan alasan, materai | B1 |
| B3 | Tabungan qurban (titipan) | Penabung, setoran, target harga, status, pengembalian dana | B1 |
| B4 | Proyek | Kantong dana terpisah. Tipe: umum, kurban, dan zakat fitrah | B1 |
| C1 | Struktur takmir | Periode, jabatan, bidang, SK masa bakti | - |
| C2 | Ringkasan rapat | Agenda, peserta, keputusan, tindak lanjut dan tenggat | - |
| D1 | Kalender ormas | Agenda dan hari besar sesuai preset ormas, default KHGT | - |
| D2 | Kalender umum | Libur nasional, hari besar, agenda lintas ormas | - |

Aturan toggle dan paket:
- Mematikan modul hanya menyembunyikan menu dan route. Data tidak dihapus.
- Modul yang bergantung pada modul lain tidak bisa diaktifkan tanpa syaratnya.
- MVP tanpa payment gateway. Paket hanya menyalakan atau mematikan modul. Pembayaran manual lewat transfer, dan admin mengaktifkan modul setelah pembayaran diterima.

## 6. Detail modul

### B1. Laporan kas
- Akun kas dan bank per lembaga.
- Transaksi masuk dan keluar dengan kategori, tanggal, jumlah, keterangan, dan lampiran bukti.
- Rekap bulanan dan tutup buku. Setelah ditutup, data hanya bisa dibaca.
- Laporan bisa dibagikan ke jamaah lewat tautan atau QR, dengan versi ringkas.
- Format laporan mengacu ke standar akuntansi entitas nirlaba (PSAK 45).

### B2. Kuitansi infaq dan sedekah
- Nomor seri per lembaga dan per jenis, misalnya `KWT/[kode]/2026/000001`.
- PDF berisi kop lembaga, nama donatur (boleh anonim), jumlah, terbilang, tanggal, tanda tangan bendahara, dan QR verifikasi.
- Kuitansi tidak bisa diedit. Kesalahan dikoreksi dengan void beserta alasan, lalu diterbitkan nomor baru.
- Materai: tarif Rp10.000. Ambang nominal kuitansi yang wajib materai disimpan sebagai pengaturan, bukan ditulis di kode.
- Kuitansi bisa dibagikan langsung lewat WhatsApp.

### B3. Tabungan qurban (titipan)
- Dana penabung dicatat sebagai titipan, bukan pendapatan lembaga, sampai hewan dibeli.
- Laporan qurban dipisah dari laporan kas umum.
- Hewan yang dibeli dari dana titipan dicatat sebagai pengeluaran di proyek kurban (B4). Saldo titipan penabung berkurang sesuai porsinya.
- Jika penabung membatalkan, dana dikembalikan utuh.

### B4. Proyek
- Proyek adalah kantong dana terpisah di dalam buku kas yang sama.
- Isi proyek: nama, tipe, periode, target anggaran, penanggung jawab, dan status (rencana, berjalan, selesai, ditutup).
- Tipe umum: renovasi bangunan, kegiatan Ramadhan. Alur: terima infaq untuk proyek (kuitansi mencantumkan nama proyek), catat pengeluaran dengan bukti, lalu tutup proyek.
- Tipe kurban: pembelian hewan, biaya pemotongan, dan pembagian daging. Hewan dari dana titipan dicatat di sini. Sisa dana titipan tidak masuk kas umum, tetapi dikembalikan ke penabung.
- Tipe zakat fitrah: lihat bagian 7.
- Saat proyek umum ditutup, sisa dana dipindah ke kas umum lewat jurnal pemindahan yang disetujui ketua atau bendahara.
- Dana yang penyumbangnya menentukan tujuan tertentu ditandai sebagai terikat tujuan. Sisanya tidak boleh dipindah tanpa konfirmasi.
- Laporan: anggaran dibandingkan realisasi per proyek, plus saldo akhir dan laporan penutupan.

### C1. Struktur takmir
- Periode kepengurusan, jabatan, bidang, dan SK masa bakti.
- Riwayat pergantian pengurus.

### C2. Ringkasan rapat
- Agenda, peserta, keputusan, tindak lanjut, dan tenggat.
- Status tindak lanjut: belum, berjalan, selesai.

### A1. Jadwal imam, muadzin, dan khatib Jumat
- Jadwal bulanan per jenis: imam sholat, muadzin, khatib Jumat, dan imam Jumat.
- Rotasi otomatis, catatan pengganti, dan pengingat lewat email atau WhatsApp (opsional).

### A2. Jadwal kajian
- Kajian rutin (harian, pekanan, bulanan) atau insidental.
- Tema, pemateri, lokasi, materi yang bisa diunggah, dan status hadir.

### D1 dan D2. Kalender
- D1 kalender ormas: agenda dan hari besar sesuai preset ormas tenant. Default KHGT.
- D2 kalender umum: libur nasional, hari besar, dan agenda lintas ormas.
- Kedua sumber bisa aktif bersamaan.
- Setiap tenant memilih sistem Hijriah: KHGT (default) atau kalender pemerintah (Kemenag). Pilihan ini berlaku di seluruh modul.

## 7. Zakat fitrah (tipe khusus di B4)

Ruang lingkup: zakat fitrah saja. Zakat maal tidak termasuk.

Penyalur:
- Default: KLL Sukorejo (Lazismu). Pilihan ini berlaku untuk lembaga di bawah PCM Sukorejo.
- Nomor mandat dari penyalur dicatat di pengaturan lembaga.
- Masjid Al Huda sudah memiliki mandat untuk menerima zakat fitrah.

Alur:
1. Pengurus mencatat penerimaan zakat fitrah: nama muzakki, jumlah jiwa, dan nilainya. Kuitansi zakat langsung dibuat.
2. Saldo zakat terkumpul tampil di layar utama.
3. Saat uang disetor ke penyalur, pengurus mencatat tanggal, jumlah, dan bukti setor. Saldo kembali nol.
4. Saldo zakat tidak pernah masuk kas umum.
5. Laporan zakat per periode bisa dicetak.

Catatan:
- Kuitansi zakat terpisah dari kuitansi infaq dan sedekah, dan mencantumkan nama penyalur.
- Laporan zakat mengikuti PSAK 109 tentang akuntansi zakat, infaq, dan sedekah.
- PCM melihat rekap setoran zakat dari PRM dan masjid di bawahnya.

## 8. Kalender dan KHGT

- KHGT sebagai default untuk semua tenant baru.
- Tanggal Hijriah ditampilkan dengan keterangan KHGT.
- Halaman "Tentang KHGT": penjelasan singkat cara perhitungannya, perbedaan dengan kalender pemerintah, dan sumber resmi untuk bacaan lanjutan.
- Kalender tahunan bisa diunduh dan dibagikan.
- Pengumuman tanggal penting (Idul Fitri, Idul Adha, awal bulan Hijriah) memakai keterangan sistem Hijriah yang aktif.
- Pilihan sistem Hijriah tetap terlihat jelas. Promosi KHGT dilakukan lewat edukasi, bukan dengan menyembunyikan pilihan lain.

## 9. Peran dan hak akses

| Peran | Lihat | Input | Ubah pengaturan | Tutup buku |
|---|---|---|---|---|
| Super admin (platform) | Hanya lewat mode support | Tidak | Tidak | Tidak |
| Ketua | Semua | Ya | Ya | Ya |
| Bendahara | Kas, kuitansi, proyek, qurban, zakat | Ya | Sebagian | Ya |
| Sekretaris | Takmir, rapat, kalender | Ya | Sebagian | Tidak |
| Petugas kas | Kas, kuitansi | Ya | Tidak | Tidak |
| Petugas jadwal | Jadwal imam, kajian, kalender | Ya | Tidak | Tidak |
| Anggota atau jamaah | Laporan publik, kalender, pengumuman | Tidak | Tidak | Tidak |

Ketua lembaga selalu bisa mengatur peran dan memberi izin mode support.

## 10. Antarmuka untuk masyarakat awam

Prinsip:
- Bahasa Indonesia sehari-hari. Contoh: "Catat uang masuk", bukan "Tambah transaksi".
- Tombol besar, huruf jelas, kontras tinggi, dan nyaman di HP.
- Setiap halaman hanya punya satu tujuan utama.
- Setiap halaman punya penjelasan satu kalimat di bagian atas.

Dua tampilan:
- Jamaah: melihat kalender, laporan kas ringkas, pengumuman, dan jadwal. Tanpa login rumit.
- Pengurus: mencatat kas, infaq, sedekah, kuitansi, zakat, dan proyek. Lebih banyak menu, tetapi tetap sederhana.

Beranda:
- Kartu besar sesuai modul yang aktif. Modul yang dimatikan kartunya hilang.
- Maksimal empat kartu utama, misalnya Kas, Infaq dan Sedekah, Kalender, dan Proyek.

Alur mencatat:
- Pilih jenis dengan ikon, isi angka, lalu simpan. Tidak lebih dari tiga langkah.

Referensi: UI mengikuti arah AlirKas. Repo AlirKas akan dikirim kemudian.

## 11. Alur pendaftaran lembaga

1. Daftar: nama lembaga, tipe, induk (PCM, PRM, atau AUM tergantung tipe), ormas, dan sistem Hijriah (default KHGT).
2. Isi koordinat dan data dasar lembaga.
3. Pilih modul yang diaktifkan.
4. Untuk zakat fitrah: pilih penyalur (default KLL Sukorejo) dan isi nomor mandat.
5. Sistem membuat database tenant, menjalankan migrasi, dan mengisi data awal (kategori kas, role, preset kalender).
6. Subdomain aktif. Pengurus diundang lewat email.

## 12. Tahapan

- Tahap 1 (MVP): tenancy, hierarki, toggle modul dan paket manual, kas (B1), kuitansi infaq dan sedekah dengan materai (B2), kalender KHGT dengan halaman "Tentang KHGT", tampilan jamaah, serta ekspor data dan hapus akun.
- Tahap 2: jadwal imam, muadzin, khatib Jumat (A1), jadwal kajian (A2), proyek umum dan zakat fitrah (B4).
- Tahap 3: tabungan qurban titipan (B3), proyek kurban (B4), struktur takmir (C1), ringkasan rapat (C2), dan kalender umum (D2).

## 13. Keputusan yang sudah diambil

- Hierarki PCM, PRM, dan AUM. AUM boleh di bawah PCM atau PRM.
- Zakat maal tidak termasuk. Zakat fitrah lewat penyalur berizin, dengan KLL Sukorejo sebagai default.
- Infaq dan sedekah termasuk.
- Tabungan qurban berstatus titipan. Hewan dari titipan dicatat di proyek kurban.
- Proyek Idul Adha adalah proyek kurban (pelaksanaan kurban).
- Modul santri dan jadwal sholat harian tidak termasuk.
- KHGT sebagai default, dengan pilihan lain tetap tersedia.
- Saldo proyek umum bisa masuk kas umum. Dana zakat dan dana titipan tidak pernah masuk kas umum. Dana terikat tujuan perlu konfirmasi.
- KLL Sukorejo menjadi pilihan penyalur, bukan tenant.
- Tarif materai Rp10.000.
- Migrasi dan backup per tenant. MVP tanpa payment gateway. Ekspor data dan hapus akun dengan masa tenggang 30 hari.

## 14. Hal yang masih terbuka

1. Ambang nominal kuitansi yang wajib materai, untuk diisi sebagai pengaturan.
2. Referensi UI dari repo AlirKas, akan dikirim oleh Susilo.
3. Review blueprint oleh Susilo sebelum tahap pengembangan dimulai.
