<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\PindahPos;
use App\Models\TransaksiKas;
use App\Models\Unit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Sub lembaga: nama unit per kegiatan (dipakai di judul halaman, kuitansi, dan halaman publik)
 * serta saldo per pos unit di dalam satu buku kas.
 */
final class SubLembaga
{
    /** Kegiatan yang bisa diberi nama unit => [label, modul]. */
    public const KEGIATAN = [
        'santri' => ['Data santri dan infaq pendidikan', 'E1'],
        'jadwal' => ['Jadwal imam, muadzin, dan khatib', 'A1'],
        'takmir' => ['Struktur takmir', 'C1'],
        'qurban' => ['Tabungan qurban', 'B3'],
        'zakat' => ['Zakat fitrah', 'B4'],
    ];

    /** @return Collection<int, Unit> unit yang masih aktif, untuk pilihan di formulir. */
    public static function aktif(): Collection
    {
        return Unit::query()->where('aktif', true)->orderBy('nama')->get();
    }

    /** Unit yang dipilih ketua untuk satu kegiatan, atau null (memakai nama lembaga saja). */
    public static function untuk(string $kegiatan): ?Unit
    {
        $id = PengaturanLembaga::get('unit_'.$kegiatan);

        return $id === null ? null : Unit::query()->where('aktif', true)->find((int) $id);
    }

    public static function nama(string $kegiatan): ?string
    {
        return self::untuk($kegiatan)?->nama;
    }

    /** @param  array<string, mixed>  $pilihan  kegiatan => id unit atau kosong */
    public static function simpanPemetaan(array $pilihan): void
    {
        foreach (array_keys(self::KEGIATAN) as $kegiatan) {
            $nilai = $pilihan[$kegiatan] ?? null;
            PengaturanLembaga::set('unit_'.$kegiatan, $nilai === null || $nilai === '' ? null : (string) (int) $nilai);
        }
    }

    /**
     * Saldo per pos unit sampai tanggal tertentu, dari satu buku kas. Pos umum adalah sisa saldo kas umum
     * (termasuk saldo awal akun) setelah dikurangi semua pos unit, sehingga jumlah semua baris = kas umum.
     * Unit nonaktif tanpa saldo tidak ditampilkan. Kosong bila lembaga tidak memakai sub lembaga.
     *
     * @return list<array{nama: string, saldo: int}>
     */
    public static function saldo(int $kasUmum, CarbonInterface $sampai, string $namaUmum): array
    {
        $unit = Unit::query()->orderBy('nama')->get();
        if ($unit->isEmpty()) {
            return [];
        }

        $mutasi = self::mutasi($sampai);

        $baris = [['nama' => $namaUmum, 'saldo' => $kasUmum - array_sum($mutasi)]];
        foreach ($unit as $u) {
            $saldo = (int) ($mutasi[$u->id] ?? 0);
            if ($u->aktif || $saldo !== 0) {
                $baris[] = ['nama' => $u->nama, 'saldo' => $saldo];
            }
        }

        return $baris;
    }

    /**
     * Saldo tiap pos unit (tanpa pos umum) sampai tanggal tertentu: kas masuk dikurangi kas keluar,
     * ditambah dana yang dipindahkan masuk dan dikurangi yang dipindahkan keluar.
     *
     * @return array<int, int> id unit => saldo
     */
    public static function mutasi(CarbonInterface $sampai): array
    {
        $hari = $sampai->toDateString();
        $hasil = TransaksiKas::query()
            ->whereNotNull('unit_id')
            ->where('tanggal', '<=', $hari)
            ->selectRaw("unit_id, SUM(CASE WHEN jenis = 'masuk' THEN CAST(jumlah AS SIGNED) ELSE -CAST(jumlah AS SIGNED) END) AS saldo")
            ->groupBy('unit_id')
            ->pluck('saldo', 'unit_id')
            ->map(fn ($n) => (int) $n)
            ->all();

        foreach (PindahPos::query()->where('tanggal', '<=', $hari)->get(['dari_unit_id', 'ke_unit_id', 'jumlah']) as $p) {
            if ($p->dari_unit_id !== null) {
                $hasil[$p->dari_unit_id] = ($hasil[$p->dari_unit_id] ?? 0) - $p->jumlah;
            }
            if ($p->ke_unit_id !== null) {
                $hasil[$p->ke_unit_id] = ($hasil[$p->ke_unit_id] ?? 0) + $p->jumlah;
            }
        }

        foreach (ArusPinjaman::daftar(null, $sampai) as $p) {
            if ($p['unit_id'] !== null) {
                $hasil[$p['unit_id']] = ($hasil[$p['unit_id']] ?? 0) + $p['nilai'];
            }
        }

        return $hasil;
    }
}
