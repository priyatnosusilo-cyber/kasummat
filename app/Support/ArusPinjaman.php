<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Pinjaman;
use App\Models\PinjamanBayar;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Gerak uang akibat pinjaman dan talangan, sebagai satu daftar bertanda (masuk positif, keluar negatif).
 * Dipakai untuk saldo akun, saldo pos, dan laporan, supaya semuanya menghitung dari sumber yang sama.
 */
final class ArusPinjaman
{
    /** @return Collection<int, array{tanggal: CarbonInterface, akun_id: int, unit_id: ?int, nilai: int, jenis: string, nama: string, catatan: ?string}> */
    public static function daftar(?CarbonInterface $awal, CarbonInterface $akhir): Collection
    {
        $saring = fn ($q) => $q->where('tanggal', '<=', $akhir->toDateString())
            ->when($awal !== null, fn ($q) => $q->where('tanggal', '>=', $awal->toDateString()));

        $pokok = $saring(Pinjaman::query())->get()->toBase()->map(fn (Pinjaman $p) => [
            'tanggal' => $p->tanggal,
            'akun_id' => (int) $p->akun_id,
            'unit_id' => $p->unit_id === null ? null : (int) $p->unit_id,
            'nilai' => $p->jenis === 'talangan' ? $p->jumlah : -$p->jumlah,
            'jenis' => $p->jenis === 'talangan' ? 'Talangan diterima' : 'Dipinjamkan',
            'nama' => $p->nama,
            'catatan' => $p->catatan,
        ]);

        // Bagian yang diikhlaskan pemberi talangan tidak menggerakkan uang, jadi tidak masuk daftar ini.
        $bayar = $saring(PinjamanBayar::query())->where('jenis', '!=', 'ikhlas')->with('pinjaman')->get()->toBase()->map(fn (PinjamanBayar $b) => [
            'tanggal' => $b->tanggal,
            'akun_id' => (int) $b->akun_id,
            'unit_id' => $b->pinjaman->unit_id === null ? null : (int) $b->pinjaman->unit_id,
            'nilai' => $b->pinjaman->jenis === 'talangan' ? -$b->jumlah : $b->jumlah,
            'jenis' => $b->pinjaman->jenis === 'talangan' ? 'Pengembalian talangan' : 'Pinjaman dikembalikan',
            'nama' => $b->pinjaman->nama,
            'catatan' => $b->catatan,
        ]);

        return $pokok->concat($bayar)->sortBy(fn (array $r) => $r['tanggal']->toDateString())->values();
    }

    public static function akun(int $akunId, CarbonInterface $sampai): int
    {
        return (int) self::daftar(null, $sampai)->where('akun_id', $akunId)->sum('nilai');
    }

    /** @return array{utang: int, piutang: int} sisa yang belum lunas saat ini */
    public static function sisa(): array
    {
        $semua = Pinjaman::query()->with('bayar')->get();

        return [
            'utang' => (int) $semua->where('jenis', 'talangan')->sum(fn (Pinjaman $p) => $p->sisa()),
            'piutang' => (int) $semua->where('jenis', 'dipinjam')->sum(fn (Pinjaman $p) => $p->sisa()),
        ];
    }
}
