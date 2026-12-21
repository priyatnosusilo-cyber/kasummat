<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\KategoriKas;
use App\Models\MutasiAkun;
use App\Models\PindahPos;
use App\Models\Pinjaman;
use App\Models\PinjamanBayar;
use App\Models\TitipanQurban;
use App\Models\TransaksiKas;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jurnal berpasangan (debit dan kredit) yang disusun otomatis dari catatan buku kas, tanpa tabel baru.
 * Satu catatan di buku kas menghasilkan satu jurnal yang seimbang, jadi buku besar, neraca saldo,
 * laporan posisi keuangan, dan laporan penghasilan komprehensif selalu cocok dengan buku kas.
 *
 * Kerangka laporan mengikuti ISAK 35 (entitas berorientasi nonlaba): aset neto dipisah menjadi
 * "tanpa pembatasan" dan "dengan pembatasan" (dana proyek). Pengeluaran proyek dan dana yang dilepas
 * dari proyek menjadi "aset neto yang berakhir pembatasannya".
 *
 * Tidak dicatat di sini: zakat fitrah (buku amanah tersendiri) dan infaq barang (bukan uang).
 */
final class JurnalService
{
    public const PIUTANG = '1-2000';

    public const UTANG_TALANGAN = '2-1000';

    public const TITIPAN = '2-2000';

    public const NA_TANPA = '3-1000';

    public const NA_DENGAN = '3-2000';

    /** Aset neto berakhir pembatasannya, sisi "tanpa pembatasan" (bertambah saat dana proyek dilepas). */
    public const BEBAS_TANPA = '4-8100';

    /** Aset neto berakhir pembatasannya, sisi "dengan pembatasan" (berkurang saat dana proyek dilepas). */
    public const BEBAS_DENGAN = '4-8200';

    public const IKHLAS = '4-1990';

    /**
     * Semua akun yang dikenal: kas dan bank dari akun kas, penghasilan dan beban dari kategori.
     *
     * @return array<string, array{kode: string, nama: string, golongan: string, normal: string}>
     */
    public function daftarAkun(): array
    {
        $a = [];
        $tambah = function (string $kode, string $nama, string $golongan) use (&$a): void {
            $a[$kode] = [
                'kode' => $kode,
                'nama' => $nama,
                'golongan' => $golongan,
                'normal' => in_array($golongan, ['aset', 'beban'], true) ? 'debit' : 'kredit',
            ];
        };

        foreach (AkunKas::query()->orderBy('id')->get() as $akun) {
            $tambah($this->kodeKas((int) $akun->id), ($akun->jenis === 'bank' ? 'Bank ' : 'Kas ').$akun->nama, 'aset');
        }
        $tambah(self::PIUTANG, 'Piutang pinjaman', 'aset');
        $tambah(self::UTANG_TALANGAN, 'Utang talangan', 'liabilitas');
        $tambah(self::TITIPAN, 'Titipan tabungan qurban', 'liabilitas');
        $tambah(self::NA_TANPA, 'Aset neto tanpa pembatasan', 'aset_neto');
        $tambah(self::NA_DENGAN, 'Aset neto dengan pembatasan (dana proyek)', 'aset_neto');

        foreach (KategoriKas::query()->orderBy('id')->get() as $k) {
            $tambah('4-1'.$this->pad((int) $k->id), 'Penghasilan: '.$k->nama, 'penghasilan');
            $tambah('4-2'.$this->pad((int) $k->id), 'Penghasilan terikat: '.$k->nama, 'penghasilan');
            $tambah('5-1'.$this->pad((int) $k->id), 'Beban: '.$k->nama, 'beban');
        }
        $tambah('4-1999', 'Penghasilan: Tanpa kategori', 'penghasilan');
        $tambah('4-2999', 'Penghasilan terikat: Tanpa kategori', 'penghasilan');
        $tambah('5-1999', 'Beban: Tanpa kategori', 'beban');
        $tambah(self::IKHLAS, 'Penghasilan: Talangan diikhlaskan pemberi', 'penghasilan');
        $tambah(self::BEBAS_TANPA, 'Aset neto berakhir pembatasannya (tanpa pembatasan)', 'penghasilan');
        $tambah(self::BEBAS_DENGAN, 'Aset neto berakhir pembatasannya (dengan pembatasan)', 'penghasilan');

        ksort($a);

        return $a;
    }

