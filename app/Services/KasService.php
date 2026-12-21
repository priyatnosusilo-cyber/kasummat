<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\AuditLog;
use App\Models\PindahPos;
use App\Support\ArusPinjaman;
use App\Support\Rupiah;
use App\Support\SubLembaga;
use App\Models\TransaksiBatal;
use App\Models\TransaksiKas;
use App\Models\TitipanQurban;
use App\Models\TutupBuku;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan buku kas: transaksi bulan yang sudah ditutup tidak bisa ditambah atau diubah,
 * setiap perubahan tercatat di audit log, dan saldo dihitung dari saldo awal akun.
 */
class KasService
{
    /** Penjagaan saldo saat mencatat: akun dan dananya (bawaan), hanya akun, atau tanpa penjagaan. */
    public const PERIKSA_SEMUA = 'semua';

    public const PERIKSA_AKUN = 'akun';

    public const PERIKSA_TIDAK = 'tidak';

    /**
     * @param  array<string, mixed>  $data
     * @param  string  $periksa  PERIKSA_AKUN untuk keluar yang dananya dijaga sendiri (titipan qurban),
     *                           PERIKSA_TIDAK hanya untuk koreksi otomatis (pembatalan kuitansi).
     */
    public function catat(array $data, ?int $oleh, string $periksa = self::PERIKSA_SEMUA): TransaksiKas
    {
        $this->pastikanBulanTerbuka($data['tanggal']);
        $this->pastikanProyekAktif($this->idOpsional($data['proyek_id'] ?? null));
        $this->pastikanPos($this->idOpsional($data['pos_id'] ?? null), $this->idOpsional($data['proyek_id'] ?? null));
        $data = $this->ikutUnitProyek($data);

        return DB::transaction(function () use ($data, $oleh, $periksa) {
            $calon = new TransaksiKas($data);

            return $this->jagaSaldo($calon, $periksa, function () use ($data, $oleh) {
                $transaksi = TransaksiKas::create($data + ['dibuat_oleh' => $oleh]);
                AuditLog::catat($oleh, 'tambah', 'transaksi_kas', $transaksi->id, $this->ringkas($transaksi));

                return $transaksi;
            });
        });
    }

    /**
     * Transaksi proyek selalu berada di pos unit proyeknya, supaya dana proyek dan dana bebas tiap pos
     * dihitung dari tempat yang sama.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function ikutUnitProyek(array $data): array
    {
        if (($proyekId = $this->idOpsional($data['proyek_id'] ?? null)) !== null) {
            $data['unit_id'] = \App\Models\Proyek::query()->whereKey($proyekId)->value('unit_id');
        }

        return $data;
    }

    /**
     * Menjalankan $simpan, lalu memastikan tidak ada saldo yang menjadi minus karenanya, pada tanggal
     * transaksi maupun hari ini. Saldo yang sudah minus sebelumnya (data lama) tidak menghalangi,
     * selama perubahan ini tidak membuatnya makin minus. Bila dilanggar, semua dibatalkan.
     *
     * @template T
     *
     * @param  callable(): T  $simpan
     * @return T
     */
    private function jagaSaldo(TransaksiKas $calon, string $periksa, callable $simpan, ?TransaksiKas $lama = null): mixed
    {
        if ($periksa === self::PERIKSA_TIDAK) {
            return $simpan();
        }

        $kantong = $this->kantong($calon, $periksa);
        // Saat mengubah, tempat lama juga dijaga: memindah infaq yang sudah terpakai bisa membuat tempat lamanya minus.
        if ($lama !== null) {
            $namaBaru = array_column($kantong, 'nama');
            foreach ($this->kantong($lama, $periksa) as $k) {
                if (! in_array($k['nama'], $namaBaru, true)) {
                    $kantong[] = $k + ['lama' => true];
                }
            }
        }
        $tanggal = [\Carbon\Carbon::parse($calon->tanggal), now()];

        $sebelum = [];
        foreach ($kantong as $i => $k) {
            foreach ($tanggal as $j => $t) {
                $sebelum[$i][$j] = ($k['saldo'])($t);
            }
        }

        $hasil = $simpan();

        foreach ($kantong as $i => $k) {
            $terendah = null;
            foreach ($tanggal as $j => $t) {
                $sesudah = ($k['saldo'])($t);
                if ($sesudah < 0 && $sesudah < $sebelum[$i][$j]) {
                    $terendah = $terendah === null ? $sesudah : min($terendah, $sesudah);
                }
            }
            if ($terendah !== null) {
                $pesan = $calon->jenis === 'keluar' && empty($k['lama'])
                    ? $k['nama'].' tidak cukup. Yang tersedia: '.Rupiah::format(max(0, (int) $calon->jumlah + $terendah)).'.'
                        .(str_starts_with($k['nama'], 'Dana proyek ') ? ' Dana bebas yang akan dipakai proyek harus dipindahkan dulu lewat Pindah dana (khusus ketua).' : '')
                    : $k['nama'].' akan menjadi minus karena uangnya sudah terpakai.';

                throw ValidationException::withMessages(['jumlah' => $pesan]);
            }
        }

        return $hasil;
    }

