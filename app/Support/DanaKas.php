<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\PindahPos;
use App\Models\Proyek;
use App\Models\TitipanQurban;
use App\Models\TransaksiKas;
use App\Services\KasService;
use Carbon\CarbonInterface;

/**
 * Saldo per dana di dalam satu buku kas. Dana proyek hanya untuk proyeknya; sisanya di tiap pos adalah
 * dana bebas (boleh dipakai operasional). Penjagaan pengeluaran memakai angka dari sini.
 */
final class DanaKas
{
    /**
     * Saldo dana tiap proyek sampai tanggal tertentu: kas masuk dikurangi kas keluar proyek itu,
     * ditambah dana yang dipindahkan masuk, dikurangi yang dipindahkan keluar, ditambah titipan qurban
     * yang dipakai untuk proyek itu (pengeluarannya sudah tercatat sebagai kas keluar proyek).
     *
     * @return array<int, int> id proyek => saldo
     */
    public static function semuaProyek(CarbonInterface $sampai): array
    {
        $hari = $sampai->toDateString();

        $hasil = TransaksiKas::query()
            ->whereNotNull('proyek_id')
            ->where('tanggal', '<=', $hari)
            ->selectRaw("proyek_id, SUM(CASE WHEN jenis = 'masuk' THEN CAST(jumlah AS SIGNED) ELSE -CAST(jumlah AS SIGNED) END) AS saldo")
            ->groupBy('proyek_id')
            ->pluck('saldo', 'proyek_id')
            ->map(fn ($n) => (int) $n)
            ->all();

        $pindah = PindahPos::query()->where('tanggal', '<=', $hari)
            ->where(fn ($q) => $q->whereNotNull('dari_proyek_id')->orWhereNotNull('ke_proyek_id'))
            ->get(['dari_proyek_id', 'ke_proyek_id', 'jumlah']);
        foreach ($pindah as $p) {
            if ($p->dari_proyek_id !== null) {
                $hasil[$p->dari_proyek_id] = ($hasil[$p->dari_proyek_id] ?? 0) - $p->jumlah;
            }
            if ($p->ke_proyek_id !== null) {
                $hasil[$p->ke_proyek_id] = ($hasil[$p->ke_proyek_id] ?? 0) + $p->jumlah;
            }
        }

        $titipan = TitipanQurban::query()->where('jenis', 'pakai')->whereNotNull('proyek_id')
            ->where('tanggal', '<=', $hari)
            ->selectRaw('proyek_id, SUM(nilai) AS total')->groupBy('proyek_id')->pluck('total', 'proyek_id');
        foreach ($titipan as $id => $total) {
            $hasil[(int) $id] = ($hasil[(int) $id] ?? 0) + (int) $total;
        }

        return $hasil;
    }

    public static function proyek(int $proyekId, CarbonInterface $sampai): int
    {
        return self::semuaProyek($sampai)[$proyekId] ?? 0;
    }

    /**
     * Dana bebas di satu pos ($unitId null = pos umum): saldo pos dikurangi dana proyek yang masih
     * tersimpan di pos itu. Proyek yang sudah minus tidak menambah dana bebas.
     */
    public static function bebas(?int $unitId, CarbonInterface $sampai): int
    {
        $saldoPos = app(KasService::class)->saldoPos($unitId, $sampai);
        $dana = self::semuaProyek($sampai);

        $terikat = 0;
        foreach (Proyek::query()->where('unit_id', $unitId)->pluck('id') as $id) {
            $terikat += max(0, $dana[(int) $id] ?? 0);
        }

        return $saldoPos - $terikat;
    }

    /**
     * Pilihan asal dan tujuan pindah dana: pos umum, tiap pos unit, dan tiap proyek yang belum ditutup.
     * Kode: "umum", "u:{id}", atau "p:{id}".
     *
     * @return list<array{kode: string, nama: string, saldo: int, tujuan: bool}>
     */
    public static function pilihanPindah(string $namaUmum): array
    {
        $kini = now();
        $dana = self::semuaProyek($kini);

        $hasil = [['kode' => 'umum', 'nama' => $namaUmum, 'saldo' => self::bebas(null, $kini), 'tujuan' => true]];
        foreach (\App\Models\Unit::query()->orderBy('nama')->get() as $u) {
            $hasil[] = ['kode' => 'u:'.$u->id, 'nama' => 'Pos '.$u->nama, 'saldo' => self::bebas((int) $u->id, $kini), 'tujuan' => (bool) $u->aktif];
        }
        foreach (Proyek::query()->where('status', '!=', 'ditutup')->orderBy('nama')->get() as $p) {
            $hasil[] = ['kode' => 'p:'.$p->id, 'nama' => 'Proyek '.$p->nama, 'saldo' => $dana[$p->id] ?? 0, 'tujuan' => true];
        }

        return $hasil;
    }

    /**
     * Mengurai kode pilihan menjadi unit dan proyek. Proyek membawa unit proyeknya.
     *
     * @return array{unit_id: ?int, proyek_id: ?int}|null
     */
    public static function urai(string $kode): ?array
    {
        if ($kode === 'umum') {
            return ['unit_id' => null, 'proyek_id' => null];
        }
        if (preg_match('/^u:(\d+)$/', $kode, $m) === 1 && \App\Models\Unit::query()->whereKey((int) $m[1])->exists()) {
            return ['unit_id' => (int) $m[1], 'proyek_id' => null];
        }
        if (preg_match('/^p:(\d+)$/', $kode, $m) === 1 && ($p = Proyek::query()->find((int) $m[1])) !== null) {
            return ['unit_id' => $p->unit_id === null ? null : (int) $p->unit_id, 'proyek_id' => (int) $p->id];
        }

        return null;
    }
}