    /**
     * Seluruh jurnal sampai tanggal itu, urut tanggal lalu urutan catat, dengan nomor per bulan (JU-202701-001).
     *
     * @return Collection<int, array{nomor: string, tanggal: Carbon, sumber: string, uraian: string, baris: list<array{kode: string, debit: int, kredit: int}>}>
     */
    public function entri(CarbonInterface $sampai): Collection
    {
        $hari = $sampai->toDateString();
        $semua = [];
        $tambah = function (CarbonInterface $tgl, int $urut, int $id, string $sumber, string $uraian, array $baris) use (&$semua): void {
            $semua[] = ['tanggal' => Carbon::parse($tgl->toDateString()), 'urut' => $urut, 'id' => $id, 'sumber' => $sumber, 'uraian' => $uraian, 'baris' => $baris];
        };
        $d = fn (string $kode, int $n): array => ['kode' => $kode, 'debit' => $n, 'kredit' => 0];
        $k = fn (string $kode, int $n): array => ['kode' => $kode, 'debit' => 0, 'kredit' => $n];

        // Saldo awal tiap akun, bertanggal sama dengan catatan paling awal.
        $awal = $this->tanggalPalingAwal();
        foreach (AkunKas::query()->where('saldo_awal', '>', 0)->orderBy('id')->get() as $akun) {
            $tambah($awal, 0, (int) $akun->id, 'Saldo awal', 'Saldo awal '.$akun->nama, [
                $d($this->kodeKas((int) $akun->id), (int) $akun->saldo_awal),
                $k(self::NA_TANPA, (int) $akun->saldo_awal),
            ]);
        }

        // Transaksi yang dibuat dari Tabungan qurban adalah titipan, bukan penghasilan atau beban.
        $titipan = TitipanQurban::query()->whereNotNull('transaksi_id')->pluck('jenis', 'transaksi_id')->all();

        foreach (TransaksiKas::query()->where('tanggal', '<=', $hari)->get() as $t) {
            $kas = $this->kodeKas((int) $t->akun_id);
            $j = (int) $t->jumlah;
            $kat = $t->kategori_id === null ? '999' : $this->pad((int) $t->kategori_id);

            if (isset($titipan[$t->id])) {
                $baris = $t->jenis === 'masuk' ? [$d($kas, $j), $k(self::TITIPAN, $j)] : [$d(self::TITIPAN, $j), $k($kas, $j)];
                $tambah($t->tanggal, 1, (int) $t->id, 'Titipan qurban', $t->uraian, $baris);
            } elseif ($t->jenis === 'masuk') {
                $tambah($t->tanggal, 1, (int) $t->id, 'Kas masuk', $t->uraian, [$d($kas, $j), $k(($t->proyek_id !== null ? '4-2' : '4-1').$kat, $j)]);
            } else {
                $baris = [$d('5-1'.$kat, $j), $k($kas, $j)];
                if ($t->proyek_id !== null) {
                    // Pengeluaran dari dana proyek: pembatasan atas dana sebesar itu berakhir.
                    $baris[] = $d(self::BEBAS_DENGAN, $j);
                    $baris[] = $k(self::BEBAS_TANPA, $j);
                }
                $tambah($t->tanggal, 1, (int) $t->id, 'Kas keluar', $t->uraian, $baris);
            }
        }

        foreach (MutasiAkun::query()->with(['dari', 'ke'])->where('tanggal', '<=', $hari)->get() as $m) {
            $tambah($m->tanggal, 2, (int) $m->id, 'Mutasi antar akun', 'Pindah dari '.$m->dari?->nama.' ke '.$m->ke?->nama.($m->catatan ? ' — '.$m->catatan : ''), [
                $d($this->kodeKas((int) $m->ke_akun_id), (int) $m->jumlah),
                $k($this->kodeKas((int) $m->dari_akun_id), (int) $m->jumlah),
            ]);
        }

        foreach (Pinjaman::query()->where('tanggal', '<=', $hari)->get() as $p) {
            $kas = $this->kodeKas((int) $p->akun_id);
            if ($p->jenis === 'talangan') {
                $tambah($p->tanggal, 3, (int) $p->id, 'Talangan', 'Talangan diterima dari '.$p->nama, [$d($kas, (int) $p->jumlah), $k(self::UTANG_TALANGAN, (int) $p->jumlah)]);
            } else {
                $tambah($p->tanggal, 3, (int) $p->id, 'Pinjaman', 'Dipinjamkan kepada '.$p->nama, [$d(self::PIUTANG, (int) $p->jumlah), $k($kas, (int) $p->jumlah)]);
            }
        }

        foreach (PinjamanBayar::query()->with('pinjaman')->where('tanggal', '<=', $hari)->get() as $b) {
            $j = (int) $b->jumlah;
            if ($b->jenis === 'ikhlas') {
                $tambah($b->tanggal, 4, (int) $b->id, 'Talangan diikhlaskan', 'Talangan dari '.$b->pinjaman->nama.' diikhlaskan', [$d(self::UTANG_TALANGAN, $j), $k(self::IKHLAS, $j)]);

                continue;
            }
            $kas = $this->kodeKas((int) $b->akun_id);
            if ($b->pinjaman->jenis === 'talangan') {
                $tambah($b->tanggal, 4, (int) $b->id, 'Pengembalian talangan', 'Talangan dikembalikan kepada '.$b->pinjaman->nama, [$d(self::UTANG_TALANGAN, $j), $k($kas, $j)]);
            } else {
                $tambah($b->tanggal, 4, (int) $b->id, 'Pinjaman dikembalikan', 'Pinjaman dikembalikan oleh '.$b->pinjaman->nama, [$d($kas, $j), $k(self::PIUTANG, $j)]);
            }
        }

        // Pindah dana hanya mengubah jenis aset neto bila salah satu sisinya dana proyek.
        foreach (PindahPos::query()->where('tanggal', '<=', $hari)->get() as $p) {
            $dari = $p->dari_proyek_id !== null;
            $ke = $p->ke_proyek_id !== null;
            if ($dari === $ke) {
                continue;
            }
            $j = (int) $p->jumlah;
            $tambah($p->tanggal, 5, (int) $p->id, 'Pindah dana', $p->alasan, $dari
                ? [$d(self::BEBAS_DENGAN, $j), $k(self::BEBAS_TANPA, $j)]
                : [$d(self::BEBAS_TANPA, $j), $k(self::BEBAS_DENGAN, $j)]);
        }

        usort($semua, fn (array $a, array $b) => [$a['tanggal']->toDateString(), $a['urut'], $a['id']] <=> [$b['tanggal']->toDateString(), $b['urut'], $b['id']]);

        $urutBulan = [];
        $hasil = [];
        foreach ($semua as $e) {
            $bulan = $e['tanggal']->format('Ym');
            $urutBulan[$bulan] = ($urutBulan[$bulan] ?? 0) + 1;
            $hasil[] = [
                'nomor' => 'JU-'.$bulan.'-'.str_pad((string) $urutBulan[$bulan], 3, '0', STR_PAD_LEFT),
                'tanggal' => $e['tanggal'],
                'sumber' => $e['sumber'],
                'uraian' => $e['uraian'],
                'baris' => $e['baris'],
            ];
        }

        return collect($hasil);
    }

