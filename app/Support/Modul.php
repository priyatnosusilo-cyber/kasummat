<?php

declare(strict_types=1);

namespace App\Support;

/** Aturan toggle modul berdasarkan config/modul.php. */
final class Modul
{
    /** Modul yang sudah tersedia dan bisa diatur lewat layar pengaturan. */
    public static function dapatDiatur(): array
    {
        return collect(config('modul'))
            ->filter(fn (array $m) => ! $m['wajib'] && ($m['tersedia'] ?? false))
            ->keys()
            ->all();
    }

    /** Modul yang aktif saat lembaga baru didaftarkan (tanpa modul wajib). */
    public static function bawaan(): array
    {
        return collect(config('modul'))
            ->filter(fn (array $m) => ! $m['wajib'] && $m['bawaan'])
            ->keys()
            ->all();
    }

    /** Kode modul wajib (selalu aktif). */
    public static function wajib(): array
    {
        return collect(config('modul'))
            ->filter(fn (array $m) => $m['wajib'])
            ->keys()
            ->all();
    }

    /**
     * Daftar pesan galat bila ada modul yang syaratnya belum aktif.
     *
     * @param  array<int, string>  $aktif  kode modul yang akan diaktifkan
     * @return array<int, string>
     */
    public static function galatSyarat(array $aktif): array
    {
        $galat = [];
        $katalog = config('modul');

        foreach ($aktif as $kode) {
            foreach ($katalog[$kode]['syarat'] ?? [] as $syarat) {
                if (! in_array($syarat, $aktif, true)) {
                    $galat[] = $katalog[$kode]['nama'].' membutuhkan '.$katalog[$syarat]['nama'].'. Aktifkan juga modul itu.';
                }
            }
        }

        return $galat;
    }
}
