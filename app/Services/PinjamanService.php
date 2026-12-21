<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\AuditLog;
use App\Models\Pinjaman;
use App\Models\PinjamanBayar;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pencatatan pinjaman dan talangan, dengan penjagaan supaya kas tidak menjadi minus karenanya. */
class PinjamanService
{
    public function __construct(private readonly KasService $kas)
    {
    }

    /**
     * Talangan bisa langsung dialokasikan sebagian (atau seluruhnya) ke dana satu proyek; alokasi itu dicatat
     * sebagai pindah dana dari pos talangan ke proyek, jadi sisanya menjadi dana bebas (mis. operasional).
     *
     * @param  array{jenis: string, nama: string, tanggal: string, jumlah: int, akun_id: int, unit_id: ?int, catatan: ?string, rencana_selesai?: ?string, cicilan_bulanan?: ?int, akad_path?: ?string, alokasi_proyek_id?: ?int, alokasi_jumlah?: ?int}  $data
     */
    public function catat(array $data, ?int $oleh): Pinjaman
    {
        $this->bulanTerbuka($data['tanggal']);
        $proyekId = $data['alokasi_proyek_id'] ?? null;
        $alokasi = (int) ($data['alokasi_jumlah'] ?? 0);
        unset($data['alokasi_proyek_id'], $data['alokasi_jumlah']);

        if ($proyekId !== null && $data['jenis'] !== 'talangan') {
            throw ValidationException::withMessages(['alokasi_proyek_id' => 'Alokasi ke proyek hanya untuk talangan.']);
        }
        if ($proyekId !== null && ($alokasi < 1 || $alokasi > $data['jumlah'])) {
            throw ValidationException::withMessages(['alokasi_jumlah' => 'Jumlah untuk proyek harus antara 1 dan jumlah talangan.']);
        }

        return DB::transaction(function () use ($data, $oleh, $proyekId, $alokasi) {
            if ($data['jenis'] === 'dipinjam') {
                $this->cukup($data['jumlah'], $data['akun_id'], $data['unit_id'], $data['tanggal']);
            }

            $pinjaman = Pinjaman::create($data + ['dibuat_oleh' => $oleh]);
            AuditLog::catat($oleh, 'tambah', 'pinjaman', $pinjaman->id, $data);

            if ($proyekId !== null) {
                $proyek = \App\Models\Proyek::query()->findOrFail($proyekId);
                $this->kas->pindahPos([
                    'tanggal' => $data['tanggal'],
                    'dari_unit_id' => $data['unit_id'],
                    'ke_unit_id' => $proyek->unit_id === null ? null : (int) $proyek->unit_id,
                    'dari_proyek_id' => null,
                    'ke_proyek_id' => (int) $proyek->id,
                    'pinjaman_id' => $pinjaman->id,
                    'jumlah' => $alokasi,
                    'alasan' => 'Alokasi talangan dari '.$pinjaman->nama,
                ], $oleh);
            }

            return $pinjaman;
        });
    }

    /**
     * Pemberi talangan mengikhlaskan sebagian atau seluruh sisa utang: utang berkurang tanpa uang keluar.
     * Sebaiknya ada pernyataan tertulis; catatan wajib diisi.
     */
    public function ikhlaskan(Pinjaman $pinjaman, int $jumlah, string $tanggal, string $catatan, ?int $oleh): PinjamanBayar
    {
        if ($pinjaman->jenis !== 'talangan') {
            throw ValidationException::withMessages(['jumlah' => 'Hanya talangan yang bisa diikhlaskan pemberinya.']);
        }
        $this->bulanTerbuka($tanggal);

        return DB::transaction(function () use ($pinjaman, $jumlah, $tanggal, $catatan, $oleh) {
            $sisa = Pinjaman::query()->lockForUpdate()->with('bayar')->findOrFail($pinjaman->id)->sisa();
            if ($jumlah > $sisa) {
                throw ValidationException::withMessages(['jumlah' => 'Melebihi sisa utang: '.Rupiah::format($sisa).'.']);
            }

            $data = ['pinjaman_id' => $pinjaman->id, 'jenis' => 'ikhlas', 'tanggal' => $tanggal, 'jumlah' => $jumlah, 'akun_id' => null, 'catatan' => $catatan];
            $baris = PinjamanBayar::create($data + ['dibuat_oleh' => $oleh]);
            AuditLog::catat($oleh, 'ikhlas', 'pinjaman_bayar', $baris->id, $data);

            return $baris;
        });
    }

