<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

/**
 * Akses tab per pengguna. Ketua selalu punya semua tab. Pengguna lain memakai daftar tab yang dicentang
 * ketua; bila belum diatur, memakai tab bawaan perannya.
 */
final class TabAkses
{
    public const DAFTAR = [
        'kas' => 'Buku kas',
        'keuangan' => 'Ringkasan dana',
        'kuitansi' => 'Kuitansi',
        'akuntansi' => 'Jurnal dan laporan',
        'infaq-barang' => 'Infaq barang',
        'zakat' => 'Zakat fitrah',
        'proyek' => 'Proyek',
        'qurban' => 'Tabungan qurban',
        'jadwal' => 'Jadwal ibadah',
        'takmir' => 'Pengurus takmir',
        'rapat' => 'Rapat',
        'agenda' => 'Agenda',
        'pengumuman' => 'Pengumuman',
        'jamaah' => 'Data jamaah',
        'santri' => 'Data santri dan guru',
        'aset' => 'Daftar aset',
    ];

    /** Tab bawaan tiap peran. */
    public const BAWAAN = [
        'ketua' => ['kas', 'keuangan', 'kuitansi', 'akuntansi', 'infaq-barang', 'zakat', 'proyek', 'qurban', 'jadwal', 'takmir', 'rapat', 'agenda', 'pengumuman', 'jamaah', 'santri', 'aset'],
        'bendahara' => ['kas', 'keuangan', 'kuitansi', 'akuntansi', 'infaq-barang', 'zakat', 'proyek', 'qurban', 'jamaah', 'santri', 'aset'],
        'sekretaris' => ['takmir', 'rapat', 'agenda', 'pengumuman', 'jamaah', 'jadwal', 'santri', 'aset'],
        'petugas-kas' => ['kas', 'kuitansi', 'infaq-barang', 'zakat'],
        'petugas-jadwal' => ['jadwal', 'agenda'],
    ];

    /** @return array<int, string> kunci tab yang boleh dibuka pengguna ini */
    public static function untuk(?User $pengguna): array
    {
        if ($pengguna === null) {
            return [];
        }

        if ($pengguna->hasRole('ketua')) {
            return array_keys(self::DAFTAR);
        }

        if (is_array($pengguna->tab_akses)) {
            return array_values(array_intersect(array_keys(self::DAFTAR), $pengguna->tab_akses));
        }

        $bawaan = [];
        foreach ($pengguna->getRoleNames() as $peran) {
            $bawaan = array_merge($bawaan, self::BAWAAN[$peran] ?? []);
        }

        return array_values(array_unique($bawaan));
    }

    public static function boleh(?User $pengguna, string $tab): bool
    {
        return in_array($tab, self::untuk($pengguna), true);
    }

    /** Tab bawaan untuk peran tertentu, dipakai sebagai isian awal di layar pengguna. @return array<int, string> */
    public static function bawaanPeran(string $peran): array
    {
        return self::BAWAAN[$peran] ?? [];
    }
}
