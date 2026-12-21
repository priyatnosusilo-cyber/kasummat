<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Proyek;
use App\Models\TransaksiKas;
use Illuminate\Support\Collection;

/** Dana per proyek: dana masuk, realisasi keluar, dan sisa anggaran. Dipakai beranda dan dashboard keuangan. */
final class DanaProyek
{
    /** @return Collection<int, array<string, mixed>> */
    public static function daftar(): Collection
    {
        $realisasi = TransaksiKas::query()->whereNotNull('proyek_id')
            ->get(['proyek_id', 'jenis', 'jumlah'])
            ->groupBy('proyek_id');

        $dana = DanaKas::semuaProyek(now());

        return Proyek::query()->orderBy('nama')->get()->map(function (Proyek $p) use ($realisasi, $dana) {
            $grup = $realisasi->get($p->id, collect());
            $masuk = (int) $grup->where('jenis', 'masuk')->sum('jumlah');
            $keluar = (int) $grup->where('jenis', 'keluar')->sum('jumlah');
            $anggaran = (int) $p->anggaran;

            return [
                'id' => $p->id,
                'tampil_publik' => (bool) $p->tampil_publik,
                'nama' => $p->nama,
                'status' => Proyek::STATUS[$p->status] ?? $p->status,
                'anggaran' => $anggaran,
                'masuk' => $masuk,
                'keluar' => $keluar,
                // Saldo dana proyek termasuk pindahan dana (mis. alokasi talangan) dan titipan qurban yang dipakai.
                'saldo' => $dana[$p->id] ?? 0,
                'pindahan' => ($dana[$p->id] ?? 0) - ($masuk - $keluar),
                'sisa' => $anggaran - $masuk,
                // Pencapaian = dana masuk dibagi target (bukan pengeluaran).
                'persen' => $anggaran > 0 ? min(100, (int) round($masuk / $anggaran * 100)) : 0,
            ];
        });
    }
}