    /** Jurnal dalam rentang tanggal (batas ikut dihitung). */
    public function jurnal(CarbonInterface $awal, CarbonInterface $akhir): Collection
    {
        $dari = $awal->toDateString();

        return $this->entri($akhir)->filter(fn (array $e) => $e['tanggal']->toDateString() >= $dari)->values();
    }

    /**
     * Neraca saldo untuk satu periode. Saldo awal akun nominal (penghasilan dan beban) dipindahkan ke aset neto,
     * seperti penutupan buku akhir tahun, jadi tiap periode mulai dari nol untuk akun nominal.
     *
     * @return array{baris: list<array<string, mixed>>, total: array<string, int>, seimbang: bool}
     */
    public function neracaSaldo(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $akun = $this->daftarAkun();
        $entri = $this->entri($akhir);
        $saldoAwal = $this->saldoAwal($entri, $awal);
        $mutD = [];
        $mutK = [];
        $dari = $awal->toDateString();
        foreach ($entri as $e) {
            if ($e['tanggal']->toDateString() < $dari) {
                continue;
            }
            foreach ($e['baris'] as $b) {
                $mutD[$b['kode']] = ($mutD[$b['kode']] ?? 0) + $b['debit'];
                $mutK[$b['kode']] = ($mutK[$b['kode']] ?? 0) + $b['kredit'];
            }
        }

        $baris = [];
        $total = ['awal_debit' => 0, 'awal_kredit' => 0, 'mutasi_debit' => 0, 'mutasi_kredit' => 0, 'akhir_debit' => 0, 'akhir_kredit' => 0];
        foreach ($akun as $kode => $a) {
            $sa = $saldoAwal[$kode] ?? 0;
            $md = $mutD[$kode] ?? 0;
            $mk = $mutK[$kode] ?? 0;
            $akhirSaldo = $sa + $md - $mk;
            if ($sa === 0 && $md === 0 && $mk === 0 && ! str_starts_with($kode, '1-1')) {
                continue;
            }
            $r = $a + [
                'awal_debit' => max(0, $sa), 'awal_kredit' => max(0, -$sa),
                'mutasi_debit' => $md, 'mutasi_kredit' => $mk,
                'akhir_debit' => max(0, $akhirSaldo), 'akhir_kredit' => max(0, -$akhirSaldo),
            ];
            $baris[] = $r;
            foreach (array_keys($total) as $kunci) {
                $total[$kunci] += $r[$kunci];
            }
        }

        return [
            'baris' => $baris,
            'total' => $total,
            'seimbang' => $total['awal_debit'] === $total['awal_kredit']
                && $total['mutasi_debit'] === $total['mutasi_kredit']
                && $total['akhir_debit'] === $total['akhir_kredit'],
        ];
    }

