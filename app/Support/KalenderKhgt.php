<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Kalender Hijriah KHGT dan pasaran Jawa.
 *
 * Port PHP dari modul kalender-khgt.js (Susilo Priyatno, MPI PCM Sukorejo). Tanggal Hijriah
 * diambil dari tabel resmi KHGT, tidak dihitung dengan rumus. Hasilnya diuji terhadap modul
 * JavaScript asli (tests/Fixtures/khgt-referensi.json), jadi keduanya harus selalu sama.
 *
 * Batas hari memakai tengah malam seperti kalender cetak, bukan Maghrib. Penyesuaian Maghrib
 * dilakukan di sisi aplikasi, bukan di kelas ini.
 */
final class KalenderKhgt
{
    public const HARI = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public const PASARAN = ['Legi', 'Pahing', 'Pon', 'Wage', 'Kliwon'];

    public const BULAN_M = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public const BULAN_H = [
        'Muharram', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jumadilawal',
        'Jumadilakhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal',
        'Zulkaidah', 'Zulhijah',
    ];

    /** Tabel resmi KHGT: [YYYYMMDD awal bulan Masehi, tahun Hijriah, bulan Hijriah]. 1448 H sampai 1453 H. */
    public const TABEL = [
        [20260616, 1448, 1], [20260715, 1448, 2], [20260813, 1448, 3], [20260912, 1448, 4],
        [20261012, 1448, 5], [20261110, 1448, 6], [20261210, 1448, 7], [20270109, 1448, 8],
        [20270208, 1448, 9], [20270309, 1448, 10], [20270408, 1448, 11], [20270507, 1448, 12],
        [20270606, 1449, 1], [20270705, 1449, 2], [20270803, 1449, 3], [20270902, 1449, 4],
        [20271001, 1449, 5], [20271031, 1449, 6], [20271129, 1449, 7], [20271229, 1449, 8],
        [20280127, 1449, 9], [20280226, 1449, 10], [20280327, 1449, 11], [20280426, 1449, 12],
        [20280525, 1450, 1], [20280624, 1450, 2], [20280723, 1450, 3], [20280821, 1450, 4],
        [20280920, 1450, 5], [20281019, 1450, 6], [20281118, 1450, 7], [20281217, 1450, 8],
        [20290116, 1450, 9], [20290214, 1450, 10], [20290316, 1450, 11], [20290415, 1450, 12],
        [20290514, 1451, 1], [20290612, 1451, 2], [20290712, 1451, 3], [20290810, 1451, 4],
        [20290908, 1451, 5], [20291008, 1451, 6], [20291106, 1451, 7], [20291206, 1451, 8],
        [20300105, 1451, 9], [20300204, 1451, 10], [20300305, 1451, 11], [20300404, 1451, 12],
        [20300503, 1452, 1], [20300602, 1452, 2], [20300702, 1452, 3], [20300801, 1452, 4],
        [20300830, 1452, 5], [20300928, 1452, 6], [20301028, 1452, 7], [20301126, 1452, 8],
        [20301226, 1452, 9], [20310124, 1452, 10], [20310223, 1452, 11], [20310324, 1452, 12],
        [20310422, 1453, 1], [20310522, 1453, 2], [20310621, 1453, 3], [20310721, 1453, 4],
        [20310819, 1453, 5], [20310918, 1453, 6], [20311017, 1453, 7], [20311116, 1453, 8],
        [20311215, 1453, 9], [20320114, 1453, 10], [20320212, 1453, 11], [20320313, 1453, 12],
    ];

    /** @var array<int, array{hari:int, th:int, bl:int}> */
    private array $tabel;

    /**
     * @param  string  $tambahan  baris "YYYY-MM-DD = TAHUN BULAN" untuk memperpanjang atau mengoreksi tabel;
     *                            baris yang diawali # dilewati.
     */
    public function __construct(string $tambahan = '')
    {
        $this->tabel = $this->susun($tambahan);
    }

