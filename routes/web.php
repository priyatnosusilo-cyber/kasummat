<?php

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\AgendaKalenderController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\InfaqBarangController;
use App\Http\Controllers\InfaqPendidikanController;
use App\Http\Controllers\JadwalIbadahController;
use App\Http\Controllers\JadwalRamadanController;
use App\Http\Controllers\JamaahController;
use App\Http\Controllers\DataJamaahController;
use App\Http\Controllers\AbsenGuruController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\QurbanController;
use App\Http\Controllers\TandaTerimaQurbanController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\ProyekController;
use App\Http\Controllers\ZakatController;
use App\Http\Controllers\LembagaController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\RapatController;
use App\Http\Controllers\KuitansiController;
use App\Http\Controllers\VerifikasiKuitansiController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\TakmirController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\ModulController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Middleware\BagikanLembaga;
use App\Http\Middleware\IsolasiSesi;
use App\Http\Middleware\PendaftaranTerbuka;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByPath;

// Pusat: halaman awal dan pendaftaran lembaga (hanya bila pendaftaran dibuka).
Route::middleware(['web', PendaftaranTerbuka::class])->group(function () {
    Route::get('daftar', [PendaftaranController::class, 'mulai'])->name('daftar');
    Route::get('daftar/akun', [PendaftaranController::class, 'akun'])->name('daftar.akun');
    Route::post('daftar/akun', [PendaftaranController::class, 'simpanAkun'])->name('daftar.akun.simpan');
    Route::get('daftar/lembaga', [PendaftaranController::class, 'lembaga'])->name('daftar.lembaga');
    Route::post('daftar/lembaga', [PendaftaranController::class, 'simpanLembaga'])->name('daftar.lembaga.simpan');
    Route::get('daftar/modul', [PendaftaranController::class, 'modul'])->name('daftar.modul');
    Route::post('daftar/modul', [PendaftaranController::class, 'simpan'])->name('daftar.simpan');
});

Route::middleware('web')->group(function () {
    Route::get('/', [\App\Http\Controllers\PusatController::class, 'index'])->name('pusat');
    Route::get('masuk-lembaga', [\App\Http\Controllers\PusatController::class, 'masuk'])->middleware('throttle:20,1')->name('pusat.masuk');
});