    /**
     * Saldo yang dijaga untuk satu transaksi: akunnya, lalu dana proyeknya atau dana bebas di posnya.
     *
     * @return list<array{nama: string, saldo: callable(CarbonInterface): int}>
     */
    private function kantong(TransaksiKas $t, string $periksa): array
    {
        $akun = AkunKas::query()->findOrFail($t->akun_id);
        $kantong = [['nama' => 'Saldo akun '.$akun->nama, 'saldo' => fn (CarbonInterface $d) => $this->saldoAkun($akun, $d)]];

        if ($periksa !== self::PERIKSA_SEMUA) {
            return $kantong;
        }

        if ($t->proyek_id !== null) {
            $proyekId = (int) $t->proyek_id;
            $nama = (string) \App\Models\Proyek::query()->whereKey($proyekId)->value('nama');
            $kantong[] = ['nama' => 'Dana proyek '.$nama, 'saldo' => fn (CarbonInterface $d) => \App\Support\DanaKas::proyek($proyekId, $d)];
        } else {
            $unitId = $t->unit_id === null ? null : (int) $t->unit_id;
            $namaPos = $unitId === null ? 'kas umum' : 'pos '.\App\Models\Unit::query()->whereKey($unitId)->value('nama');
            $kantong[] = [
                'nama' => 'Dana bebas di '.$namaPos.' (di luar dana proyek)',
                'saldo' => fn (CarbonInterface $d) => \App\Support\DanaKas::bebas($unitId, $d),
            ];
        }

        return $kantong;
    }

    /** @param  array<string, mixed>  $data */
    public function ubah(TransaksiKas $transaksi, array $data, ?int $oleh): void
    {
        if (($alasan = $transaksi->alasanTerkunci()) !== null) {
            throw ValidationException::withMessages(['jumlah' => $alasan]);
        }

        $this->pastikanBulanTerbuka($transaksi->tanggal);
        $this->pastikanBulanTerbuka($data['tanggal']);

        // Memindahkan transaksi ke proyek lain: proyek tujuan tidak boleh sudah ditutup.
        $proyekBaru = $this->idOpsional($data['proyek_id'] ?? null);
        if ($proyekBaru !== null && $proyekBaru !== (int) $transaksi->proyek_id) {
            $this->pastikanProyekAktif($proyekBaru);
        }

        $this->pastikanPos($this->idOpsional($data['pos_id'] ?? null), $this->idOpsional($data['proyek_id'] ?? $transaksi->proyek_id));
        $data = $this->ikutUnitProyek($data);

        DB::transaction(function () use ($transaksi, $data, $oleh) {
            $calon = new TransaksiKas(array_merge($transaksi->only(['tanggal', 'akun_id', 'jenis', 'proyek_id', 'unit_id', 'jumlah']), $data));
            $lama = new TransaksiKas($transaksi->only(['tanggal', 'akun_id', 'jenis', 'proyek_id', 'unit_id', 'jumlah']));

            $this->jagaSaldo($calon, self::PERIKSA_SEMUA, function () use ($transaksi, $data, $oleh) {
                $sebelum = $this->ringkas($transaksi);
                $transaksi->update($data);

                AuditLog::catat($oleh, 'ubah', 'transaksi_kas', $transaksi->id, [
                    'sebelum' => $sebelum,
                    'sesudah' => $this->ringkas($transaksi->fresh()),
                ]);
            }, $lama);
        });
    }

