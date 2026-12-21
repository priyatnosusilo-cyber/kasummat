<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\PenabungQurban;
use App\Models\Pinjaman;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\User;
use App\Services\JurnalService;
use App\Services\KasService;
use App\Services\PinjamanService;
use App\Services\QurbanService;
use App\Support\ArusPinjaman;
use App\Support\DanaKas;
use Carbon\Carbon;
use Tests\TenantTestCase;

class JurnalTest extends TenantTestCase
{
    private const L = 'uji-jurnal';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::L, 'masjid', ['nama' => 'Masjid Uji Jurnal', 'modul' => ['B1', 'B2', 'B3', 'B4']]);
        $this->post('http://localhost/l/'.self::L.'/masuk', ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    /** Satu rangkaian transaksi yang menyentuh semua jenis jurnal. */
    private function isiData(): void
    {
        $this->dalamTenant(function (): void {
            $kas = app(KasService::class);
            $tunai = AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1_000_000, 'aktif' => true]);
            $bank = AkunKas::create(['nama' => 'BSI', 'jenis' => 'bank', 'saldo_awal' => 500_000, 'aktif' => true]);
            $proyek = Proyek::create(['nama' => 'Pagar', 'tipe' => 'umum', 'anggaran' => 1_000_000, 'status' => 'berjalan']);
            $kurban = Proyek::create(['nama' => 'Kurban 2027', 'tipe' => 'kurban', 'anggaran' => 0, 'status' => 'berjalan']);

            $c = fn (string $tgl, string $jenis, int $n, ?int $proyekId = null, ?int $akun = null) => $kas->catat([
                'tanggal' => $tgl, 'akun_id' => $akun ?? $tunai->id, 'jenis' => $jenis, 'kategori_id' => 1,
                'proyek_id' => $proyekId, 'jumlah' => $n, 'uraian' => 'Uji '.$jenis,
            ], null);

            $c('2026-10-05', 'masuk', 300_000);
            $c('2026-10-06', 'masuk', 400_000, $proyek->id);
            $c('2026-10-10', 'keluar', 100_000);
            $c('2026-10-12', 'keluar', 150_000, $proyek->id);
            $kas->mutasiAkun(['tanggal' => '2026-10-15', 'dari_akun_id' => $tunai->id, 'ke_akun_id' => $bank->id, 'jumlah' => 200_000, 'catatan' => 'Setor ke bank'], null);

            $pj = app(PinjamanService::class);
            $pj->catat(['jenis' => 'talangan', 'nama' => 'Pak Talang', 'tanggal' => '2026-10-20', 'jumlah' => 250_000, 'akun_id' => $tunai->id, 'unit_id' => null, 'catatan' => null,
                'alokasi_proyek_id' => $proyek->id, 'alokasi_jumlah' => 100_000], null);
            $pj->catat(['jenis' => 'dipinjam', 'nama' => 'Pak Pinjam', 'tanggal' => '2026-10-21', 'jumlah' => 50_000, 'akun_id' => $tunai->id, 'unit_id' => null, 'catatan' => null], null);
            $talangan = Pinjaman::query()->where('jenis', 'talangan')->firstOrFail();
            $pj->bayar($talangan, ['tanggal' => '2026-10-25', 'jumlah' => 50_000, 'akun_id' => $tunai->id, 'catatan' => null], null);
            $pj->ikhlaskan($talangan, 20_000, '2026-10-26', 'Diikhlaskan', null);
            $pj->bayar(Pinjaman::query()->where('jenis', 'dipinjam')->firstOrFail(), ['tanggal' => '2026-10-27', 'jumlah' => 10_000, 'akun_id' => $tunai->id, 'catatan' => null], null);

            $qurban = app(QurbanService::class);
            $penabung = PenabungQurban::create(['nama' => 'Penabung A', 'target' => 0, 'status' => 'aktif']);
            $qurban->setor($penabung, ['tanggal' => '2026-11-01', 'akun_id' => $tunai->id, 'nilai' => 120_000, 'bukti_path' => null, 'catatan' => null], null);
            $qurban->kembalikan($penabung, ['tanggal' => '2026-11-02', 'akun_id' => $tunai->id, 'nilai' => 20_000, 'catatan' => null], null);
            $qurban->pakai($penabung, ['tanggal' => '2026-11-03', 'akun_id' => $tunai->id, 'nilai' => 50_000, 'proyek_id' => $kurban->id, 'catatan' => null], null);

            $kas->pindahPos(['tanggal' => '2026-11-05', 'dari_unit_id' => null, 'ke_unit_id' => null, 'dari_proyek_id' => $proyek->id, 'ke_proyek_id' => null,
                'jumlah' => 30_000, 'alasan' => 'Sisa proyek ke dana bebas'], null);
        });
    }

    public function test_setiap_jurnal_seimbang_dan_bernomor_per_bulan(): void
    {
        $this->isiData();

        $entri = $this->dalamTenant(fn () => app(JurnalService::class)->entri(Carbon::parse('2026-12-31')));

        $this->assertGreaterThan(10, $entri->count());
        foreach ($entri as $e) {
            $this->assertSame(array_sum(array_column($e['baris'], 'debit')), array_sum(array_column($e['baris'], 'kredit')), $e['nomor'].' tidak seimbang');
        }
        $nomor = $entri->pluck('nomor');
        $this->assertSame($nomor->count(), $nomor->unique()->count());
        $this->assertSame('JU-202610-001', $nomor->first());
    }

    public function test_neraca_saldo_seimbang_untuk_berbagai_periode(): void
    {
        $this->isiData();

        $this->dalamTenant(function (): void {
            $j = app(JurnalService::class);
            foreach ([['2026-01-01', '2026-12-31'], ['2026-10-16', '2026-12-31'], ['2026-11-01', '2026-11-30'], ['2027-01-01', '2027-12-31']] as [$a, $b]) {
                $n = $j->neracaSaldo(Carbon::parse($a), Carbon::parse($b));
                $this->assertTrue($n['seimbang'], "tidak seimbang $a s.d. $b");
            }
        });
    }

    public function test_laporan_cocok_dengan_buku_kas_utang_titipan_dan_dana_proyek(): void
    {
        $this->isiData();

        $this->dalamTenant(function (): void {
            $akhir = Carbon::parse('2026-12-31');
            $j = app(JurnalService::class);
            $kas = app(KasService::class);
            $p = $j->posisiKeuangan($akhir);

            $this->assertTrue($p['seimbang']);

            // Tiap akun kas dan bank sama dengan saldo di buku kas.
            $kasLaporan = collect($p['aset'])->where('kas', true)->sum('nilai');
            $kasBuku = AkunKas::query()->get()->sum(fn (AkunKas $a) => $kas->saldoAkun($a, $akhir));
            $this->assertSame($kasBuku, $kasLaporan);
            foreach (AkunKas::query()->get() as $akun) {
                $bb = $j->bukuBesar('1-1'.str_pad((string) $akun->id, 3, '0', STR_PAD_LEFT), Carbon::parse('2026-01-01'), $akhir);
                $this->assertSame($kas->saldoAkun($akun, $akhir), $bb['saldo_akhir'], 'buku besar '.$akun->nama);
            }

            $sisa = ArusPinjaman::sisa();
            $liabilitas = collect($p['liabilitas'])->pluck('nilai', 'nama');
            $this->assertSame($sisa['utang'], $liabilitas['Utang talangan']);
            $this->assertSame(app(QurbanService::class)->totalTitipan(), $liabilitas['Titipan tabungan qurban']);
            $this->assertSame($sisa['piutang'], collect($p['aset'])->firstWhere('nama', 'Piutang pinjaman')['nilai']);

            // Aset neto dengan pembatasan = jumlah dana semua proyek.
            $this->assertSame(array_sum(DanaKas::semuaProyek($akhir)), $p['dengan']);
            $this->assertSame($kasBuku + $sisa['piutang'] - $sisa['utang'] - app(QurbanService::class)->totalTitipan(), $p['total_aset_neto']);
        });
    }

    public function test_perubahan_aset_neto_menyambung_dengan_posisi_keuangan(): void
    {
        $this->isiData();

        $this->dalamTenant(function (): void {
            $j = app(JurnalService::class);
            foreach ([['2026-01-01', '2026-12-31'], ['2026-10-16', '2026-12-31'], ['2026-11-01', '2026-11-30']] as [$a, $b]) {
                $lap = $j->perubahanAsetNeto(Carbon::parse($a), Carbon::parse($b));
                $pos = $j->posisiKeuangan(Carbon::parse($b));

                $this->assertSame($pos['tanpa'], $lap['aset_neto_akhir']['tanpa'], "tanpa $a s.d. $b");
                $this->assertSame($pos['dengan'], $lap['aset_neto_akhir']['dengan'], "dengan $a s.d. $b");
                $this->assertSame($lap['aset_neto_awal']['total'] + $lap['surplus']['total'], $lap['aset_neto_akhir']['total']);
                // Pembebasan hanya memindahkan antar kolom.
                $this->assertSame(0, $lap['pembebasan']['tanpa'] + $lap['pembebasan']['dengan']);
            }

            $lap = $j->perubahanAsetNeto(Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'));
            $this->assertSame(300_000 + 20_000, array_sum(array_column($lap['penghasilan'], 'tanpa')), 'infaq umum + talangan diikhlaskan');
            $this->assertSame(400_000, array_sum(array_column($lap['penghasilan'], 'dengan')));
            $this->assertSame(250_000, $lap['total_beban'], 'listrik 100rb + pengeluaran proyek 150rb; qurban bukan beban');
        });
    }

    public function test_titipan_qurban_bukan_penghasilan_atau_beban(): void
    {
        $this->isiData();

        $this->dalamTenant(function (): void {
            $lap = app(JurnalService::class)->perubahanAsetNeto(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

            $this->assertSame([], $lap['penghasilan']);
            $this->assertSame([], $lap['beban']);
            $this->assertSame(0, $lap['surplus']['total']);
        });
    }

    public function test_halaman_dan_unduhan_untuk_ketua(): void
    {
        $this->isiData();
        $u = 'http://localhost/l/'.self::L.'/akuntansi';
        $q = '?dari=2026-01-01&sampai=2026-12-31';

        $this->get($u)->assertRedirect($u.'/jurnal');
        $this->get($u.'/jurnal'.$q)->assertOk()->assertSee('JU-202610-001', false)->assertSee('Saldo awal Kas tunai', false);
        $this->get($u.'/buku-besar'.$q.'&akun=semua')->assertOk()->assertSee('Utang talangan', false);
        $this->get($u.'/buku-besar'.$q.'&akun=1-1001')->assertOk()->assertSee('Kas Kas tunai', false);
        $this->get($u.'/neraca-saldo'.$q)->assertOk()->assertSee('Seimbang', false)->assertDontSee('PERHATIAN', false);
        $this->get($u.'/posisi-keuangan?sampai=2026-12-31')->assertOk()->assertSee('Total aset neto', false)->assertDontSee('PERHATIAN', false);
        $this->get($u.'/perubahan-aset-neto'.$q)->assertOk()->assertSee('Aset neto yang berakhir pembatasannya', false);

        foreach (['jurnal', 'buku-besar', 'neraca-saldo', 'posisi', 'perubahan'] as $laporan) {
            $r = $this->get($u.'/ekspor/pdf/'.$laporan.$q)->assertOk();
            $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }
        $x = $this->get($u.'/ekspor/xlsx/semua'.$q)->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $x->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', $x->getContent());

        $this->get($u.'/ekspor/pdf/tidak-ada'.$q)->assertNotFound();
        $this->get($u.'/ekspor/pdf/semua'.$q)->assertNotFound();
    }

    public function test_tanggal_tidak_sah_memakai_bawaan(): void
    {
        $this->get('http://localhost/l/'.self::L.'/akuntansi/jurnal?dari=bukan-tanggal&sampai=2026-13-45')->assertOk();
        $this->get('http://localhost/l/'.self::L.'/akuntansi/jurnal?dari=2027-01-01&sampai=2026-01-01')->assertOk();
    }

    public function test_sekretaris_dan_petugas_kas_tidak_bisa_membuka(): void
    {
        foreach (['sekretaris', 'petugas-kas'] as $peran) {
            $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles([$peran]));

            $this->get('http://localhost/l/'.self::L.'/akuntansi/jurnal')->assertForbidden();
            $this->get('http://localhost/l/'.self::L.'/akuntansi/ekspor/xlsx/semua')->assertForbidden();
        }
    }

    public function test_bendahara_bisa_dan_menu_tampil(): void
    {
        $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']));

        $this->get('http://localhost/l/'.self::L.'/akuntansi/jurnal')->assertOk();
        $this->get('http://localhost/l/'.self::L.'/keuangan')->assertOk()->assertSee('Jurnal dan laporan', false);
    }

    public function test_tab_dimatikan_menutup_halaman(): void
    {
        $this->dalamTenant(function (): void {
            $u = User::create(['name' => 'Bendahara Baru', 'email' => 'bendahara@contoh.test', 'password' => 'rahasia123', 'tab_akses' => ['kas', 'keuangan']]);
            $u->assignRole('bendahara');
        });
        $this->post('http://localhost/l/'.self::L.'/keluar');
        $this->post('http://localhost/l/'.self::L.'/masuk', ['email' => 'bendahara@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->get('http://localhost/l/'.self::L.'/akuntansi/jurnal')->assertForbidden();
    }

    public function test_lembaga_tanpa_buku_kas_tidak_punya_halaman(): void
    {
        $this->daftarLembaga('uji-tanpa-kas', 'masjid', ['nama' => 'Masjid Tanpa Kas', 'email' => 'lain@contoh.test', 'modul' => ['D1']]);
        $this->post('http://localhost/l/uji-tanpa-kas/masuk', ['email' => 'lain@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->get('http://localhost/l/uji-tanpa-kas/akuntansi/jurnal')->assertStatus(404);
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::L));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