    /** @param  array{tanggal: string, jumlah: int, akun_id: int, catatan: ?string}  $data */
    public function bayar(Pinjaman $pinjaman, array $data, ?int $oleh): PinjamanBayar
    {
        $this->bulanTerbuka($data['tanggal']);

        return DB::transaction(function () use ($pinjaman, $data, $oleh) {
            $sisa = Pinjaman::query()->lockForUpdate()->findOrFail($pinjaman->id)->sisa();
            if ($data['jumlah'] > $sisa) {
                throw ValidationException::withMessages(['jumlah' => 'Melebihi sisa pinjaman: '.Rupiah::format($sisa).'.']);
            }
            // Membayar talangan mengeluarkan uang kas.
            if ($pinjaman->jenis === 'talangan') {
                $this->cukup($data['jumlah'], $data['akun_id'], $pinjaman->unit_id, $data['tanggal']);
            }

            $bayar = PinjamanBayar::create($data + ['pinjaman_id' => $pinjaman->id, 'dibuat_oleh' => $oleh]);
            AuditLog::catat($oleh, 'tambah', 'pinjaman_bayar', $bayar->id, $data + ['pinjaman_id' => $pinjaman->id]);

            return $bayar;
        });
    }

    public function hapus(Pinjaman $pinjaman, ?int $oleh): void
    {
        $this->bulanTerbuka($pinjaman->tanggal->toDateString());

        if ($pinjaman->bayar()->exists()) {
            throw ValidationException::withMessages(['pinjaman' => 'Hapus dulu catatan pembayarannya.']);
        }
        DB::transaction(function () use ($pinjaman, $oleh) {
            // Alokasi ke proyek dibatalkan dulu (gagal bila dana proyeknya sudah terpakai).
            foreach ($pinjaman->alokasi()->get() as $alokasi) {
                $this->kas->batalPindah($alokasi, $oleh);
            }
            // Menghapus talangan menarik kembali uang yang pernah masuk.
            if ($pinjaman->jenis === 'talangan') {
                $this->cukup($pinjaman->jumlah, (int) $pinjaman->akun_id, $pinjaman->unit_id, now()->toDateString());
            }

            AuditLog::catat($oleh, 'hapus', 'pinjaman', $pinjaman->id, $pinjaman->only(['jenis', 'nama', 'jumlah']) + ['tanggal' => $pinjaman->tanggal->toDateString()]);
            $pinjaman->delete();
        });
    }

    public function hapusBayar(PinjamanBayar $bayar, ?int $oleh): void
    {
        $this->bulanTerbuka($bayar->tanggal->toDateString());

        // Menghapus pengembalian pinjaman menarik kembali uang yang pernah masuk. Baris "diikhlaskan" tidak menggerakkan uang.
        if ($bayar->pinjaman->jenis === 'dipinjam' && ! $bayar->diikhlaskan()) {
            $this->cukup($bayar->jumlah, (int) $bayar->akun_id, $bayar->pinjaman->unit_id, now()->toDateString());
        }

        DB::transaction(function () use ($bayar, $oleh) {
            AuditLog::catat($oleh, 'hapus', 'pinjaman_bayar', $bayar->id, ['pinjaman_id' => $bayar->pinjaman_id, 'jumlah' => $bayar->jumlah, 'tanggal' => $bayar->tanggal->toDateString()]);
            $bayar->delete();
        });
    }

    /** Uang keluar harus tersedia di akun dan di dana bebas posnya, pada tanggal itu maupun sekarang. */
    private function cukup(int $jumlah, int $akunId, ?int $unitId, string $tanggal): void
    {
        $akun = AkunKas::query()->findOrFail($akunId);
        $saatItu = Carbon::parse($tanggal);

        $tersedia = min(
            $this->kas->saldoAkun($akun, $saatItu),
            $this->kas->saldoAkun($akun, now()),
            // Hanya dana bebas: dana proyek tidak boleh dipakai membayar atau meminjamkan.
            \App\Support\DanaKas::bebas($unitId, $saatItu),
            \App\Support\DanaKas::bebas($unitId, now()),
        );

        if ($jumlah > $tersedia) {
            throw ValidationException::withMessages(['jumlah' => 'Saldo kas (dana bebas, di luar dana proyek) tidak cukup. Yang tersedia: '.Rupiah::format(max(0, $tersedia)).'.']);
        }
    }

    private function bulanTerbuka(string $tanggal): void
    {
        $bulan = Carbon::parse($tanggal)->format('Y-m');

        if ($this->kas->sudahDitutup($bulan)) {
            throw ValidationException::withMessages(['tanggal' => 'Bulan '.$bulan.' sudah ditutup. Catatan di bulan ini tidak bisa diubah.']);
        }
    }
}
