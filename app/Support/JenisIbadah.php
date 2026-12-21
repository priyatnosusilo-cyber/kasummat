<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Jenis tugas ibadah (blueprint bagian 6, A1). Jadwalnya mingguan:
 * imam sholat dan muadzin bertugas satu pekan (dicatat pada hari Senin pekan itu),
 * khatib dan imam Jumat bertugas pada hari Jumat pekan itu.
 */
final class JenisIbadah
{
    public const DAFTAR = [
        'imam_sholat' => 'Imam sholat',
        'muadzin' => 'Muadzin',
        'khatib_jumat' => 'Khatib Jumat',
        'imam_jumat' => 'Imam Jumat',
    ];

    /**
     * Tugas harian selama Ramadan, urut menurut waktunya. Disimpan di tabel jadwal_ibadah yang sama:
     * petugas_id = imam atau pemateri.
     */
    public const RAMADAN = [
        'imam_subuh' => 'Imam subuh',
        'kajian_subuh' => 'Kajian subuh',
        'kajian_iftar' => "Kajian Iftar Jama'i",
        'imam_magrib' => 'Imam magrib',
        'imam_tarawih' => 'Imam isya & tarawih',
        'kultum_tarawih' => 'Kultum tarawih',
    ];

    /** Jenis yang bertugas sepekan penuh. */
    public const MINGGUAN = ['imam_sholat', 'muadzin'];

    /** Tanggal tugas untuk suatu jenis pada pekan yang dimulai hari Senin $senin. */
    public static function tanggalTugas(string $jenis, CarbonInterface $senin): CarbonImmutable
    {
        $senin = CarbonImmutable::instance($senin)->startOfWeek(CarbonInterface::MONDAY);

        return in_array($jenis, self::MINGGUAN, true) ? $senin : $senin->addDays(4);
    }

    public static function label(string $kode): string
    {
        return self::DAFTAR[$kode] ?? self::RAMADAN[$kode] ?? $kode;
    }
}