// Lembaga: setiap lembaga dibuka di /l/{kode}/... dan memakai database sendiri.
Route::prefix('l/{tenant}')
    ->middleware([
        'web',
        InitializeTenancyByPath::class,
        BagikanLembaga::class,
        IsolasiSesi::class,
        \App\Http\Middleware\MasukKunciHp::class,
        \App\Http\Middleware\TolakPenggunaNonaktif::class,
    ])
    ->group(function () {
        // Alamat lembaga: bagi yang belum masuk, buka halaman depan publik bila ketua mengaktifkannya; selain itu ke login lewat beranda.
        Route::get('/', fn () => (! auth()->check() && \App\Support\HalamanPublik::halamanDepan())
            ? redirect()->route('jamaah')
            : redirect()->route('beranda'));

        Route::get('masuk', [MasukController::class, 'create'])->name('masuk');
        Route::post('masuk', [MasukController::class, 'store'])->name('masuk.simpan');
        Route::post('keluar', [MasukController::class, 'destroy'])->name('keluar');

        // Kunci HP: tautan sekali pakai dari ketua. Dibuka (GET) hanya menampilkan konfirmasi, supaya
        // pratinjau tautan di WhatsApp tidak memakai tautannya; dipasang lewat tombol (POST).
        Route::middleware('throttle:20,1')->group(function () {
            Route::get('kunci/{token}', [\App\Http\Controllers\KunciHpController::class, 'buka'])->name('kunci-hp.buka');
            Route::post('kunci/{token}', [\App\Http\Controllers\KunciHpController::class, 'pasang'])->name('kunci-hp.pasang');
        });
        Route::get('logo-lembaga', [LembagaController::class, 'logo'])->name('lembaga.logo');

        Route::middleware('auth')->group(function () {
            Route::get('beranda', [BerandaController::class, 'index'])->name('beranda');

            // Semua pengguna: ganti kata sandi sendiri (wajib mengisi kata sandi lama).
            Route::get('akun/kata-sandi', [AkunController::class, 'sandi'])->name('akun.sandi');
            Route::put('akun/kata-sandi', [AkunController::class, 'ubahSandi'])->middleware('throttle:6,1')->name('akun.sandi.ubah');

            Route::middleware('role:ketua')->group(function () {
                Route::put('pengguna/{pengguna}/kata-sandi', [PenggunaController::class, 'resetSandi'])->name('pengguna.sandi')->whereNumber('pengguna');
                Route::put('pengguna/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])->name('pengguna.status')->whereNumber('pengguna');
                Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.daftar');
                Route::post('pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.simpan');
                Route::put('pengguna/{pengguna}', [PenggunaController::class, 'ubah'])->name('pengguna.ubah');
                Route::delete('pengguna/{pengguna}', [PenggunaController::class, 'hapus'])->name('pengguna.hapus')->whereNumber('pengguna');
                Route::post('pengguna/{pengguna}/kunci-hp/tautan', [\App\Http\Controllers\KunciHpController::class, 'buatTautan'])->name('kunci-hp.tautan')->whereNumber('pengguna');
                Route::post('pengguna/{pengguna}/kunci-hp/otomatis', [\App\Http\Controllers\KunciHpController::class, 'otomatis'])->name('kunci-hp.otomatis')->whereNumber('pengguna');
                Route::delete('kunci-hp/{kunci}', [\App\Http\Controllers\KunciHpController::class, 'cabut'])->name('kunci-hp.cabut')->whereNumber('kunci');
                Route::get('lembaga/pengaturan', [LembagaController::class, 'pengaturan'])->name('lembaga.pengaturan');
                Route::get('lembaga/ekspor', [LembagaController::class, 'ekspor'])->name('lembaga.ekspor');
                Route::post('lembaga/warna', [LembagaController::class, 'simpanWarna'])->name('lembaga.warna.simpan');
                Route::put('lembaga/data', [LembagaController::class, 'simpanData'])->name('lembaga.data.simpan');
                Route::post('lembaga/logo', [LembagaController::class, 'simpanLogo'])->name('lembaga.logo.simpan');
                Route::post('lembaga/unit', [LembagaController::class, 'simpanUnit'])->name('lembaga.unit.simpan');
                Route::put('lembaga/unit/{unit}', [LembagaController::class, 'ubahUnit'])->whereNumber('unit')->name('lembaga.unit.ubah');
                Route::delete('lembaga/unit/{unit}', [LembagaController::class, 'hapusUnit'])->whereNumber('unit')->name('lembaga.unit.hapus');
                Route::post('lembaga/unit-kegiatan', [LembagaController::class, 'simpanUnitKegiatan'])->name('lembaga.unit-kegiatan.simpan');
                Route::post('lembaga/halaman-publik', [LembagaController::class, 'simpanHalamanPublik'])->name('lembaga.halaman-publik.simpan');
                Route::post('lembaga/laporan-jamaah', [LembagaController::class, 'simpanLaporanJamaah'])->name('lembaga.laporan-jamaah.simpan');
                Route::delete('lembaga/logo', [LembagaController::class, 'hapusLogo'])->name('lembaga.logo.hapus');
                Route::post('lembaga/hapus', [LembagaController::class, 'ajukanHapus'])->name('lembaga.hapus');
                Route::delete('lembaga/hapus', [LembagaController::class, 'batalHapus'])->name('lembaga.batal-hapus');

                Route::get('modul', [ModulController::class, 'index'])->name('modul');
                Route::put('modul', [ModulController::class, 'update'])->name('modul.simpan');
            });
        });

        Route::middleware('modul:D1,D2')->group(function () {
            Route::get('kalender', [KalenderController::class, 'index'])->name('kalender');
            Route::get('kalender/tentang-khgt', [KalenderController::class, 'tentang'])->name('kalender.khgt');
        });

        // Dashboard keuangan: total dana dari seluruh akun, tabungan qurban, zakat fitrah, dan dana per proyek (hanya baca).
        Route::middleware(['auth', 'modul:B1', 'tab:keuangan'])
            ->get('keuangan', [KeuanganController::class, 'index'])->name('keuangan.dashboard');

        // Akuntansi: jurnal, buku besar, neraca saldo, dan laporan ISAK 35 dari buku kas (hanya baca). Ketua dan bendahara.
        Route::middleware(['auth', 'modul:B1', 'tab:akuntansi', 'role:ketua|bendahara'])->prefix('akuntansi')->group(function () {
            Route::get('/', [\App\Http\Controllers\AkuntansiController::class, 'indeks'])->name('akuntansi');
            Route::get('jurnal', [\App\Http\Controllers\AkuntansiController::class, 'jurnal'])->name('akuntansi.jurnal');
            Route::get('buku-besar', [\App\Http\Controllers\AkuntansiController::class, 'bukuBesar'])->name('akuntansi.buku-besar');
            Route::get('neraca-saldo', [\App\Http\Controllers\AkuntansiController::class, 'neracaSaldo'])->name('akuntansi.neraca-saldo');
            Route::get('posisi-keuangan', [\App\Http\Controllers\AkuntansiController::class, 'posisi'])->name('akuntansi.posisi');
            Route::get('perubahan-aset-neto', [\App\Http\Controllers\AkuntansiController::class, 'perubahan'])->name('akuntansi.perubahan');
            Route::get('ekspor/{format}/{laporan}', [\App\Http\Controllers\AkuntansiController::class, 'ekspor'])->whereIn('format', ['xlsx', 'pdf'])->name('akuntansi.ekspor');
        });

        // B1: buku kas. Pencatatan untuk ketua, bendahara, dan petugas kas; tutup buku dan pengaturan untuk ketua dan bendahara.
        Route::middleware(['auth', 'modul:B1', 'tab:kas'])->group(function () {
            Route::get('kas', [KasController::class, 'index'])->name('kas');
            Route::get('kas/ekspor/{format}', [KasController::class, 'ekspor'])->whereIn('format', ['xlsx', 'pdf'])->name('kas.ekspor');
            Route::get('kas/transaksi/{transaksi}/bukti', [KasController::class, 'bukti'])->name('kas.bukti');

            Route::middleware('role:ketua|bendahara|petugas-kas')->group(function () {
                Route::get('kas/transaksi/baru', [KasController::class, 'tambahForm'])->name('kas.baru');
                Route::post('kas/transaksi', [KasController::class, 'simpan'])->name('kas.simpan');
                Route::get('kas/transaksi/{transaksi}/ubah', [KasController::class, 'ubahForm'])->name('kas.ubah');
                Route::put('kas/transaksi/{transaksi}', [KasController::class, 'ubah'])->name('kas.simpan.ubah');
                // Kuitansi untuk kas masuk yang sudah tercatat (tanpa mencatat kas lagi).
                Route::middleware(['modul:B2', 'tab:kuitansi'])->group(function () {
                    Route::get('kas/transaksi/{transaksi}/kuitansi', [KasController::class, 'kuitansiForm'])->name('kas.kuitansi');
                    Route::post('kas/transaksi/{transaksi}/kuitansi', [KasController::class, 'kuitansiSimpan'])->name('kas.kuitansi.simpan');
                });
            });

            // Membatalkan transaksi yang salah catat: hanya ketua.
            Route::delete('kas/transaksi/{transaksi}', [KasController::class, 'batalkan'])->middleware('role:ketua')->name('kas.batalkan');

            // Pindah dana antar pos dan proyek: hanya ketua, alasan wajib, tercatat di laporan.
            Route::middleware('role:ketua')->group(function () {
                Route::get('kas/pindah', [KasController::class, 'pindahForm'])->name('kas.pindah');
                Route::post('kas/pindah', [KasController::class, 'pindahSimpan'])->name('kas.pindah.simpan');
                Route::delete('kas/pindah/{pindah}', [KasController::class, 'pindahHapus'])->whereNumber('pindah')->name('kas.pindah.hapus');
                Route::post('kas/pinjaman/{pinjaman}/ikhlas', [PinjamanController::class, 'ikhlaskan'])->whereNumber('pinjaman')->name('kas.pinjaman.ikhlas');
            });

            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::get('kas/mutasi', [KasController::class, 'mutasiForm'])->name('kas.mutasi');
                Route::post('kas/mutasi', [KasController::class, 'mutasiSimpan'])->name('kas.mutasi.simpan');
                Route::delete('kas/mutasi/{mutasi}', [KasController::class, 'mutasiHapus'])->whereNumber('mutasi')->name('kas.mutasi.hapus');
                Route::get('kas/pinjaman/{pinjaman}/kartu', [PinjamanController::class, 'kartu'])->whereNumber('pinjaman')->name('kas.pinjaman.kartu');
                Route::get('kas/pinjaman/{pinjaman}/akad', [PinjamanController::class, 'akad'])->whereNumber('pinjaman')->name('kas.pinjaman.akad');
                Route::get('kas/pinjaman', [PinjamanController::class, 'index'])->name('kas.pinjaman');
                Route::post('kas/pinjaman', [PinjamanController::class, 'simpan'])->name('kas.pinjaman.simpan');
                Route::put('kas/pinjaman/{pinjaman}/catatan', [PinjamanController::class, 'catatan'])->whereNumber('pinjaman')->name('kas.pinjaman.catatan');
                Route::post('kas/pinjaman/{pinjaman}/bayar', [PinjamanController::class, 'bayar'])->whereNumber('pinjaman')->name('kas.pinjaman.bayar');
                Route::delete('kas/pinjaman/bayar/{bayar}', [PinjamanController::class, 'hapusBayar'])->whereNumber('bayar')->name('kas.pinjaman.bayar.hapus');
                Route::delete('kas/pinjaman/{pinjaman}', [PinjamanController::class, 'hapus'])->whereNumber('pinjaman')->name('kas.pinjaman.hapus');
                Route::post('kas/tutup', [KasController::class, 'tutupBuku'])->name('kas.tutup');
                Route::get('kas/pengaturan', [KasController::class, 'pengaturan'])->name('kas.pengaturan');
                Route::post('kas/akun', [KasController::class, 'simpanAkun'])->name('kas.akun.simpan');
                Route::post('kas/kategori', [KasController::class, 'simpanKategori'])->name('kas.kategori.simpan');
            });
        });

        // B3: tanda terima setoran qurban untuk penabung, dibuka dari QR atau tautan WhatsApp tanpa login.
        Route::middleware(['modul:B3', 'throttle:60,1'])->group(function () {
            Route::get('qurban/cek/{token}', [TandaTerimaQurbanController::class, 'verifikasi'])->name('qurban.tanda-terima.verifikasi');
            Route::get('qurban/cek/{token}/tanda-terima.pdf', [TandaTerimaQurbanController::class, 'unduh'])->name('qurban.tanda-terima.unduh');
        });

        // B2: kuitansi infaq dan sedekah. Pemeriksaan keaslian lewat QR bersifat publik.
        Route::get('kuitansi/verifikasi/{token}', VerifikasiKuitansiController::class)->name('kuitansi.verifikasi');
        Route::get('kuitansi/unduh/{token}', [VerifikasiKuitansiController::class, 'pdf'])->name('kuitansi.unduh');

        // Absen guru dari HP bersama: tanpa login, hanya lewat tautan rahasia.
        Route::middleware(['modul:E1', 'throttle:90,1'])->group(function () {
            Route::get('absen-guru/{token}', [AbsenGuruController::class, 'layar'])->name('absen.layar');
            Route::post('absen-guru/{token}/{guru}', [AbsenGuruController::class, 'hadir'])->whereNumber('guru')->name('absen.hadir');
        });

        // C3: daftar aset. Surat dan foto hanya untuk pengurus yang masuk.
        Route::middleware(['auth', 'modul:C3', 'tab:aset'])->group(function () {
            Route::get('aset', [AsetController::class, 'index'])->name('aset.daftar');
            Route::get('aset/ekspor', [AsetController::class, 'ekspor'])->name('aset.ekspor');
            Route::get('aset/{aset}', [AsetController::class, 'lihat'])->whereNumber('aset')->name('aset.lihat');
            Route::get('aset/{aset}/berkas/{berkas}', [AsetController::class, 'berkas'])->whereNumber(['aset', 'berkas'])->name('aset.berkas');

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::get('aset/baru', [AsetController::class, 'tambah'])->name('aset.baru');
                Route::post('aset', [AsetController::class, 'simpan'])->name('aset.simpan');
                Route::get('aset/{aset}/ubah', [AsetController::class, 'ubahForm'])->whereNumber('aset')->name('aset.ubah');
                Route::put('aset/{aset}', [AsetController::class, 'perbarui'])->whereNumber('aset')->name('aset.perbarui');
                Route::post('aset/{aset}/berkas', [AsetController::class, 'unggah'])->whereNumber('aset')->name('aset.unggah');
                Route::delete('aset/{aset}/berkas/{berkas}', [AsetController::class, 'hapusBerkas'])->whereNumber(['aset', 'berkas'])->name('aset.berkas.hapus');
            });

            Route::delete('aset/{aset}', [AsetController::class, 'hapus'])->whereNumber('aset')->middleware('role:ketua')->name('aset.hapus');
        });

        // Tampilan jamaah: publik tanpa login. Pengumuman dan laporan kas bulan yang sudah ditutup.
        Route::get('jamaah', [JamaahController::class, 'index'])->name('jamaah');
        Route::get('jamaah/ramadan', [JadwalRamadanController::class, 'publik'])->name('jamaah.ramadan');
        Route::get('jamaah/laporan/{bulan}', [JamaahController::class, 'laporan'])
            ->where('bulan', '\d{4}-(0[1-9]|1[0-2])')
            ->name('jamaah.laporan');
        // Bukti transaksi: hanya lewat tautan bertanda tangan (dibuat halaman laporan) dan hanya bila ketua mengaktifkan level "rincian + bukti".
        Route::get('jamaah/laporan/{bulan}/bukti/{transaksi}', [JamaahController::class, 'bukti'])
            ->where('bulan', '\d{4}-(0[1-9]|1[0-2])')
            ->middleware('signed')
            ->name('jamaah.laporan.bukti');

        // Pengumuman: dilihat pengurus yang masuk, diatur ketua dan sekretaris.
        Route::middleware(['auth', 'tab:pengumuman'])->group(function () {
            Route::get('pengumuman', [PengumumanController::class, 'index'])->name('pengumuman');

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::post('pengumuman', [PengumumanController::class, 'simpan'])->name('pengumuman.simpan');
                Route::put('pengumuman/{pengumuman}/status', [PengumumanController::class, 'ubahStatus'])->name('pengumuman.status');
            });
        });

        Route::middleware(['auth', 'modul:B2', 'tab:kuitansi'])->group(function () {
            Route::get('kuitansi', [KuitansiController::class, 'index'])->name('kuitansi.daftar');
            Route::get('kuitansi/rekap', [KuitansiController::class, 'rekap'])->name('kuitansi.rekap');

            Route::middleware('role:ketua|bendahara|petugas-kas')->group(function () {
                Route::get('kuitansi/baru', [KuitansiController::class, 'baru'])->name('kuitansi.baru');
                Route::post('kuitansi', [KuitansiController::class, 'simpan'])->name('kuitansi.simpan');
            });

            Route::get('kuitansi/{kuitansi}', [KuitansiController::class, 'lihat'])->name('kuitansi.lihat');
            Route::get('kuitansi/{kuitansi}/pdf', [KuitansiController::class, 'pdf'])->name('kuitansi.pdf');

            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::post('kuitansi/pengaturan', [KuitansiController::class, 'pengaturan'])->name('kuitansi.pengaturan');
                Route::post('kuitansi/rekap/target', [KuitansiController::class, 'simpanTarget'])->name('kuitansi.rekap.target');
                Route::post('kuitansi/{kuitansi}/batalkan', [KuitansiController::class, 'batalkan'])->name('kuitansi.batalkan');
            });
        });

        // A1: jadwal imam, muadzin, khatib dan imam Jumat.
        Route::middleware(['auth', 'modul:A1', 'tab:jadwal'])->group(function () {
            Route::get('jadwal-ibadah', [JadwalIbadahController::class, 'index'])->name('jadwal-ibadah');
            Route::get('jadwal-ibadah/ramadan', [JadwalRamadanController::class, 'index'])->name('jadwal-ibadah.ramadan');

            Route::middleware('role:ketua|petugas-jadwal')->group(function () {
                Route::post('jadwal-ibadah/ramadan', [JadwalRamadanController::class, 'simpan'])->name('jadwal-ibadah.ramadan.simpan');
                Route::post('jadwal-ibadah/ramadan/isi', [JadwalRamadanController::class, 'isi'])->name('jadwal-ibadah.ramadan.isi');
                Route::post('jadwal-ibadah/buat', [JadwalIbadahController::class, 'buat'])->name('jadwal-ibadah.buat');
                Route::get('jadwal-ibadah/{jadwal}/ubah', [JadwalIbadahController::class, 'ubahForm'])->name('jadwal-ibadah.ubah');
                Route::put('jadwal-ibadah/{jadwal}', [JadwalIbadahController::class, 'ubah'])->name('jadwal-ibadah.simpan');
                Route::post('petugas-ibadah', [JadwalIbadahController::class, 'simpanPetugas'])->name('petugas-ibadah.simpan');
                Route::put('petugas-ibadah/{petugas}/status', [JadwalIbadahController::class, 'ubahStatusPetugas'])->name('petugas-ibadah.status');
            });
        });

        // D2: agenda kalender umum (libur, hari besar, kegiatan lintas ormas). Agenda hanya ditambah dari halaman Kalender; daftar dan hapus ada di menu Agenda.
        Route::middleware(['auth', 'modul:D2', 'tab:agenda'])->group(function () {
            Route::get('agenda', [AgendaKalenderController::class, 'index'])->name('agenda.daftar');

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::post('agenda', [AgendaKalenderController::class, 'simpan'])->name('agenda.simpan');
                Route::delete('agenda/{agenda}', [AgendaKalenderController::class, 'hapus'])->name('agenda.hapus');
            });
        });

        // Impor data awal dari Excel. Izin per jenis data diperiksa di controller (peran dan modul).
        Route::middleware('auth')->group(function () {
            Route::get('impor', [ImporController::class, 'index'])->name('impor');
            Route::get('impor/{jenis}/templat', [ImporController::class, 'templat'])->name('impor.templat');
            Route::post('impor/{jenis}/periksa', [ImporController::class, 'periksa'])->name('impor.periksa');
            Route::post('impor/{jenis}/simpan', [ImporController::class, 'simpan'])->name('impor.simpan');
        });

        // B2: infaq barang. Dilihat lewat tab "infaq-barang"; mencatat hanya ketua, bendahara, dan petugas kas.
        Route::middleware(['auth', 'modul:B2', 'tab:infaq-barang'])->group(function () {
            Route::get('infaq-barang', [InfaqBarangController::class, 'index'])->name('infaq-barang.daftar');
            Route::get('infaq-barang/{infaq}', [InfaqBarangController::class, 'lihat'])->name('infaq-barang.lihat')->whereNumber('infaq');
            Route::get('infaq-barang/{infaq}/nota', [InfaqBarangController::class, 'nota'])->name('infaq-barang.nota')->whereNumber('infaq');
            Route::get('infaq-barang/{infaq}/foto', [InfaqBarangController::class, 'foto'])->name('infaq-barang.foto')->whereNumber('infaq');

            Route::middleware('role:ketua|bendahara|petugas-kas')->group(function () {
                Route::post('infaq-barang', [InfaqBarangController::class, 'simpan'])->name('infaq-barang.simpan');
                Route::get('infaq-barang/{infaq}/ubah', [InfaqBarangController::class, 'ubahForm'])->name('infaq-barang.ubah')->whereNumber('infaq');
                Route::put('infaq-barang/{infaq}', [InfaqBarangController::class, 'ubah'])->name('infaq-barang.perbarui')->whereNumber('infaq');
                Route::post('infaq-barang/{infaq}/penggunaan', [InfaqBarangController::class, 'catatPenggunaan'])->name('infaq-barang.penggunaan')->whereNumber('infaq');
            });
            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::delete('infaq-barang/penggunaan/{catatan}', [InfaqBarangController::class, 'hapusPenggunaan'])->name('infaq-barang.penggunaan.hapus')->whereNumber('catatan');
            });
        });

        // Data jamaah: daftar jamaah lembaga (untuk penabung qurban dan pilihan donatur).
        Route::middleware(['auth', 'tab:jamaah'])->group(function () {
            Route::get('data-jamaah', [DataJamaahController::class, 'index'])->name('data-jamaah.daftar');
            Route::post('data-jamaah', [DataJamaahController::class, 'simpan'])->name('data-jamaah.simpan');
        });

        // E1: data santri (peserta didik TPQ). Lihat lewat tab "santri"; ubah hanya ketua dan sekretaris.
        Route::middleware(['auth', 'modul:E1', 'tab:santri'])->group(function () {
            Route::get('santri', [SantriController::class, 'index'])->name('santri.daftar');
            Route::get('santri/guru', [GuruController::class, 'index'])->name('santri.guru');
            Route::get('santri/guru/rekap', [GuruController::class, 'rekap'])->name('santri.guru.rekap');
            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::post('santri/guru', [GuruController::class, 'simpan'])->name('santri.guru.simpan');
                Route::post('santri/guru/absen', [GuruController::class, 'simpanAbsen'])->name('santri.guru.absen');
                Route::post('santri/guru/tautan', [GuruController::class, 'buatTautan'])->name('santri.guru.tautan');
                Route::delete('santri/guru/tautan', [GuruController::class, 'matikanTautan'])->name('santri.guru.tautan.matikan');
                Route::put('santri/guru/{guru}', [GuruController::class, 'perbarui'])->whereNumber('guru')->name('santri.guru.perbarui');
                Route::delete('santri/guru/{guru}', [GuruController::class, 'hapus'])->whereNumber('guru')->name('santri.guru.hapus');
            });
            Route::get('santri/infaq', [InfaqPendidikanController::class, 'index'])->name('santri.infaq');
            Route::get('santri/{santri}/foto', [SantriController::class, 'foto'])->name('santri.foto');

            Route::middleware(['modul:B2', 'role:ketua|bendahara|petugas-kas'])->group(function () {
                Route::post('santri/infaq', [InfaqPendidikanController::class, 'catat'])->name('santri.infaq.catat');
            });

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::put('santri/{santri}/bebas-infaq', [InfaqPendidikanController::class, 'bebas'])->name('santri.infaq.bebas')->whereNumber('santri');
                Route::put('santri/kelas/{kelas}/tarif', [InfaqPendidikanController::class, 'tarif'])->name('santri.infaq.tarif')->whereNumber('kelas');
                Route::post('santri', [SantriController::class, 'simpan'])->name('santri.simpan');
                Route::get('santri/{santri}/ubah', [SantriController::class, 'ubahForm'])->name('santri.ubah');
                Route::put('santri/{santri}', [SantriController::class, 'perbarui'])->name('santri.perbarui');
                Route::put('santri/{santri}/status', [SantriController::class, 'status'])->name('santri.status');
                Route::post('santri/kelas', [SantriController::class, 'simpanKelas'])->name('santri.kelas.simpan');
                Route::put('santri/kelas/{kelas}', [SantriController::class, 'perbaruiKelas'])->name('santri.kelas.perbarui');
                Route::delete('santri/kelas/{kelas}', [SantriController::class, 'hapusKelas'])->name('santri.kelas.hapus');
            });
        });

        // B3: tabungan qurban. Setoran adalah titipan, bukan pendapatan.
        Route::middleware(['auth', 'modul:B3', 'tab:qurban'])->group(function () {
            Route::get('qurban', [QurbanController::class, 'index'])->name('qurban.daftar');
            Route::get('qurban/laporan.pdf', [QurbanController::class, 'laporanPdf'])->name('qurban.laporan.pdf');
            Route::get('qurban/tanda-terima', [TandaTerimaQurbanController::class, 'daftar'])->name('qurban.tanda-terima.daftar');
            Route::get('qurban/tanda-terima/cetak.pdf', [TandaTerimaQurbanController::class, 'cetak'])->name('qurban.tanda-terima.cetak');
            Route::get('qurban/titipan/{titipan}/tanda-terima.pdf', [TandaTerimaQurbanController::class, 'pdf'])->whereNumber('titipan')->name('qurban.tanda-terima');

            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::post('qurban/penabung', [QurbanController::class, 'simpanPenabung'])->name('qurban.penabung.simpan');
                Route::delete('qurban/penabung/{penabung}', [QurbanController::class, 'hapusPenabung'])->name('qurban.penabung.hapus')->whereNumber('penabung');
                Route::post('qurban/{penabung}/setor', [QurbanController::class, 'setor'])->name('qurban.setor');
                Route::post('qurban/{penabung}/kembali', [QurbanController::class, 'kembalikan'])->name('qurban.kembali');
                Route::post('qurban/{penabung}/pakai', [QurbanController::class, 'pakai'])->name('qurban.pakai');
            });
        });

        // B4: buku zakat fitrah terpisah dari kas umum.
        Route::middleware(['auth', 'modul:B4', 'tab:zakat'])->group(function () {
            Route::get('zakat', [ZakatController::class, 'index'])->name('zakat.daftar');
            Route::get('zakat/laporan', [ZakatController::class, 'laporan'])->name('zakat.laporan');
            Route::get('zakat/bukti/{zakat}', [ZakatController::class, 'bukti'])->name('zakat.bukti');

            Route::middleware('role:ketua|bendahara|petugas-kas')->group(function () {
                Route::post('zakat/penerimaan', [ZakatController::class, 'simpanPenerimaan'])->name('zakat.penerimaan');
            });

            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::post('zakat/setoran', [ZakatController::class, 'simpanSetoran'])->name('zakat.setoran');
            });
        });

        // B4: proyek sebagai kantong dana di dalam buku kas.
        Route::middleware(['auth', 'modul:B4', 'tab:proyek'])->group(function () {
            Route::get('proyek', [ProyekController::class, 'index'])->name('proyek.daftar');
            Route::get('proyek/{proyek}', [ProyekController::class, 'lihat'])->name('proyek.lihat');
            Route::get('proyek/{proyek}/laporan.pdf', [ProyekController::class, 'laporanPdf'])->name('proyek.laporan.pdf');

            Route::middleware('role:ketua|bendahara')->group(function () {
                Route::post('proyek', [ProyekController::class, 'simpan'])->name('proyek.simpan');
                Route::put('proyek/{proyek}', [ProyekController::class, 'ubah'])->name('proyek.ubah');
                Route::post('proyek/{proyek}/pos', [ProyekController::class, 'simpanPos'])->name('proyek.pos.simpan');
                Route::put('pos/{pos}', [ProyekController::class, 'ubahPos'])->name('pos.ubah');
                Route::delete('pos/{pos}', [ProyekController::class, 'hapusPos'])->name('pos.hapus');
            });
            Route::middleware('role:ketua|bendahara|petugas-kas')->group(function () {
                Route::post('proyek/{proyek}/transaksi', [ProyekController::class, 'tambahTransaksi'])->name('proyek.transaksi');
            });
        });

        // C2: ringkasan rapat dan tindak lanjut.
        Route::middleware(['auth', 'modul:C2', 'tab:rapat'])->group(function () {
            Route::get('rapat', [RapatController::class, 'index'])->name('rapat.daftar');
            Route::get('rapat/{rapat}', [RapatController::class, 'lihat'])->name('rapat.lihat');

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::get('rapat/baru/buat', [RapatController::class, 'baru'])->name('rapat.baru');
                Route::post('rapat', [RapatController::class, 'simpan'])->name('rapat.simpan');
                Route::post('rapat/{rapat}/tindak-lanjut', [RapatController::class, 'tindakLanjutSimpan'])->name('rapat.tindak-lanjut.simpan');
                Route::put('tindak-lanjut/{tindakLanjut}', [RapatController::class, 'tindakLanjutStatus'])->name('rapat.tindak-lanjut.status');
            });
        });

        // C1: struktur takmir, periode dan riwayat pengurus.
        Route::middleware(['auth', 'modul:C1', 'tab:takmir'])->group(function () {
            Route::get('takmir', [TakmirController::class, 'index'])->name('takmir');

            Route::middleware('role:ketua|sekretaris')->group(function () {
                Route::post('takmir/periode', [TakmirController::class, 'simpanPeriode'])->name('takmir.periode.simpan');
                Route::post('takmir/pengurus', [TakmirController::class, 'simpanPengurus'])->name('takmir.pengurus.simpan');
                Route::put('takmir/pengurus/{pengurus}/ganti', [TakmirController::class, 'gantiPengurus'])->name('takmir.pengurus.ganti');
                Route::post('takmir/jabatan', [TakmirController::class, 'simpanJabatan'])->name('takmir.jabatan.simpan');
                Route::put('takmir/jabatan/{jabatan}', [TakmirController::class, 'ubahJabatan'])->name('takmir.jabatan.ubah');
                Route::delete('takmir/jabatan/{jabatan}', [TakmirController::class, 'hapusJabatan'])->name('takmir.jabatan.hapus');
            });
        });
    });

Route::middleware('web')->group(function () {
    Route::view('kebijakan-privasi', 'kebijakan-privasi')->name('kebijakan');
});
