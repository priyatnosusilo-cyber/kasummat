<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak seorang pengguna di database lembaga: catatan keuangan atau kegiatan yang dibuat,
 * dibatalkan, atau ditutup olehnya. Dipakai untuk memutuskan apakah akunnya boleh dihapus.
 * Pengguna yang sudah punya jejak hanya boleh dinonaktifkan supaya catatan tetap bisa ditelusuri.
 */
final class JejakPengguna
{
    /** @var array<string, array<int, string>> tabel => kolom yang menunjuk id pengguna */
    private const KOLOM = [
        'transaksi_kas' => ['dibuat_oleh'],
        'transaksi_batal' => ['dibatalkan_oleh'],
        'tutup_buku' => ['ditutup_oleh'],
        'mutasi_akun' => ['dibuat_oleh'],
        'pindah_pos' => ['dibuat_oleh'],
        'pinjaman' => ['dibuat_oleh'],
        'pinjaman_bayar' => ['dibuat_oleh'],
        'kuitansi' => ['dibuat_oleh', 'void_oleh'],
        'titipan_qurban' => ['dibuat_oleh'],
        'zakat_fitrah' => ['dibuat_oleh'],
        'infaq_barang' => ['dibuat_oleh'],
        'infaq_barang_penggunaan' => ['dibuat_oleh'],
        'infaq_pendidikan' => ['dibuat_oleh'],
        'aset' => ['dibuat_oleh'],
        'absen_guru' => ['dibuat_oleh'],
        'pengumuman' => ['dibuat_oleh'],
        'audit_log' => ['user_id'],
    ];

    public static function ada(int $userId): bool
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach ($kolom as $satu) {
                if (Schema::hasColumn($tabel, $satu) && DB::table($tabel)->where($satu, $userId)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