    /**
     * Membatalkan transaksi yang salah catat: keluar dari buku kas, jejaknya disimpan di transaksi_batal.
     * Hanya untuk transaksi yang boleh diubah dan di bulan yang belum ditutup.
     */
    public function batalkan(TransaksiKas $transaksi, string $alasan, ?int $oleh, ?string $namaOleh): void
    {
        if (($terkunci = $transaksi->alasanTerkunci()) !== null) {
            throw ValidationException::withMessages(['alasan' => $terkunci]);
        }
        if ($transaksi->koreksiKuitansi()) {
            throw ValidationException::withMessages(['alasan' => 'Ini koreksi otomatis dari kuitansi yang dibatalkan, jadi tidak bisa dibatalkan.']);
        }
        $this->pastikanBulanTerbuka($transaksi->tanggal);
        if ($transaksi->proyek_id !== null && \App\Models\Proyek::query()->whereKey($transaksi->proyek_id)->where('status', 'ditutup')->exists()) {
            throw ValidationException::withMessages(['alasan' => 'Proyek transaksi ini sudah ditutup.']);
        }

        DB::transaction(function () use ($transaksi, $alasan, $oleh, $namaOleh) {
            TransaksiBatal::create([
                'transaksi_id' => $transaksi->id,
                'tanggal' => $transaksi->tanggal->toDateString(),
                'jenis' => $transaksi->jenis,
                'jumlah' => $transaksi->jumlah,
                'uraian' => $transaksi->uraian,
                'data' => $transaksi->getAttributes(),
                'alasan' => $alasan,
                'dibatalkan_oleh' => $oleh,
                'dibatalkan_nama' => $namaOleh,
            ]);
            AuditLog::catat($oleh, 'batalkan', 'transaksi_kas', $transaksi->id, $this->ringkas($transaksi) + ['alasan' => $alasan]);
            $transaksi->delete();
        });
    }

    /** Saldo satu pos sampai tanggal tertentu; $unitId null berarti pos umum. */
    public function saldoPos(?int $unitId, CarbonInterface $sampai): int
    {
        $mutasi = SubLembaga::mutasi($sampai);

        return $unitId === null ? $this->saldoKasUmum($sampai) - array_sum($mutasi) : ($mutasi[$unitId] ?? 0);
    }

    /**
     * Pindah dana antar pos. Saldo pos asal harus cukup pada tanggal pemindahan dan juga saat ini,
     * supaya pencatatan bertanggal mundur tidak membuat pos menjadi minus.
     *
     * Asal dan tujuan bisa pos (umum atau unit) atau dana proyek; dari pos yang dipakai hanya dana bebasnya.
     *
     * @param  array{tanggal: string, dari_unit_id: ?int, ke_unit_id: ?int, dari_proyek_id?: ?int, ke_proyek_id?: ?int, pinjaman_id?: ?int, jumlah: int, alasan: string}  $data
     */
    public function pindahPos(array $data, ?int $oleh): PindahPos
    {
        $this->pastikanBulanTerbuka($data['tanggal']);
        $data += ['dari_proyek_id' => null, 'ke_proyek_id' => null];

        if ($data['dari_unit_id'] === $data['ke_unit_id'] && $data['dari_proyek_id'] === $data['ke_proyek_id']) {
            throw ValidationException::withMessages(['ke' => 'Tujuan harus berbeda dari asal.']);
        }
        $this->pastikanProyekAktif($data['ke_proyek_id']);

        return DB::transaction(function () use ($data, $oleh) {
            $tersedia = min(
                $this->danaAsal($data['dari_unit_id'], $data['dari_proyek_id'], \Carbon\Carbon::parse($data['tanggal'])),
                $this->danaAsal($data['dari_unit_id'], $data['dari_proyek_id'], now()),
            );
            if ($data['jumlah'] > $tersedia) {
                throw ValidationException::withMessages(['jumlah' => 'Dana asal tidak cukup. Yang bisa dipindahkan: '.Rupiah::format(max(0, $tersedia)).'.']);
            }

            $pindah = PindahPos::create($data + ['dibuat_oleh' => $oleh]);
            AuditLog::catat($oleh, 'pindah_pos', 'pindah_pos', $pindah->id, $data);

            return $pindah;
        });
    }

