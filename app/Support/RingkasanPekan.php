<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\JadwalIbadah;
use Carbon\Carbon;

/** Jadwal petugas ibadah untuk pekan berjalan (Senin sampai Ahad). Dipakai beranda pengurus dan halaman publik. */
final class RingkasanPekan
{
    /** @return array{pekan: string, baris: list<array{jenis: string, tanggal: string, nama: string, pengganti: ?string}>, belumDiisi: int} */
    public static function buat(): array
    {
        $senin = now()->startOfWeek(Carbon::MONDAY);
        $belumDiisi = 0;
        $baris = [];

        foreach (JenisIbadah::DAFTAR as $kode => $label) {
            $tanggal = JenisIbadah::tanggalTugas($kode, $senin);
            $jadwal = JadwalIbadah::query()->with(['petugas', 'pengganti'])
                ->where('jenis', $kode)->whereDate('tanggal', $tanggal->toDateString())->first();

            $nama = $jadwal?->petugas?->nama;
            if ($nama === null) {
                $belumDiisi++;
            }

            $baris[] = [
                'jenis' => $label,
                'tanggal' => $tanggal->translatedFormat('l, d M Y'),
                'nama' => $nama ?? 'Belum diisi',
                'pengganti' => $jadwal?->pengganti?->nama,
            ];
        }

        return [
            'pekan' => $senin->translatedFormat('d M').' – '.$senin->copy()->addDays(6)->translatedFormat('d M Y'),
            'baris' => $baris,
            'belumDiisi' => $belumDiisi,
        ];
    }
}
