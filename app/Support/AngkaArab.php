<?php

declare(strict_types=1);

namespace App\Support;

/** Mengubah angka Latin menjadi angka Arab-Hindi (١٢٣), dipakai untuk membedakan tanggal Hijriah di kalender. */
final class AngkaArab
{
    private const PETA = ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩'];

    public static function ubah(int|string $angka): string
    {
        return strtr((string) $angka, self::PETA);
    }
}
