<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Kuitansi;
use Illuminate\Support\Str;

/**
 * Rekap kuitansi satu kategori per nama dan per bulan, mis. iuran parkir bertarget bulanan.
 * Nama yang pernah membayar tahun ini atau tahun lalu tetap tampil walau belum membayar lagi.
 */
final class RekapKuitansi
{
    /**
     * @return array{bulan: list<int>, baris: list<array{nama: string, perBulan: array<int, int>, total: int, selisih: ?int}>,
     *               totalBulan: array<int, int>, total: int, tanpaNama: array{jumlah: int, total: int}}
     */
    public static function buat(int $kategoriId, int $tahun, int $target): array
    {
        $semua = Kuitansi::query()
            ->where('kategori_id', $kategoriId)
            ->where('status', 'aktif')
            ->whereIn('tahun', [$tahun - 1, $tahun])
            ->orderBy('tanggal')->orderBy('id')
            ->get(['tahun', 'tanggal', 'donatur', 'anonim', 'jumlah']);

        $tanpaNama = $semua->filter(fn (Kuitansi $k) => $k->tahun === $tahun && ($k->anonim || trim((string) $k->donatur) === ''));
        $bernama = $semua->filter(fn (Kuitansi $k) => ! $k->anonim && trim((string) $k->donatur) !== '');

        // Bulan terakhir yang dihitung: bulan berjalan untuk tahun ini, Desember untuk tahun yang sudah lewat.
        $akhir = $tahun < now()->year ? 12 : ($tahun > now()->year ? 0 : now()->month);
        $akhir = max($akhir, (int) $semua->where('tahun', $tahun)->max(fn (Kuitansi $k) => $k->tanggal->month));

        $orang = [];
        // Huruf besar kecil dan spasi ganda tidak membedakan orang.
        foreach ($bernama->groupBy(fn (Kuitansi $k) => Str::lower(Str::squish($k->donatur))) as $milik) {
            $kini = $milik->where('tahun', $tahun);
            // Target dihitung sejak bulan pertama membayar; yang sudah membayar tahun lalu sejak Januari.
            $mulai = $milik->count() > $kini->count() ? 1 : (int) $kini->first()->tanggal->month;
            $perBulan = [];
            foreach ($kini as $k) {
                $perBulan[$k->tanggal->month] = ($perBulan[$k->tanggal->month] ?? 0) + $k->jumlah;
            }
            $total = (int) $kini->sum('jumlah');
            $orang[] = [
                'nama' => Str::squish($milik->last()->donatur),
                'mulai' => $mulai,
                'perBulan' => $perBulan,
                'total' => $total,
                'selisih' => $target > 0 && $akhir >= $mulai ? $total - $target * ($akhir - $mulai + 1) : null,
            ];
        }
        usort($orang, fn (array $a, array $b) => strnatcasecmp($a['nama'], $b['nama']));

        $awal = $orang === [] ? $akhir : min(array_column($orang, 'mulai'));
        $bulan = $orang === [] || $akhir === 0 ? [] : range($awal, $akhir);

        $totalBulan = [];
        foreach ($bulan as $b) {
            $totalBulan[$b] = array_sum(array_map(fn (array $o) => $o['perBulan'][$b] ?? 0, $orang));
        }

        return [
            'bulan' => $bulan,
            'baris' => $orang,
            'totalBulan' => $totalBulan,
            'total' => array_sum($totalBulan),
            'tanpaNama' => ['jumlah' => $tanpaNama->count(), 'total' => (int) $tanpaNama->sum('jumlah')],
        ];
    }
}
