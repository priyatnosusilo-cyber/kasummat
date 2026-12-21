<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AkunKas;
use App\Models\Unit;
use App\Services\KasService;
use App\Services\QurbanService;

/**
 * Angka kartu keuangan yang sama untuk Beranda dan Ringkasan dana, supaya keduanya tidak pernah berbeda.
 */
final class AngkaKeuangan
{
    /** @return array{saldoAkun: int, kasUmum: int, titipan: int, danaBebas: int, pinjaman: array{utang: int, piutang: int}} */
    public static function ringkas(KasService $kas, QurbanService $qurban): array
    {
        $sekarang = now();

        return [
            'saldoAkun' => (int) AkunKas::query()->get()->sum(fn (AkunKas $a) => $kas->saldoAkun($a, $sekarang)),
            'kasUmum' => $kas->saldoKasUmum($sekarang),
            'titipan' => $qurban->totalTitipan(),
            // Dana bebas: kas umum di luar dana proyek, dijumlah dari semua pos.
            'danaBebas' => DanaKas::bebas(null, $sekarang)
                + Unit::query()->pluck('id')->sum(fn ($id) => DanaKas::bebas((int) $id, $sekarang)),
            'pinjaman' => ArusPinjaman::sisa(),
        ];
    }
}
