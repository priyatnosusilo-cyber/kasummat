<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\TitipanQurban;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tabungan qurban (B3). Setoran penabung adalah titipan, bukan pendapatan lembaga.
 * Setiap gerak titipan juga tercatat di buku kas, sehingga kas umum = saldo akun − titipan yang belum dipakai.
 */
class QurbanService
{
    public function __construct(private readonly KasService $kas)
    {
    }

    public function saldoPenabung(PenabungQurban $penabung): int
    {
        $titipan = TitipanQurban::query()->where('penabung_id', $penabung->id);

        return (int) (clone $titipan)->where('jenis', 'setor')->sum('nilai')
            - (int) (clone $titipan)->where('jenis', 'kembali')->sum('nilai')
            - (int) (clone $titipan)->where('jenis', 'pakai')->sum('nilai');
    }

    /** Total titipan qurban yang belum dikembalikan atau dipakai. */
    public function totalTitipan(): int
    {
        return (int) TitipanQurban::query()->where('jenis', 'setor')->sum('nilai')
            - (int) TitipanQurban::query()->where('jenis', 'kembali')->sum('nilai')
            - (int) TitipanQurban::query()->where('jenis', 'pakai')->sum('nilai');
    }

    /**
     * Nomor tanda terima tiap setoran: QRB/KODE/tahun/urut. Urut dihitung dari urutan pencatatan (id),
     * sehingga setoran baru atau bertanggal mundur tidak menggeser nomor yang sudah terbit.
     *
     * @return array<int, string> id titipan => nomor
     */
    public function nomorTandaTerima(string $kodeLembaga): array
    {
        $urut = [];
        $nomor = [];

        foreach (TitipanQurban::query()->where('jenis', 'setor')->orderBy('id')->get(['id', 'tanggal']) as $t) {
            $tahun = $t->tanggal->year;
            $urut[$tahun] = ($urut[$tahun] ?? 0) + 1;
            $nomor[$t->id] = sprintf('QRB/%s/%d/%06d', $kodeLembaga, $tahun, $urut[$tahun]);
        }

        return $nomor;
    }

    /** Saldo titipan penabung tepat setelah satu catatan titipan dibuat. */
    public function saldoSampai(TitipanQurban $sampai): int
    {
        return (int) TitipanQurban::query()->where('penabung_id', $sampai->penabung_id)->where('id', '<=', $sampai->id)
            ->get(['jenis', 'nilai'])
            ->sum(fn (TitipanQurban $t) => $t->jenis === 'setor' ? $t->nilai : -$t->nilai);
    }

    /** @param  array{tanggal: string, akun_id: int, nilai: int, bukti_path: ?string, catatan: ?string}  $data */
    public function setor(PenabungQurban $penabung, array $data, ?int $oleh): TitipanQurban
    {
        return DB::transaction(function () use ($penabung, $data, $oleh) {
            $transaksi = $this->kas->catat([
                'tanggal' => $data['tanggal'],
                'akun_id' => $data['akun_id'],
                'jenis' => 'masuk',
                'kategori_id' => null,
                'proyek_id' => null,
                'jumlah' => $data['nilai'],
                'uraian' => 'Setoran qurban — '.$penabung->nama,
                'bukti_path' => $data['bukti_path'] ?? null,
            ], $oleh);

            return TitipanQurban::create([
                'penabung_id' => $penabung->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'setor',
                'nilai' => $data['nilai'],
                'transaksi_id' => $transaksi->id,
                'bukti_path' => $data['bukti_path'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    /** @param  array{tanggal: string, akun_id: int, nilai: int, catatan: ?string}  $data */
    public function kembalikan(PenabungQurban $penabung, array $data, ?int $oleh): TitipanQurban
    {
        $this->pastikanSaldo($penabung, (int) $data['nilai']);

        return DB::transaction(function () use ($penabung, $data, $oleh) {
            $transaksi = $this->kas->catat([
                'tanggal' => $data['tanggal'],
                'akun_id' => $data['akun_id'],
                'jenis' => 'keluar',
                'kategori_id' => null,
                'proyek_id' => null,
                'jumlah' => $data['nilai'],
                'uraian' => 'Pengembalian dana qurban — '.$penabung->nama,
            ], $oleh, KasService::PERIKSA_AKUN);

            return TitipanQurban::create([
                'penabung_id' => $penabung->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'kembali',
                'nilai' => $data['nilai'],
                'transaksi_id' => $transaksi->id,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    /** Dana titipan dipakai membeli hewan: dicatat sebagai pengeluaran di proyek kurban. */
    /** @param  array{tanggal: string, akun_id: int, nilai: int, proyek_id: int, catatan: ?string}  $data */
    public function pakai(PenabungQurban $penabung, array $data, ?int $oleh): TitipanQurban
    {
        $this->pastikanSaldo($penabung, (int) $data['nilai']);

        $proyek = Proyek::query()->whereKey($data['proyek_id'])->first();
        if ($proyek === null || $proyek->tipe !== 'kurban') {
            throw ValidationException::withMessages(['proyek_id' => 'Pilih proyek bertipe kurban.']);
        }

        return DB::transaction(function () use ($penabung, $data, $oleh) {
            $transaksi = $this->kas->catat([
                'tanggal' => $data['tanggal'],
                'akun_id' => $data['akun_id'],
                'jenis' => 'keluar',
                'kategori_id' => null,
                'proyek_id' => $data['proyek_id'],
                'jumlah' => $data['nilai'],
                'uraian' => 'Pembelian hewan dari titipan qurban — '.$penabung->nama,
            ], $oleh, KasService::PERIKSA_AKUN);

            return TitipanQurban::create([
                'penabung_id' => $penabung->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'pakai',
                'nilai' => $data['nilai'],
                'transaksi_id' => $transaksi->id,
                'proyek_id' => $data['proyek_id'],
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    private function pastikanSaldo(PenabungQurban $penabung, int $nilai): void
    {
        $saldo = $this->saldoPenabung($penabung);

        if ($nilai > $saldo) {
            throw ValidationException::withMessages([
                'nilai' => 'Melebihi saldo titipan penabung ini (Rp '.number_format($saldo, 0, ',', '.').').',
            ]);
        }
    }
}