    /** Membatalkan pemindahan: hanya di bulan yang belum ditutup dan selama pos tujuan masih punya dananya. */
    public function batalPindah(PindahPos $pindah, ?int $oleh): void
    {
        $this->pastikanBulanTerbuka($pindah->tanggal);

        if ($this->danaAsal($pindah->ke_unit_id, $pindah->ke_proyek_id, now()) < $pindah->jumlah) {
            throw ValidationException::withMessages(['pindah' => 'Dana di '.$pindah->namaKe().' sudah terpakai. Pindahkan balik sebagian lewat formulir.']);
        }

        DB::transaction(function () use ($pindah, $oleh) {
            AuditLog::catat($oleh, 'batal_pindah_pos', 'pindah_pos', $pindah->id, [
                'tanggal' => $pindah->tanggal->toDateString(), 'dari_unit_id' => $pindah->dari_unit_id,
                'ke_unit_id' => $pindah->ke_unit_id, 'dari_proyek_id' => $pindah->dari_proyek_id,
                'ke_proyek_id' => $pindah->ke_proyek_id, 'jumlah' => $pindah->jumlah, 'alasan' => $pindah->alasan,
            ]);
            $pindah->delete();
        });
    }

    /** Dana yang boleh dipindahkan dari satu tempat: dana proyek, atau dana bebas di pos (umum atau unit). */
    private function danaAsal(?int $unitId, ?int $proyekId, CarbonInterface $sampai): int
    {
        return $proyekId !== null
            ? \App\Support\DanaKas::proyek($proyekId, $sampai)
            : \App\Support\DanaKas::bebas($unitId, $sampai);
    }

    /**
     * Pindah uang antar akun (mis. setor kas tunai ke bank) dalam satu langkah, supaya tidak ada sisi yang
     * lupa dicatat. Tidak dihitung sebagai penerimaan atau penggunaan.
     *
     * @param  array{tanggal: string, dari_akun_id: int, ke_akun_id: int, jumlah: int, catatan: ?string}  $data
     */
    public function mutasiAkun(array $data, ?int $oleh): \App\Models\MutasiAkun
    {
        $this->pastikanBulanTerbuka($data['tanggal']);

        if ($data['dari_akun_id'] === $data['ke_akun_id']) {
            throw ValidationException::withMessages(['ke_akun_id' => 'Akun tujuan harus berbeda dari akun asal.']);
        }

        return DB::transaction(function () use ($data, $oleh) {
            $dari = AkunKas::query()->lockForUpdate()->findOrFail($data['dari_akun_id']);
            $tersedia = min($this->saldoAkun($dari, \Carbon\Carbon::parse($data['tanggal'])), $this->saldoAkun($dari, now()));
            if ($data['jumlah'] > $tersedia) {
                throw ValidationException::withMessages(['jumlah' => 'Saldo akun '.$dari->nama.' tidak cukup. Yang tersedia: '.Rupiah::format(max(0, $tersedia)).'.']);
            }

            $mutasi = \App\Models\MutasiAkun::create($data + ['dibuat_oleh' => $oleh]);
            AuditLog::catat($oleh, 'mutasi_akun', 'mutasi_akun', $mutasi->id, $data);

            return $mutasi;
        });
    }

