<?php

declare(strict_types=1);

namespace App\Support;

/** Tampilan rupiah: "Rp 1.250.000". Nilai disimpan sebagai bilangan bulat. */
final class Rupiah
{
    public static function format(int $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }

    /** Angka saja dengan pemisah ribuan; nilai negatif memakai tanda minus. Dipakai di tabel akuntansi. */
    public static function angka(int $nilai): string
    {
        return ($nilai < 0 ? '−' : '').number_format(abs($nilai), 0, ',', '.');
    }
}
