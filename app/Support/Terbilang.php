<?php

declare(strict_types=1);

namespace App\Support;

/** Terbilang rupiah dalam bahasa Indonesia, mis. 500000 menjadi "lima ratus ribu rupiah". */
final class Terbilang
{
    private const ANGKA = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function rupiah(int $nilai): string
    {
        if ($nilai <= 0) {
            return 'nol rupiah';
        }

        return trim(self::kata($nilai)).' rupiah';
    }

    private static function kata(int $n): string
    {
        if ($n < 12) {
            return self::ANGKA[$n];
        }
        if ($n < 20) {
            return self::kata($n - 10).' belas';
        }
        if ($n < 100) {
            return self::kata(intdiv($n, 10)).' puluh'.($n % 10 ? ' '.self::kata($n % 10) : '');
        }
        if ($n < 200) {
            return 'seratus'.($n - 100 ? ' '.self::kata($n - 100) : '');
        }
        if ($n < 1000) {
            return self::kata(intdiv($n, 100)).' ratus'.($n % 100 ? ' '.self::kata($n % 100) : '');
        }
        if ($n < 2000) {
            return 'seribu'.($n - 1000 ? ' '.self::kata($n - 1000) : '');
        }
        if ($n < 1000000) {
            return self::kata(intdiv($n, 1000)).' ribu'.($n % 1000 ? ' '.self::kata($n % 1000) : '');
        }
        if ($n < 1000000000) {
            return self::kata(intdiv($n, 1000000)).' juta'.($n % 1000000 ? ' '.self::kata($n % 1000000) : '');
        }
        if ($n < 1000000000000) {
            return self::kata(intdiv($n, 1000000000)).' miliar'.($n % 1000000000 ? ' '.self::kata($n % 1000000000) : '');
        }

        return self::kata(intdiv($n, 1000000000000)).' triliun'.($n % 1000000000000 ? ' '.self::kata($n % 1000000000000) : '');
    }
}