    /** Membatalkan mutasi: hanya di bulan yang belum ditutup dan selama akun tujuan masih memegang uangnya. */
    public function batalMutasi(\App\Models\MutasiAkun $mutasi, ?int $oleh): void
    {
        $this->pastikanBulanTerbuka($mutasi->tanggal);

        $ke = AkunKas::query()->findOrFail($mutasi->ke_akun_id);
        if ($this->saldoAkun($ke, now()) < $mutasi->jumlah) {
            throw ValidationException::withMessages(['mutasi' => 'Uang di akun '.$ke->nama.' sudah terpakai, jadi mutasi ini tidak bisa dibatalkan.']);
        }

        DB::transaction(function () use ($mutasi, $oleh) {
            AuditLog::catat($oleh, 'batal_mutasi_akun', 'mutasi_akun', $mutasi->id, $mutasi->only(['dari_akun_id', 'ke_akun_id', 'jumlah', 'catatan']) + ['tanggal' => $mutasi->tanggal->toDateString()]);
            $mutasi->delete();
        });
    }

    public function tutupBuku(string $bulan, ?int $oleh): void
    {
        if ($bulan >= now()->format('Y-m')) {
            throw ValidationException::withMessages(['bulan' => 'Hanya bulan yang sudah lewat yang bisa ditutup.']);
        }

        if ($this->sudahDitutup($bulan)) {
            throw ValidationException::withMessages(['bulan' => 'Bulan ini sudah ditutup.']);
        }

        $tutup = TutupBuku::create(['bulan' => $bulan, 'ditutup_oleh' => $oleh]);

        AuditLog::catat($oleh, 'tutup_buku', 'tutup_buku', $tutup->id, ['bulan' => $bulan]);
    }

    /** Saldo kas umum: saldo semua akun dikurangi titipan qurban yang belum dikembalikan atau dipakai. */
    public function saldoKasUmum(CarbonInterface $sampai): int
    {
        $total = 0;
        foreach (AkunKas::query()->get() as $akun) {
            $total += $this->saldoAkun($akun, $sampai);
        }

        $titipan = (int) TitipanQurban::query()->where('jenis', 'setor')->sum('nilai')
            - (int) TitipanQurban::query()->where('jenis', 'kembali')->sum('nilai')
            - (int) TitipanQurban::query()->where('jenis', 'pakai')->sum('nilai');

        return $total - $titipan;
    }

    public function sudahDitutup(string $bulan): bool
    {
        return TutupBuku::query()->where('bulan', $bulan)->exists();
    }

    /** Saldo akun sampai dan termasuk tanggal tertentu. */
    public function saldoAkun(AkunKas $akun, CarbonInterface $sampai): int
    {
        $masuk = (int) TransaksiKas::query()
            ->where('akun_id', $akun->id)->where('jenis', 'masuk')
            ->where('tanggal', '<=', $sampai->toDateString())
            ->sum('jumlah');

        $keluar = (int) TransaksiKas::query()
            ->where('akun_id', $akun->id)->where('jenis', 'keluar')
            ->where('tanggal', '<=', $sampai->toDateString())
            ->sum('jumlah');

        // Mutasi antar akun memindahkan uang di antara akun; total semua akun tidak berubah.
        $mutasiMasuk = (int) \App\Models\MutasiAkun::query()->where('ke_akun_id', $akun->id)->where('tanggal', '<=', $sampai->toDateString())->sum('jumlah');
        $mutasiKeluar = (int) \App\Models\MutasiAkun::query()->where('dari_akun_id', $akun->id)->where('tanggal', '<=', $sampai->toDateString())->sum('jumlah');

        // Pinjaman dan talangan memindahkan uang kas tanpa dihitung sebagai penerimaan atau penggunaan.
        return $akun->saldo_awal + $masuk - $keluar + $mutasiMasuk - $mutasiKeluar + ArusPinjaman::akun((int) $akun->id, $sampai);
    }

    /**
     * Rekap satu bulan: total masuk dan keluar, rincian per kategori, dan saldo awal serta akhir.
     *
     * @return array<string, mixed>
     */
    public function rekap(CarbonInterface $bulan): array
    {
        return $this->rekapRentang($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());
    }

