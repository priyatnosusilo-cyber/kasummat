# Kas-UMMAT

Menjaga Amanah, Menguatkan Kepercayaan.

Aplikasi kas dan infaq untuk masjid, lembaga ngaji, PCM, PRM, dan AUM. Dibangun untuk lembaga kecil yang masih memakai buku tulis, tanpa staf IT dan tanpa anggaran langganan. Setiap lembaga memakai database sendiri (stancl/tenancy) dan dibuka di alamat `/l/{kode}/...`, misalnya `/l/alhuda/beranda`. Pendaftaran lembaga ada di halaman utama.

Kas-UMMAT is an open source cash and donation bookkeeping app for mosques and Islamic schools in Indonesia. Each institution gets its own isolated database. It is built for small community institutions that still keep paper ledgers, have no IT staff, and cannot pay for commercial software.

## Yang sudah jalan

- Kas masuk dan keluar per lembaga, dengan bukti transaksi
- Kuitansi infaq bernomor, lengkap dengan QR verifikasi untuk pemberi infaq
- Kalender Hijriah KHGT dan pasaran Jawa (lihat `KALENDER-KHGT.md`)
- Laporan keuangan dan ekspor data per lembaga
- Modul proyek yang terpisah dari kas umum, misalnya renovasi atau kegiatan Ramadhan
- Tabungan qurban berstatus titipan
- Multi lembaga dengan isolasi data penuh antar tenant

## Stack

Laravel, MySQL atau MariaDB, Blade, Vite. Berjalan di VPS kecil maupun XAMPP di komputer sendiri.

## Menjalankan

```powershell
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port=8010
```

Sesuaikan `DB_*` dan `APP_URL` di `.env`. `PENDAFTARAN_TERBUKA=false` menutup pendaftaran lembaga baru. Dokumen acuan fitur ada di `docs/blueprint.md`.

Setelah menambah migrasi tenant, jalankan juga:

```powershell
php artisan tenants:migrate --force
```

## Penjadwalan (di server)

Perintah terjadwal dijalankan oleh `schedule:run` setiap menit, misalnya lewat cron:

```
* * * * * cd /var/www/kasummat && php artisan schedule:run >> /dev/null 2>&1
```

Perintah `lembaga:hapus-kadaluarsa` berjalan tiap hari pukul 02.00 dan menghapus lembaga yang masa tenggangnya sudah lewat.

## Tes

```powershell
php artisan test
```

Tes membuat dan menghapus database lembaga di MySQL dengan awalan `kasummat_test_t_`, jadi pengguna database perlu hak `CREATE` dan `DROP` untuk awalan itu.

## Memperbarui server

Server menarik kode dari repo ini. Urutannya:

1. Di laptop: `php artisan test` sampai lulus semua. Bila CSS/JS berubah, `npm run build` dulu, karena `public/build` ikut repo (server tidak punya Node).
2. `git commit` lalu `git push`.
3. Di server: `sudo kasummat-perbarui`. Perintah ini mengambil cadangan basis data, menarik kode, menjalankan `composer install` bila pustaka berubah, migrasi pusat dan lembaga, membangun ulang cache, memuat ulang PHP-FPM, lalu mengecek situs. `sudo kasummat-perbarui --cek` hanya menampilkan commit yang belum terpasang.

Skripnya ada di `deploy/kasummat-perbarui.sh`. Bila skrip itu berubah, pasang ulang dengan `sudo install -m 755 /var/www/kasummat/deploy/kasummat-perbarui.sh /usr/local/bin/kasummat-perbarui`.

## Data lembaga

Repo ini hanya berisi kode. Berkas dan database milik lembaga (`storage/tenant*`, cadangan, dan hasil ekspor) tidak ikut dipublikasikan.

## Lisensi

MIT. Lihat berkas `LICENSE`.

## Kontribusi

Laporan masalah dan usulan lewat GitHub Issues dipersilakan. Aplikasi ini dipakai lembaga nyata, jadi perubahan yang menyentuh pembukuan diuji dulu dengan `php artisan test` sebelum diajukan.
