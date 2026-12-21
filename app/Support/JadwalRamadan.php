<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\JadwalIbadah;
use Carbon\Carbon;

/** Tanggal Ramadan menurut kalender KHGT, dan ringkasan jadwalnya untuk halaman jamaah. */
final class JadwalRamadan
{
    /**
     * Periode Ramadan tahun Hijriah $th; tanpa argumen, Ramadan yang sedang atau akan datang.
     *
     * @return array{th: int, awal: Carbon, akhir: Carbon, hari: int, pasti: bool}|null
     */
    public static function periode(?int $th = null): ?array
    {
        $kalender = new KalenderKhgt();
        if ($th === null) {
            $h = $kalender->hijriah(today());
            if ($h === null) {
                return null;
            }
            // Setelah Ramadan lewat, yang dilihat adalah Ramadan tahun depan.
            $th = $h['bl'] > 9 ? $h['th'] + 1 : $h['th'];
        }

        $awal = $kalender->awalBulanHijriah($th, 9)?->startOfDay();
        if ($awal === null) {
            return null;
        }
        $syawal = $kalender->awalBulanHijriah($th, 10);
        $akhir = $syawal !== null ? $syawal->startOfDay()->subDay() : $awal->copy()->addDays(29);

        return ['th' => $th, 'awal' => $awal, 'akhir' => $akhir, 'hari' => (int) $awal->diffInDays($akhir) + 1, 'pasti' => $syawal !== null];
    }

    /**
     * Hari ini dan besok (atau dua hari pertama bila belum mulai), mulai dua pekan sebelum Ramadan sampai selesai.
     * Null di luar masa itu, sehingga bagian ini hilang sendiri dari halaman jamaah.
     *
     * @return array{periode: array, mulaiDalam: int, hari: list<array{tanggal: Carbon, ke: int, baris: list<array{label: string, nama: string}>}>}|null
     */
    public static function ringkasan(): ?array
    {
        $p = self::periode();
        $sekarang = today();
        if ($p === null || $sekarang->lt($p['awal']->copy()->subDays(14)) || $sekarang->gt($p['akhir'])) {
            return null;
        }

        $mulai = $sekarang->lt($p['awal']) ? $p['awal']->copy() : $sekarang->copy();
        $hari = [];
        foreach ([$mulai, $mulai->copy()->addDay()] as $tanggal) {
            if ($tanggal->gt($p['akhir'])) {
                continue;
            }
            $jadwal = JadwalIbadah::query()->with('petugas')->whereDate('tanggal', $tanggal->toDateString())
                ->whereIn('jenis', array_keys(JenisIbadah::RAMADAN))->get()->keyBy('jenis');
            $baris = [];
            foreach (JenisIbadah::RAMADAN as $kode => $label) {
                $j = $jadwal->get($kode);
                if ($j?->petugas?->nama !== null) {
                    $baris[] = ['label' => $label, 'nama' => $j->petugas->nama];
                }
            }
            $hari[] = ['tanggal' => $tanggal, 'ke' => (int) $p['awal']->diffInDays($tanggal) + 1, 'baris' => $baris];
        }

        return ['periode' => $p, 'mulaiDalam' => $sekarang->lt($p['awal']) ? (int) $sekarang->diffInDays($p['awal']) : 0, 'hari' => $hari];
    }
}