    /** Nomor hari Julian (dengan pecahan) untuk tanggal Masehi. */
    public static function jdHari(int $y, int $m, int $d): float
    {
        if ($m <= 2) {
            $y -= 1;
            $m += 12;
        }

        $a = (int) floor($y / 100);
        $b = 2 - $a + (int) floor($a / 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $d + $b - 1524.5;
    }

    /** Nomor hari Julian (bilangan bulat) untuk tanggal Masehi. */
    public static function jdn(int $y, int $m, int $d): int
    {
        return (int) floor(self::jdHari($y, $m, $d) + 0.5);
    }

    /** Pasaran Jawa untuk tanggal. Patokan 17 Agustus 1945 = Jumat Legi. */
    public function pasaran(CarbonInterface $tgl): string
    {
        $selisih = self::jdn($tgl->year, $tgl->month, $tgl->day) - self::jdn(1945, 8, 17);

        return self::PASARAN[(($selisih % 5) + 5) % 5];
    }

    /**
     * Tanggal Hijriah untuk tanggal Masehi, atau null bila di luar tabel.
     *
     * @return array{tgl:int, bl:int, th:int, pasti:bool}|null
     */
    public function hijriah(CarbonInterface $tgl): ?array
    {
        $hari = self::jdn($tgl->year, $tgl->month, $tgl->day);
        $k = -1;

        foreach ($this->tabel as $i => $baris) {
            if ($baris['hari'] <= $hari) {
                $k = $i;
            } else {
                break;
            }
        }

        if ($k < 0) {
            return null;
        }

        $a = $this->tabel[$k];
        $t1 = $hari - $a['hari'] + 1;

        if ($k + 1 < count($this->tabel) || $t1 <= 30) {
            return ['tgl' => $t1, 'bl' => $a['bl'], 'th' => $a['th'], 'pasti' => true];
        }

        // Sudah lewat tabel: pola ganjil 30 hari, genap 29 hari. Ditandai taksiran.
        $bl = $a['bl'];
        $th = $a['th'];
        $sisa = $t1;

        while (true) {
            $panjang = $bl % 2 === 1 ? 30 : 29;
            if ($sisa <= $panjang) {
                break;
            }
            $sisa -= $panjang;
            $bl++;
            if ($bl > 12) {
                $bl = 1;
                $th++;
            }
        }

        return ['tgl' => $sisa, 'bl' => $bl, 'th' => $th, 'pasti' => false];
    }

    /**
     * Bulan Hijriah yang ada di tabel, urut dari yang paling awal.
     *
     * @return array<int, array{th:int, bl:int}>
     */
    public function daftarBulan(): array
    {
        return array_map(fn (array $b) => ['th' => $b['th'], 'bl' => $b['bl']], $this->tabel);
    }

    /** Tanggal Masehi hari pertama bulan Hijriah, atau null bila bulan itu tidak ada di tabel. */
    public function awalBulanHijriah(int $th, int $bl): ?Carbon
    {
        foreach ($this->tabel as $b) {
            if ($b['th'] === $th && $b['bl'] === $bl) {
                $m = self::keMasehi($b['hari']);

                return Carbon::create($m['th'], $m['bl'], $m['tgl']);
            }
        }

        return null;
    }

    /** Sampai tanggal berapa tabel masih pasti, misalnya "11 April 2032". */
    public function batasTabel(): ?string
    {
        if ($this->tabel === []) {
            return null;
        }

        $akhir = $this->tabel[array_key_last($this->tabel)]['hari'] + 29;
        $m = self::keMasehi($akhir);

        return $m['tgl'].' '.self::BULAN_M[$m['bl'] - 1].' '.$m['th'];
    }

    /**
     * Semua keterangan untuk satu tanggal.
     *
     * @return array<string, mixed>
     */
    public function lengkap(CarbonInterface $tgl): array
    {
        $h = $this->hijriah($tgl);
        $pasaran = $this->pasaran($tgl);
        $hari = self::HARI[$tgl->dayOfWeek];

        return [
            'hari' => $hari,
            'pasaran' => $pasaran,
            'hariPasaran' => $hari.' '.$pasaran,
            'tglMasehi' => $tgl->day,
            'blMasehi' => $tgl->month,
            'thMasehi' => $tgl->year,
            'masehi' => $tgl->day.' '.self::BULAN_M[$tgl->month - 1].' '.$tgl->year,
            'tglHijriah' => $h['tgl'] ?? null,
            'blHijriah' => $h['bl'] ?? null,
            'thHijriah' => $h['th'] ?? null,
            'namaBlHijriah' => $h ? self::BULAN_H[$h['bl'] - 1] : null,
            'hijriah' => $h ? $h['tgl'].' '.self::BULAN_H[$h['bl'] - 1].' '.$h['th'].' H' : null,
            'pasti' => $h['pasti'] ?? false,
            'ramadan' => $h !== null && $h['bl'] === 9,
        ];
    }

    /** Nomor hari Julian kembali ke tanggal Masehi. */
    private static function keMasehi(int $z): array
    {
        $a = $z;

        if ($z >= 2299161) {
            $al = floor(($z - 1867216.25) / 36524.25);
            $a = $z + 1 + $al - floor($al / 4);
        }

        $b = $a + 1524;
        $c = floor(($b - 122.1) / 365.25);
        $d = floor(365.25 * $c);
        $e = floor(($b - $d) / 30.6001);

        $hari = $b - $d - floor(30.6001 * $e);
        $bl = $e < 14 ? $e - 1 : $e - 13;
        $th = $bl > 2 ? $c - 4716 : $c - 4715;

        return ['tgl' => (int) $hari, 'bl' => (int) $bl, 'th' => (int) $th];
    }

    private static function dariAngka(int $n): int
    {
        $y = intdiv($n, 10000);
        $m = intdiv($n, 100) % 100;
        $d = $n % 100;

        return (int) floor(self::jdHari($y, $m, $d) + 0.5);
    }

    /**
     * Gabungkan tabel bawaan dengan baris tambahan, lalu urutkan. Baris tambahan yang tanggalnya
     * sama dengan baris bawaan menggantikannya.
     *
     * @return array<int, array{hari:int, th:int, bl:int}>
     */
    private function susun(string $tambahan): array
    {
        $d = [];

        foreach (self::TABEL as [$angka, $th, $bl]) {
            $d[] = ['hari' => self::dariAngka($angka), 'th' => $th, 'bl' => $bl];
        }

        foreach (explode("\n", $tambahan) as $baris) {
            $b = trim($baris);
            if ($b === '' || $b[0] === '#') {
                continue;
            }

            if (preg_match('/(\d{4})-(\d{1,2})-(\d{1,2})\s*=\s*(\d{3,4})\s+(\d{1,2})/', $b, $m) !== 1) {
                continue;
            }

            $d[] = [
                'hari' => (int) floor(self::jdHari((int) $m[1], (int) $m[2], (int) $m[3]) + 0.5),
                'th' => (int) $m[4],
                'bl' => (int) $m[5],
            ];
        }

        usort($d, fn (array $x, array $y) => $x['hari'] <=> $y['hari']);

        $bersih = [];
        foreach ($d as $i => $x) {
            if ($i > 0 && $x['hari'] === $d[$i - 1]['hari']) {
                $bersih[count($bersih) - 1] = $x;
            } else {
                $bersih[] = $x;
            }
        }

        return $bersih;
    }
}
