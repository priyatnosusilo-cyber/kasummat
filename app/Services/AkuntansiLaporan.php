<?php

declare(strict_types=1);

namespace App\Services;

/** Nama resmi tiap laporan akuntansi, dipakai judul PDF. */
final class AkuntansiLaporan
{
    public const NAMA = [
        'jurnal' => 'Jurnal umum',
        'buku-besar' => 'Buku besar',
        'neraca-saldo' => 'Neraca saldo',
        'posisi' => 'Laporan posisi keuangan',
        'perubahan' => 'Laporan penghasilan komprehensif dan perubahan aset neto',
    ];
}
