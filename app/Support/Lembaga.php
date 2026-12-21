<?php

declare(strict_types=1);

namespace App\Support;

/** Pilihan isian lembaga. Label dipakai di form dan tampilan. */
final class Lembaga
{
    public const TIPE = [
        'yayasan' => 'Yayasan',
        'masjid' => 'Masjid',
        'lembaga_ngaji' => 'Lembaga ngaji',
        'pcm' => 'PCM',
        'prm' => 'PRM',
        'aum' => 'AUM',
    ];

    public const ORMAS = [
        'muhammadiyah' => 'Muhammadiyah',
        'nu' => 'Nahdlatul Ulama',
        'lainnya' => 'Lainnya',
    ];

    public const HIJRIAH = [
        'khgt' => 'KHGT (default)',
        'kemenag' => 'Kalender pemerintah (Kemenag)',
    ];

    /** Kode lembaga dipakai sebagai bagian alamat (/l/{kode}), jadi tidak boleh bentrok dengan alamat sistem. */
    public const KODE_TERLARANG = [
        'www', 'admin', 'api', 'app', 'pusat', 'daftar', 'masuk', 'keluar',
        'mail', 'ftp', 'static', 'assets', 'build', 'kasummat', 'support',
    ];

    public const PENYALUR_BAWAAN = 'KLL Sukorejo';

    public static function label(array $daftar, ?string $kunci): string
    {
        return $daftar[$kunci] ?? '-';
    }
}
