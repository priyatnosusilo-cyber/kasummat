<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Kuitansi;
use App\Models\KategoriKas;
use App\Models\NomorSeriKuitansi;
use App\Models\TransaksiKas;
use App\Support\PengaturanLembaga;
use App\Support\SubLembaga;
use App\Support\Terbilang;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kuitansi infaq dan sedekah. Menerbitkan kuitansi sekaligus mencatat kas masuk, dan pembatalan
 * mencatat kas keluar sebagai koreksi, sehingga buku kas tetap seimbang dan dapat ditelusuri.
 */
class KuitansiService
{
    /** Jenis kuitansi: awalan nomor, nama, dan kategori kas yang dipakai. */
    public const JENIS = [
        'infaq' => ['nama' => 'Infaq', 'awalan' => 'KWT', 'kategori' => 'Infaq jumat'],
        'sedekah' => ['nama' => 'Sedekah', 'awalan' => 'SDQ', 'kategori' => 'Sedekah'],
        'infaq-pendidikan' => ['nama' => 'Infaq pendidikan', 'awalan' => 'IPD', 'kategori' => 'Infaq pendidikan'],
        // Zakat fitrah: kuitansi terpisah dan tidak masuk kas umum (lihat terbitkanZakat).
        'zakat' => ['nama' => 'Zakat fitrah', 'awalan' => 'ZKT', 'kategori' => null],
    ];

    /** Kode lembaga pada nomor kuitansi (bisa diatur bendahara). */
    public static function kodeLembaga(): string
    {
        return strtoupper((string) PengaturanLembaga::get('kode_kuitansi', (string) tenant()?->getTenantKey()));
    }

    public function __construct(private readonly KasService $kas)
    {
    }

    /**
     * @param  array{tanggal: CarbonInterface, akun_id: int, jenis: string, donatur: ?string, anonim: bool, jumlah: int, uraian: ?string, kategori_id?: ?int}  $data
     */
    public function terbitkan(array $data, ?int $oleh, string $kodeLembaga): Kuitansi
    {
        $jenis = $data['jenis'];
        $tahun = (int) $data['tanggal']->year;

        // Infaq pendidikan dan zakat mengikuti unit yang dipilih ketua untuk kegiatannya; infaq dan sedekah dipilih di formulir.
        $unitId = match ($jenis) {
            'infaq-pendidikan' => SubLembaga::untuk('santri')?->id,
            'zakat' => SubLembaga::untuk('zakat')?->id,
            default => ($data['unit_id'] ?? null) ? (int) $data['unit_id'] : null,
        };

        // Infaq dan sedekah boleh diberi kategori sendiri (mis. Infaq parkir); lainnya mengikuti jenisnya.
        $pilihan = in_array($jenis, ['infaq', 'sedekah'], true) && ($data['kategori_id'] ?? null)
            ? KategoriKas::query()->find((int) $data['kategori_id'])
            : null;
        $kategoriId = $pilihan?->id ?? KategoriKas::query()->where('nama', self::JENIS[$jenis]['kategori'])->value('id');
        $data['uraian'] = $data['uraian'] ?: $pilihan?->nama;

        return DB::transaction(function () use ($data, $oleh, $jenis, $tahun, $kodeLembaga, $unitId, $kategoriId) {
            [$nomor, $urut] = $this->nomorBaru($jenis, $tahun, $kodeLembaga);

            // Kuitansi zakat tidak masuk kas umum; buku zakat dicatat terpisah.
            $transaksi = $jenis === 'zakat' ? null : $this->kas->catat([
                'tanggal' => $data['tanggal']->toDateString(),
                'akun_id' => $data['akun_id'],
                'unit_id' => $unitId,
                'jenis' => 'masuk',
                'kategori_id' => $kategoriId,
                'jumlah' => $data['jumlah'],
                'uraian' => 'Kuitansi '.$nomor.' — '.($data['uraian'] ?: self::JENIS[$jenis]['nama']),
            ], $oleh);

            $kuitansi = Kuitansi::create([
                'jenis' => $jenis,
                'kategori_id' => $kategoriId,
                'unit_id' => $unitId,
                'nomor' => $nomor,
                'tahun' => $tahun,
                'nomor_urut' => $urut,
                'tanggal' => $data['tanggal']->toDateString(),
                'donatur' => $data['anonim'] ? null : (Str::squish((string) $data['donatur']) ?: null),
                'anonim' => $data['anonim'],
                'jumlah' => $data['jumlah'],
                'terbilang' => Terbilang::rupiah($data['jumlah']),
                'uraian' => $data['uraian'] ?: null,
                'bermaterai' => PengaturanLembaga::perluMaterai((int) $data['jumlah']),
                'bendahara_nama' => PengaturanLembaga::get('bendahara_nama'),
                'token' => Str::random(40),
                'transaksi_id' => $transaksi?->id,
                'status' => 'aktif',
                'dibuat_oleh' => $oleh,
            ]);

            AuditLog::catat($oleh, 'terbitkan', 'kuitansi', $kuitansi->id, ['nomor' => $nomor, 'jumlah' => $kuitansi->jumlah]);

            return $kuitansi;
        });
    }

