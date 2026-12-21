<?php

declare(strict_types=1);

namespace App\Support;

/** Peran pengurus di dalam database lembaga (blueprint bagian 9). */
final class Peran
{
    public const DAFTAR = [
        'ketua' => 'Ketua',
        'bendahara' => 'Bendahara',
        'sekretaris' => 'Sekretaris',
        'petugas-kas' => 'Petugas kas',
        'petugas-jadwal' => 'Petugas jadwal',
    ];

    public static function label(?string $kunci): string
    {
        return self::DAFTAR[$kunci] ?? 'Pengurus';
    }
}
