# Prompt: 5 slide presentasi KasUmmat untuk lembaga

Salin teks di bawah garis ini ke Claude Opus. Lampirkan juga file gambar dari folder `screenshot` yang disebut di prompt.

---

Buatkan presentasi 5 slide berbahasa Indonesia untuk menawarkan aplikasi **KasUmmat** kepada pengurus masjid, TPQ, dan lembaga PCM/PRM. Audiensnya ketua, bendahara, dan sekretaris yang belum tentu akrab dengan teknologi. Nada tenang, jujur, dan tidak berlebihan.

**Tagline:** "Menjaga Amanah, Menguatkan Kepercayaan."

**Tentang produk (semua poin ini sudah ada di aplikasi):**
- Setiap lembaga punya ruang sendiri dengan alamat sendiri, misalnya `/l/nama-lembaga`. Data satu lembaga tidak tercampur dengan lembaga lain.
- Buku kas dengan beberapa akun (kas tunai dan rekening bank). Tampilan per bulan atau per minggu (Senin–Minggu). Saldo awal dan akhir dihitung otomatis. Ekspor ke Excel dan PDF.
- Tutup buku per bulan. Setelah ditutup, transaksi bulan itu hanya bisa dibaca.
- Kuitansi infaq dan sedekah bernomor seri. Setiap kuitansi punya QR untuk memeriksa keasliannya secara publik.
- Tabungan qurban dengan titipan penabung, dan zakat fitrah dengan bukti setor ke penyalur.
- Proyek sebagai kantong dana terpisah, lengkap dengan pos anggaran dan progres realisasi.
- Halaman jamaah yang bisa dibuka tanpa login. Ketua memilih seberapa rinci laporan yang terlihat: ringkasan saja, rincian transaksi, atau rincian dengan bukti (nota atau PDF). Nama donatur tidak pernah ditampilkan.
- Pengumuman, struktur takmir dengan riwayat pergantian, rapat, jadwal ibadah, dan kalender Hijriah.
- Hak akses per peran: ketua, bendahara, sekretaris, petugas kas, dan petugas jadwal.
- Unduh semua data lembaga sekaligus dalam satu berkas ZIP.

**Struktur 5 slide:**

1. **Judul dan masalah.** Judul "KasUmmat", tagline, dan satu kalimat tentang masalah yang sering dihadapi lembaga: pencatatan kas yang tersebar, laporan yang sulit dibaca jamaah, dan bukti yang sulit dicari. Gambar: `01-halaman-pusat.png`.

2. **Satu tempat untuk semua dana.** Dana dibagi dalam kas umum, tabungan qurban, dan kantong dana proyek, lengkap dengan anggaran dan realisasi tiap proyek. Gambar: `09-proyek-dan-pos-anggaran.png`.

3. **Pembukuan yang rapi.** Buku kas bulanan dan mingguan, tutup buku, ekspor Excel dan PDF, kuitansi infaq dan sedekah bernomor dengan QR, serta zakat dan qurban yang dicatat terpisah. Gambar: `07-buku-kas-bulanan.png` dan `08-buku-kas-mingguan.png`.

4. **Transparan untuk jamaah.** Halaman jamaah tanpa login, laporan yang dipilih ketua (ringkasan, rincian, atau rincian dengan bukti), dan struktur takmir yang jelas. Gambar: `03-halaman-jamaah.png`, `04-laporan-jamaah-ringkasan.png`, `12-pengaturan-laporan-jamaah.png`, dan `10-struktur-takmir.png`.

5. **Penawaran dan langkah berikutnya.** Harga: [HARGA]. Lembaga memilih modul yang dibutuhkan. Demo: [JADWAL DEMO]. Kontak: [KONTAK]. Lembaga baru bisa mendaftar sendiri lewat halaman awal bila pendaftaran sedang dibuka. Gambar: `02-halaman-masuk.png`.

**Aturan tampilan:**
- Warna mengikuti palet KasUmmat: biru tua `#0a4d68`, biru `#088395`, aqua `#05bfdb`, dan latar `#e8f7fb`.
- Maksimal 5 poin per slide, tiap poin pendek.
- Angka pada slide harus persis sama dengan yang tampak di gambar. Jangan mengarang statistik atau testimoni.
- Gambar dipakai utuh. Jangan menambahkan nama orang atau data pribadi.
- Di setiap slide, letakkan gambar di sisi kanan dan teks di sisi kiri. Pada slide 1 dan 5, teks dibuat lebih besar.
- Tandai placeholder `[HARGA]`, `[JADWAL DEMO]`, dan `[KONTAK]` dengan warna mencolok supaya mudah diganti.

**Hasil yang diminta:** file presentasi 5 slide (`.pptx`) dengan catatan pembicara singkat di setiap slide, dua sampai tiga kalimat.