    /**
     * Buku besar satu akun: saldo awal, tiap gerak dengan saldo berjalan, dan saldo akhir.
     * Saldo ditampilkan menurut sisi normal akun (aset dan beban di debit, lainnya di kredit).
     *
     * @return array{akun: array<string, string>, saldo_awal: int, baris: list<array<string, mixed>>, total_debit: int, total_kredit: int, saldo_akhir: int}|null
     */
    public function bukuBesar(string $kode, CarbonInterface $awal, CarbonInterface $akhir): ?array
    {
        $akun = $this->daftarAkun()[$kode] ?? null;
        if ($akun === null) {
            return null;
        }

        $entri = $this->entri($akhir);
        $arah = $akun['normal'] === 'debit' ? 1 : -1;
        $saldo = ($this->saldoAwal($entri, $awal)[$kode] ?? 0) * $arah;
        $hasil = ['akun' => $akun, 'saldo_awal' => $saldo, 'baris' => [], 'total_debit' => 0, 'total_kredit' => 0];

        $dari = $awal->toDateString();
        foreach ($entri as $e) {
            if ($e['tanggal']->toDateString() < $dari) {
                continue;
            }
            foreach ($e['baris'] as $b) {
                if ($b['kode'] !== $kode) {
                    continue;
                }
                $saldo += ($b['debit'] - $b['kredit']) * $arah;
                $hasil['total_debit'] += $b['debit'];
                $hasil['total_kredit'] += $b['kredit'];
                $hasil['baris'][] = ['tanggal' => $e['tanggal'], 'nomor' => $e['nomor'], 'uraian' => $e['uraian'], 'debit' => $b['debit'], 'kredit' => $b['kredit'], 'saldo' => $saldo];
            }
        }
        $hasil['saldo_akhir'] = $saldo;

        return $hasil;
    }

    /** Buku besar semua akun yang punya saldo atau gerak pada periode itu. @return list<array<string, mixed>> */
    public function bukuBesarSemua(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $hasil = [];
        foreach (array_keys($this->daftarAkun()) as $kode) {
            $bb = $this->bukuBesar($kode, $awal, $akhir);
            if ($bb !== null && ($bb['baris'] !== [] || $bb['saldo_awal'] !== 0)) {
                $hasil[] = $bb;
            }
        }

        return $hasil;
    }

