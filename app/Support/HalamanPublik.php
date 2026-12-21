<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengaturan halaman depan publik (tanpa login). Tiap bagian punya saklar sendiri yang diatur ketua.
 * Bagian hanya tampil bila saklarnya hidup dan modul yang dibutuhkannya aktif di lembaga itu.
 */
final class HalamanPublik
{
    /** @var array<string, array{0: string, 1: string, 2: bool, 3: list<string>}> kunci => [nama, keterangan, bawaan hidup, modul (salah satu)] */
    public const BAGIAN = [
        'kalender' => ['Kalender dan tanggal Hijriah', 'Bulan berjalan beserta agenda tiap tanggal.', true, ['D1', 'D2']],
        'jadwal' => ['Jadwal imam, muadzin, dan khatib', 'Petugas pekan ini. Hanya nama petugas yang tampil.', false, ['A1']],
        'ramadan' => ['Jadwal Ramadan', 'Imam dan kajian harian selama Ramadan: hari ini dan besok mulai dua pekan sebelumnya, lalu jadwal lengkap. Hanya nama dan tema.', false, ['A1']],
        'kajian' => ['Jadwal kajian', 'Agenda berjenis Kajian untuk 30 hari ke depan.', false, ['D2']],
        'pengumuman' => ['Pengumuman', 'Pengumuman yang sedang tampil.', true, []],
        'saldo' => ['Saldo kas terkini', 'Satu angka saldo kas umum hari ini.', false, ['B1']],
        'pinjaman' => ['Utang dan piutang kas', 'Sisa talangan yang belum dikembalikan dan uang kas yang sedang dipinjam. Hanya jumlah, tanpa nama.', false, ['B1']],
        'proyek' => ['Proyek', 'Target dan dana terkumpul. Pilih proyek yang ditampilkan di bawah.', false, ['B4']],
        'santri' => ['Jumlah santri', 'Hanya jumlah santri aktif. Tanpa nama, wali, atau foto.', false, ['E1']],
        'infaq' => ['Rekap infaq pendidikan', 'Total terkumpul dan total per bulan. Tanpa nama wali atau status per anak.', false, ['E1']],
        'laporan' => ['Laporan kas bulanan', 'Bulan yang sudah ditutup. Tingkat rincian diatur di bagian Laporan untuk jamaah.', true, ['B1']],
    ];

    public static function aktif(string $bagian): bool
    {
        $bawaan = self::BAGIAN[$bagian][2] ?? false;

        return (PengaturanLembaga::get('publik_'.$bagian, $bawaan ? '1' : '0')) === '1';
    }

    /** Modul yang dibutuhkan bagian ini aktif di lembaga (tanpa syarat modul berarti selalu tersedia). */
    public static function tersedia(string $bagian): bool
    {
        $modul = self::BAGIAN[$bagian][3] ?? [];
        if ($modul === []) {
            return true;
        }
        foreach ($modul as $kode) {
            if (tenant()?->punyaModul($kode)) {
                return true;
            }
        }

        return false;
    }

    public static function tampil(string $bagian): bool
    {
        return self::aktif($bagian) && self::tersedia($bagian);
    }

    /** Alamat lembaga membuka halaman depan publik lebih dulu (bagi yang belum masuk). */
    public static function halamanDepan(): bool
    {
        return PengaturanLembaga::get('publik_depan', '1') === '1';
    }

    public static function santriPerKelas(): bool
    {
        return PengaturanLembaga::get('publik_santri_kelas', '1') === '1';
    }

    public static function simpan(array $bagianAktif, bool $depan, bool $santriPerKelas): void
    {
        foreach (array_keys(self::BAGIAN) as $kunci) {
            PengaturanLembaga::set('publik_'.$kunci, in_array($kunci, $bagianAktif, true) ? '1' : '0');
        }
        PengaturanLembaga::set('publik_depan', $depan ? '1' : '0');
        PengaturanLembaga::set('publik_santri_kelas', $santriPerKelas ? '1' : '0');
    }
}