    /**
     * Kuitansi untuk kas masuk yang sudah tercatat (satu pintu lewat buku kas): tidak mencatat kas lagi,
     * jadi uang yang sama tidak terhitung dua kali. Satu transaksi hanya boleh punya satu kuitansi.
     *
     * @param  array{jenis: string, donatur: ?string, anonim: bool, uraian?: ?string}  $data
     */
    public function terbitkanUntuk(TransaksiKas $transaksi, array $data, ?int $oleh, string $kodeLembaga): Kuitansi
    {
        $jenis = $data['jenis'];
        if (! in_array($jenis, ['infaq', 'sedekah'], true)) {
            throw ValidationException::withMessages(['jenis_kuitansi' => 'Pilih kuitansi infaq atau sedekah.']);
        }

        return DB::transaction(function () use ($transaksi, $data, $oleh, $jenis, $kodeLembaga) {
            // Kunci baris transaksi supaya dua klik bersamaan tidak menerbitkan dua kuitansi.
            $t = TransaksiKas::query()->lockForUpdate()->find($transaksi->id);
            if ($t === null || $t->jenis !== 'masuk') {
                throw ValidationException::withMessages(['transaksi' => 'Kuitansi hanya untuk kas masuk.']);
            }
            if (isset(TransaksiKas::idTerkunci()[$t->id])) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi ini sudah punya kuitansi atau berasal dari tabungan qurban.']);
            }

            $tahun = (int) $t->tanggal->year;
            [$nomor, $urut] = $this->nomorBaru($jenis, $tahun, $kodeLembaga);
            $kategoriId = $t->kategori_id ?? KategoriKas::query()->where('nama', self::JENIS[$jenis]['kategori'])->value('id');

            $kuitansi = Kuitansi::create([
                'jenis' => $jenis,
                'kategori_id' => $kategoriId,
                'unit_id' => $t->unit_id,
                'nomor' => $nomor,
                'tahun' => $tahun,
                'nomor_urut' => $urut,
                'tanggal' => $t->tanggal->toDateString(),
                'donatur' => $data['anonim'] ? null : (Str::squish((string) $data['donatur']) ?: null),
                'anonim' => $data['anonim'],
                'jumlah' => $t->jumlah,
                'terbilang' => Terbilang::rupiah($t->jumlah),
                'uraian' => ($data['uraian'] ?? null) ?: $t->uraian,
                'bermaterai' => PengaturanLembaga::perluMaterai((int) $t->jumlah),
                'bendahara_nama' => PengaturanLembaga::get('bendahara_nama'),
                'token' => Str::random(40),
                'transaksi_id' => $t->id,
                'status' => 'aktif',
                'dibuat_oleh' => $oleh,
            ]);

            AuditLog::catat($oleh, 'terbitkan', 'kuitansi', $kuitansi->id, ['nomor' => $nomor, 'jumlah' => $kuitansi->jumlah, 'transaksi_id' => $t->id]);

            return $kuitansi;
        });
    }

    /** @return array{0: string, 1: int} nomor kuitansi dan nomor urutnya; dipanggil di dalam transaksi DB. */
    private function nomorBaru(string $jenis, int $tahun, string $kodeLembaga): array
    {
        $seri = NomorSeriKuitansi::query()->where('jenis', $jenis)->where('tahun', $tahun)->lockForUpdate()->first()
            ?? NomorSeriKuitansi::create(['jenis' => $jenis, 'tahun' => $tahun, 'terakhir' => 0]);

        $urut = $seri->terakhir + 1;
        $seri->update(['terakhir' => $urut]);

        return [sprintf('%s/%s/%d/%06d', self::JENIS[$jenis]['awalan'], $kodeLembaga, $tahun, $urut), $urut];
    }

    public function batalkan(Kuitansi $kuitansi, string $alasan, ?int $oleh): void
    {
        if ($kuitansi->status === 'void') {
            throw ValidationException::withMessages(['alasan' => 'Kuitansi ini sudah dibatalkan.']);
        }

        DB::transaction(function () use ($kuitansi, $alasan, $oleh) {
            $akunId = $kuitansi->transaksi?->akun_id;

            // Koreksi di buku kas: kas keluar sebesar kuitansi yang dibatalkan. Kuitansi asli tetap ada sebagai jejak.
            // Kuitansi zakat tidak punya transaksi kas, jadi tidak ada koreksi.
            if ($kuitansi->transaksi_id !== null) $this->kas->catat([
                'tanggal' => now()->toDateString(),
                'akun_id' => $akunId,
                'unit_id' => $kuitansi->transaksi?->unit_id,
                'jenis' => 'keluar',
                'kategori_id' => null,
                'jumlah' => $kuitansi->jumlah,
                'uraian' => 'Pembatalan kuitansi '.$kuitansi->nomor,
            ], $oleh, KasService::PERIKSA_TIDAK);

            $kuitansi->update([
                'status' => 'void',
                'void_alasan' => $alasan,
                'void_oleh' => $oleh,
                'void_at' => now(),
            ]);

            AuditLog::catat($oleh, 'batalkan', 'kuitansi', $kuitansi->id, ['nomor' => $kuitansi->nomor, 'alasan' => $alasan]);
        });
    }
}