    /**
     * Laporan posisi keuangan (neraca) pada satu tanggal.
     *
     * @return array{tanggal: CarbonInterface, aset: list<array{nama: string, nilai: int}>, total_aset: int, liabilitas: list<array{nama: string, nilai: int}>, total_liabilitas: int, tanpa: int, dengan: int, total_aset_neto: int, total_liabilitas_aset_neto: int, seimbang: bool}
     */
    public function posisiKeuangan(CarbonInterface $akhir): array
    {
        $akun = $this->daftarAkun();
        $saldo = [];
        foreach ($this->entri($akhir) as $e) {
            foreach ($e['baris'] as $b) {
                $saldo[$b['kode']] = ($saldo[$b['kode']] ?? 0) + $b['debit'] - $b['kredit'];
            }
        }

        $aset = [];
        $liabilitas = [];
        foreach ($akun as $kode => $a) {
            $n = $saldo[$kode] ?? 0;
            if ($a['golongan'] === 'aset' && ($n !== 0 || str_starts_with($kode, '1-1'))) {
                $aset[] = ['nama' => $a['nama'], 'nilai' => $n, 'kas' => str_starts_with($kode, '1-1')];
            }
            if ($a['golongan'] === 'liabilitas' && $n !== 0) {
                $liabilitas[] = ['nama' => $a['nama'], 'nilai' => -$n];
            }
        }

        [$tanpa, $dengan] = $this->asetNetoDari($saldo);
        $totalAset = array_sum(array_column($aset, 'nilai'));
        $totalLiabilitas = array_sum(array_column($liabilitas, 'nilai'));

        return [
            'tanggal' => $akhir,
            'aset' => $aset,
            'total_aset' => $totalAset,
            'liabilitas' => $liabilitas,
            'total_liabilitas' => $totalLiabilitas,
            'tanpa' => $tanpa,
            'dengan' => $dengan,
            'total_aset_neto' => $tanpa + $dengan,
            'total_liabilitas_aset_neto' => $totalLiabilitas + $tanpa + $dengan,
            'seimbang' => $totalAset === $totalLiabilitas + $tanpa + $dengan,
        ];
    }

    /**
     * Laporan penghasilan komprehensif dan perubahan aset neto (ISAK 35), dua kolom: tanpa dan dengan pembatasan.
     *
     * @return array<string, mixed>
     */
    public function perubahanAsetNeto(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $akun = $this->daftarAkun();
        $entri = $this->entri($akhir);
        [$awalTanpa, $awalDengan] = $this->asetNetoDari($this->saldoAwal($entri, $awal));

        $bersih = []; // kode => debit - kredit selama periode
        $dari = $awal->toDateString();
        foreach ($entri as $e) {
            if ($e['tanggal']->toDateString() < $dari) {
                continue;
            }
            foreach ($e['baris'] as $b) {
                $bersih[$b['kode']] = ($bersih[$b['kode']] ?? 0) + $b['debit'] - $b['kredit'];
            }
        }
        $kredit = fn (string $kode): int => -($bersih[$kode] ?? 0);

        $penghasilan = [];
        $beban = [];
        foreach ($akun as $kode => $a) {
            if (str_starts_with($kode, '4-1') && $kode !== self::BEBAS_TANPA && $kredit($kode) !== 0) {
                $nama = preg_replace('/^Penghasilan: /', '', $a['nama']);
                $penghasilan[$nama]['tanpa'] = ($penghasilan[$nama]['tanpa'] ?? 0) + $kredit($kode);
            }
            if (str_starts_with($kode, '4-2') && $kode !== self::BEBAS_DENGAN && $kredit($kode) !== 0) {
                $nama = preg_replace('/^Penghasilan terikat: /', '', $a['nama']);
                $penghasilan[$nama]['dengan'] = ($penghasilan[$nama]['dengan'] ?? 0) + $kredit($kode);
            }
            if (str_starts_with($kode, '5-') && ($bersih[$kode] ?? 0) !== 0) {
                $beban[preg_replace('/^Beban: /', '', $a['nama'])] = $bersih[$kode];
            }
        }

        $barisPenghasilan = [];
        foreach ($penghasilan as $nama => $n) {
            $barisPenghasilan[] = ['nama' => $nama, 'tanpa' => $n['tanpa'] ?? 0, 'dengan' => $n['dengan'] ?? 0];
        }
        $barisBeban = [];
        foreach ($beban as $nama => $n) {
            $barisBeban[] = ['nama' => $nama, 'tanpa' => $n, 'dengan' => 0];
        }

        $bebasTanpa = $kredit(self::BEBAS_TANPA);
        $bebasDengan = $kredit(self::BEBAS_DENGAN);

        // Saldo awal pembukuan yang bertanggal di dalam periode dihitung sebagai aset neto awal.
        $awalTanpa += $kredit(self::NA_TANPA);
        $awalDengan += $kredit(self::NA_DENGAN);

        $sum = fn (array $baris, string $kolom): int => (int) array_sum(array_column($baris, $kolom));
        $totalPenghasilanTanpa = $sum($barisPenghasilan, 'tanpa') + $bebasTanpa;
        $totalPenghasilanDengan = $sum($barisPenghasilan, 'dengan') + $bebasDengan;
        $totalBeban = $sum($barisBeban, 'tanpa');

        $surplusTanpa = $totalPenghasilanTanpa - $totalBeban;
        $surplusDengan = $totalPenghasilanDengan;

        return [
            'awal' => $awal,
            'akhir' => $akhir,
            'penghasilan' => $barisPenghasilan,
            'pembebasan' => ['tanpa' => $bebasTanpa, 'dengan' => $bebasDengan],
            'total_penghasilan' => ['tanpa' => $totalPenghasilanTanpa, 'dengan' => $totalPenghasilanDengan, 'total' => $totalPenghasilanTanpa + $totalPenghasilanDengan],
            'beban' => $barisBeban,
            'total_beban' => $totalBeban,
            'surplus' => ['tanpa' => $surplusTanpa, 'dengan' => $surplusDengan, 'total' => $surplusTanpa + $surplusDengan],
            'aset_neto_awal' => ['tanpa' => $awalTanpa, 'dengan' => $awalDengan, 'total' => $awalTanpa + $awalDengan],
            'aset_neto_akhir' => [
                'tanpa' => $awalTanpa + $surplusTanpa,
                'dengan' => $awalDengan + $surplusDengan,
                'total' => $awalTanpa + $awalDengan + $surplusTanpa + $surplusDengan,
            ],
        ];
    }

