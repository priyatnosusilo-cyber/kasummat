<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Pengaturan;

/** Pengaturan per lembaga (disimpan di database lembaga). Nilai bawaan dipakai bila belum diatur. */
final class PengaturanLembaga
{
    /** Ambang nominal kuitansi yang diberi materai. 0 berarti materai tidak dipakai (bawaan); lembaga yang memerlukannya mengisi ambang di Pengaturan kuitansi. */
    public const AMBANG_MATERAI_BAWAAN = 0;

    public const TARIF_MATERAI = 10000;

    /** Seberapa rinci laporan kas bulanan yang boleh dilihat jamaah tanpa login. Bawaan: ringkasan. */
    public const LAPORAN_RINGKASAN = 'ringkasan';

    public const LAPORAN_RINCIAN = 'rincian';

    public const LAPORAN_RINCIAN_BUKTI = 'rincian_bukti';

    public const LAPORAN_JAMAAH_LEVEL = [self::LAPORAN_RINGKASAN, self::LAPORAN_RINCIAN, self::LAPORAN_RINCIAN_BUKTI];

    public static function get(string $kunci, ?string $bawaan = null): ?string
    {
        $nilai = Pengaturan::query()->where('kunci', $kunci)->value('nilai');

        return $nilai === null || $nilai === '' ? $bawaan : $nilai;
    }

    public static function set(string $kunci, ?string $nilai): void
    {
        Pengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }

    public static function ambangMaterai(): int
    {
        return (int) (self::get('ambang_materai') ?? self::AMBANG_MATERAI_BAWAAN);
    }

    /** Apakah kuitansi nominal tertentu diberi materai. Ambang 0 = materai dimatikan. */
    public static function perluMaterai(int $jumlah): bool
    {
        $ambang = self::ambangMaterai();

        return $ambang > 0 && $jumlah >= $ambang;
    }

    public static function laporanJamaah(): string
    {
        $nilai = self::get('laporan_jamaah', self::LAPORAN_RINGKASAN);

        return in_array($nilai, self::LAPORAN_JAMAAH_LEVEL, true) ? $nilai : self::LAPORAN_RINGKASAN;
    }
}
