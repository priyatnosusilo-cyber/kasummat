<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JadwalIbadah;
use App\Models\PetugasIbadah;
use App\Support\JenisIbadah;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Membuat jadwal mingguan secara berputar. Pekan yang Seninnya jatuh di bulan itu dibuat.
 * Tugas yang sudah terisi tidak diubah, dan putaran melanjutkan dari petugas terakhir.
 */
class JadwalIbadahService
{
    /**
     * @return int jumlah jadwal baru yang dibuat
     */
    public function buatBulan(CarbonInterface $bulan): int
    {
        $urutan = PetugasIbadah::query()
            ->where('aktif', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($urutan === []) {
            return 0;
        }

        $awal = CarbonImmutable::instance($bulan)->startOfMonth();
        $akhir = CarbonImmutable::instance($bulan)->endOfMonth();
        $dibuat = 0;

        foreach (array_keys(JenisIbadah::DAFTAR) as $jenis) {
            $terakhir = JadwalIbadah::query()
                ->where('jenis', $jenis)
                ->where('tanggal', '<', $awal->toDateString())
                ->whereNotNull('petugas_id')
                ->orderByDesc('tanggal')
                ->value('petugas_id');

            $posisi = $terakhir === null ? false : array_search($terakhir, $urutan, true);
            $posisi = $posisi === false ? -1 : $posisi;

            // Pekan yang Seninnya jatuh pada atau sebelum akhir bulan, dimulai dari pekan yang memuat tanggal 1.
            for ($senin = $awal->startOfWeek(CarbonInterface::MONDAY); $senin->lte($akhir); $senin = $senin->addWeek()) {
                $tanggal = JenisIbadah::tanggalTugas($jenis, $senin);
                $ada = JadwalIbadah::query()
                    ->where('tanggal', $tanggal->toDateString())
                    ->where('jenis', $jenis)
                    ->first();

                if ($ada !== null) {
                    $i = $ada->petugas_id === null ? false : array_search($ada->petugas_id, $urutan, true);
                    if ($i !== false) {
                        $posisi = $i;
                    }

                    continue;
                }

                $posisi = ($posisi + 1) % count($urutan);

                JadwalIbadah::create([
                    'tanggal' => $tanggal->toDateString(),
                    'jenis' => $jenis,
                    'petugas_id' => $urutan[$posisi],
                ]);
                $dibuat++;
            }
        }

        return $dibuat;
    }
}