    /** Rekap untuk rentang tanggal bebas (mis. satu minggu). Batas awal dan akhir ikut dihitung. */
    public function rekapRentang(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $awal = $awal->copy()->startOfDay();
        $akhir = $akhir->copy()->startOfDay();

        $perKategori = DB::table('transaksi_kas')
            ->leftJoin('kategori_kas', 'kategori_kas.id', '=', 'transaksi_kas.kategori_id')
            ->whereBetween('transaksi_kas.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->groupBy('transaksi_kas.jenis', 'kategori_kas.id', 'kategori_kas.nama', 'kategori_kas.kelompok')
            ->selectRaw('transaksi_kas.jenis, kategori_kas.nama as kategori, kategori_kas.kelompok, SUM(transaksi_kas.jumlah) as total')
            ->get();

        $masuk = (int) $perKategori->where('jenis', 'masuk')->sum('total');
        $keluar = (int) $perKategori->where('jenis', 'keluar')->sum('total');

        $saldoAwal = 0;
        $saldoAkhir = 0;
        foreach (AkunKas::query()->get() as $akun) {
            $saldoAwal += $this->saldoAkun($akun, $awal->copy()->subDay());
            $saldoAkhir += $this->saldoAkun($akun, $akhir);
        }

        return [
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo_awal' => $saldoAwal,
            'saldo_akhir' => $saldoAkhir,
            // Bagian saldo yang bukan penerimaan atau penggunaan: awal + masuk - keluar + pinjaman = akhir.
            'pinjaman' => (int) ArusPinjaman::daftar($awal, $akhir)->sum('nilai'),
            'per_kategori' => $perKategori
                ->sortByDesc('total')
                ->values()
                ->map(fn ($r) => [
                    'jenis' => $r->jenis,
                    'kategori' => $r->kategori ?? 'Tanpa kategori',
                    'kelompok' => $r->kelompok,
                    'total' => (int) $r->total,
                ])
                ->all(),
        ];
    }

    /** Pos anggaran harus milik proyek yang dipilih. */
    private function pastikanPos(?int $posId, ?int $proyekId): void
    {
        if ($posId === null) {
            return;
        }

        $posProyek = \App\Models\PosAnggaran::query()->whereKey($posId)->value('proyek_id');
        if ($proyekId === null || (int) $posProyek !== $proyekId) {
            throw ValidationException::withMessages(['pos_id' => 'Pos anggaran harus termasuk proyek yang dipilih.']);
        }
    }

    /** Input form selalu berupa string (mis. "3"); ubah ke int agar cocok dengan tipe parameter. */
    private function idOpsional(mixed $nilai): ?int
    {
        return $nilai === null || $nilai === '' ? null : (int) $nilai;
    }

    /** Proyek yang sudah ditutup tidak menerima transaksi baru. */
    private function pastikanProyekAktif(?int $proyekId): void
    {
        if ($proyekId === null) {
            return;
        }

        if (\App\Models\Proyek::query()->whereKey($proyekId)->where('status', 'ditutup')->exists()) {
            throw ValidationException::withMessages(['proyek_id' => 'Proyek ini sudah ditutup. Pilih proyek lain atau kas umum.']);
        }
    }

    private function pastikanBulanTerbuka(CarbonInterface|string $tanggal): void
    {
        $bulan = ($tanggal instanceof CarbonInterface ? $tanggal : \Carbon\Carbon::parse($tanggal))->format('Y-m');

        if ($this->sudahDitutup($bulan)) {
            throw ValidationException::withMessages([
                'tanggal' => 'Bulan '.$bulan.' sudah ditutup. Transaksi di bulan ini tidak bisa diubah.',
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function ringkas(TransaksiKas $t): array
    {
        return [
            'tanggal' => $t->tanggal->toDateString(),
            'akun_id' => $t->akun_id,
            'jenis' => $t->jenis,
            'kategori_id' => $t->kategori_id,
            'unit_id' => $t->unit_id,
            'jumlah' => $t->jumlah,
            'uraian' => $t->uraian,
        ];
    }
}
