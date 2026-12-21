<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Warna tampilan yang dipilih ketua untuk lembaganya: menu samping, tombol, dan aksen. Area isi tetap putih,
 * warna status tidak berubah, dan PDF tidak ikut. Nilai warnanya ada di app.css (:root[data-tema=...]).
 */
final class TemaWarna
{
    public const KUNCI = 'warna';

    public const BAWAAN = 'biru';

    /** kunci => [label, warna menu samping, warna tombol] */
    public const PILIHAN = [
        'biru' => ['Biru', '#0a4d68', '#088395'],
        'hijau' => ['Hijau', '#064e3b', '#047857'],
        'hitam' => ['Hitam', '#18181b', '#27272a'],
    ];

    /** Warna lembaga yang sedang dibuka; halaman pusat (tanpa lembaga) selalu memakai bawaan. */
    public static function aktif(): string
    {
        if (tenant() === null) {
            return self::BAWAAN;
        }

        $warna = PengaturanLembaga::get(self::KUNCI);

        return isset(self::PILIHAN[$warna]) ? $warna : self::BAWAAN;
    }
}