    /**
     * Saldo (debit dikurangi kredit) tiap akun sebelum tanggal awal. Akun nominal dipindahkan ke aset neto
     * menurut sisinya: tanpa pembatasan ke 3-1000, dengan pembatasan ke 3-2000.
     *
     * @param  Collection<int, array<string, mixed>>  $entri
     * @return array<string, int>
     */
    private function saldoAwal(Collection $entri, CarbonInterface $awal): array
    {
        $dari = $awal->toDateString();
        $saldo = [];
        foreach ($entri as $e) {
            if ($e['tanggal']->toDateString() >= $dari) {
                continue;
            }
            foreach ($e['baris'] as $b) {
                $saldo[$b['kode']] = ($saldo[$b['kode']] ?? 0) + $b['debit'] - $b['kredit'];
            }
        }

        foreach ($saldo as $kode => $n) {
            if ($this->nominal($kode)) {
                $tujuan = $this->terikat($kode) ? self::NA_DENGAN : self::NA_TANPA;
                $saldo[$tujuan] = ($saldo[$tujuan] ?? 0) + $n;
                $saldo[$kode] = 0;
            }
        }

        return $saldo;
    }

    /**
     * Aset neto (tanpa, dengan pembatasan) dari saldo bertanda: akun aset neto ditambah akun nominal yang belum ditutup.
     *
     * @param  array<string, int>  $saldo
     * @return array{0: int, 1: int}
     */
    private function asetNetoDari(array $saldo): array
    {
        $tanpa = -($saldo[self::NA_TANPA] ?? 0);
        $dengan = -($saldo[self::NA_DENGAN] ?? 0);
        foreach ($saldo as $kode => $n) {
            if ($this->nominal($kode)) {
                if ($this->terikat($kode)) {
                    $dengan -= $n;
                } else {
                    $tanpa -= $n;
                }
            }
        }

        return [$tanpa, $dengan];
    }

    private function nominal(string $kode): bool
    {
        return str_starts_with($kode, '4-') || str_starts_with($kode, '5-');
    }

    private function terikat(string $kode): bool
    {
        return str_starts_with($kode, '4-2') || $kode === self::BEBAS_DENGAN;
    }

    private function kodeKas(int $akunId): string
    {
        return '1-1'.$this->pad($akunId);
    }

    private function pad(int $id): string
    {
        return str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    /** Tanggal catatan paling awal (atau pembuatan akun), dipakai untuk saldo awal. */
    private function tanggalPalingAwal(): CarbonInterface
    {
        $tanggal = [];
        foreach (['transaksi_kas', 'mutasi_akun', 'pinjaman', 'pinjaman_bayar', 'pindah_pos'] as $tabel) {
            $nilai = DB::table($tabel)->min('tanggal');
            if ($nilai !== null) {
                $tanggal[] = (string) $nilai;
            }
        }
        $dibuat = DB::table('akun_kas')->min('created_at');
        if ($dibuat !== null) {
            $tanggal[] = Carbon::parse((string) $dibuat)->toDateString();
        }

        return Carbon::parse($tanggal === [] ? now()->toDateString() : min($tanggal));
    }
}
