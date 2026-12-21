<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Hari libur nasional untuk kalender. Gabungan dua sumber, dan bila tanggalnya berbeda keduanya ditandai:
 * 1. Daftar pemerintah (SKB 3 Menteri, tanpa cuti bersama) di config/hari_libur.php, atau libur tetap dan libur
 *    berbasis Paskah untuk tahun yang belum ada di daftar itu.
 * 2. Hari besar Islam menurut hitungan KHGT (1 Muharam, Isra Mikraj, Maulid, Idulfitri, Iduladha).
 */
final class HariLibur
{
    private const TETAP = [
        '01-01' => 'Tahun Baru Masehi',
        '05-01' => 'Hari Buruh Internasional',
        '06-01' => 'Hari Lahir Pancasila',
        '08-17' => 'Proklamasi Kemerdekaan RI',
        '12-25' => 'Kelahiran Yesus Kristus (Natal)',
    ];

    /** Bulan-tanggal Hijriah => nama. Dipakai bila hitungan KHGT jatuh di hari yang tidak ada di daftar pemerintah. */
    private const HIJRIAH = [
        '1-1' => 'Tahun Baru Islam',
        '3-12' => 'Maulid Nabi Muhammad saw.',
        '7-27' => 'Isra Mikraj Nabi Muhammad saw.',
        '10-1' => 'Idulfitri',
        '10-2' => 'Idulfitri',
        '12-10' => 'Iduladha',
    ];

    private const KATA_ISLAM = ['Isra', 'Idul', 'Tahun Baru Islam', 'Maulid'];

    /** @return array<string, list<string>> tanggal (Y-m-d) => nama hari libur */
    public static function untuk(CarbonInterface $awal, CarbonInterface $akhir, KalenderKhgt $khgt): array
    {
        $hasil = [];
        $data = (array) config('hari_libur.data', []);

        for ($tahun = (int) $awal->year; $tahun <= (int) $akhir->year; $tahun++) {
            $daftar = $data[$tahun] ?? self::bawaan($tahun);
            foreach ($daftar as $tanggal => $nama) {
                $hasil[$tanggal][] = $nama;
            }
        }

        $hari = Carbon::parse($awal->toDateString());
        $batas = Carbon::parse($akhir->toDateString());
        while ($hari->lte($batas)) {
            $k = $khgt->lengkap($hari);
            if ($k['blHijriah'] !== null) {
                $nama = self::HIJRIAH[$k['blHijriah'].'-'.$k['tglHijriah']] ?? null;
                $tanggal = $hari->toDateString();
                if ($nama !== null && ! self::sudahAdaHariIslam($hasil[$tanggal] ?? [])) {
                    $hasil[$tanggal][] = $nama.' (KHGT)';
                }
            }
            $hari->addDay();
        }

        return array_filter(
            array_map(fn (array $nama) => array_values(array_unique($nama)), $hasil),
            fn (string $tanggal) => $tanggal >= $awal->toDateString() && $tanggal <= $akhir->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /** @return array<string, string> libur tetap dan berbasis Paskah untuk tahun tanpa daftar pemerintah. */
    private static function bawaan(int $tahun): array
    {
        $hasil = [];
        foreach (self::TETAP as $md => $nama) {
            $hasil[$tahun.'-'.$md] = $nama;
        }

        $paskah = self::paskah($tahun);
        $hasil[$paskah->copy()->subDays(2)->toDateString()] = 'Wafat Yesus Kristus';
        $hasil[$paskah->toDateString()] = 'Kebangkitan Yesus Kristus (Paskah)';
        $hasil[$paskah->copy()->addDays(39)->toDateString()] = 'Kenaikan Yesus Kristus';

        return $hasil;
    }

    /** Hari Paskah (kalender Gregorian), algoritma Meeus/Jones/Butcher. */
    private static function paskah(int $tahun): Carbon
    {
        $a = $tahun % 19;
        $b = intdiv($tahun, 100);
        $c = $tahun % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $bulan = intdiv($h + $l - 7 * $m + 114, 31);
        $tgl = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($tahun, $bulan, $tgl)->startOfDay();
    }

    /** @param list<string> $nama */
    private static function sudahAdaHariIslam(array $nama): bool
    {
        foreach ($nama as $n) {
            foreach (self::KATA_ISLAM as $kata) {
                if (str_contains($n, $kata)) {
                    return true;
                }
            }
        }

        return false;
    }
}
