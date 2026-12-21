<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\InfaqPendidikan;
use App\Models\KelasSantri;
use App\Models\Kuitansi;
use App\Models\Santri;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\InfaqPendidikanService;
use Carbon\Carbon;
use Tests\TenantTestCase;

class InfaqPendidikanTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-infaq-didik';

    private int $akun;

    private int $kelas;

    private int $santriA;

    private int $santriB;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 09:00:00');
        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'TPQ Uji Infaq', 'modul' => ['B1', 'B2', 'E1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        [$this->akun, $this->kelas, $this->santriA, $this->santriB] = $this->dalamTenant(function () {
            $akun = AkunKas::create(['nama' => 'Kas TPQ', 'jenis' => 'kas', 'saldo_awal' => 0, 'aktif' => true])->id;
            $kelas = KelasSantri::create(['nama' => 'Jilid 1', 'urutan' => 1])->id;
            $a = Santri::create(['nama' => 'Ahmad Fauzi', 'kelas_id' => $kelas, 'nama_wali' => 'Pak Slamet', 'aktif' => true])->id;
            $b = Santri::create(['nama' => 'Nur Aisyah', 'kelas_id' => $kelas, 'nama_wali' => 'Bu Wiwik', 'aktif' => true])->id;

            return [$akun, $kelas, $a, $b];
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tahun_ajaran_berjalan_juli_sampai_juni(): void
    {
        $this->assertSame(2026, InfaqPendidikanService::tahunAjaranUntuk(Carbon::parse('2026-07-01')));
        $this->assertSame(2026, InfaqPendidikanService::tahunAjaranUntuk(Carbon::parse('2027-06-30')));
        $this->assertSame(2025, InfaqPendidikanService::tahunAjaranUntuk(Carbon::parse('2026-06-30')));

        $bulan = InfaqPendidikanService::bulanTahunAjaran(2026);
        $this->assertCount(12, $bulan);
        $this->assertSame('2026-07', $bulan[0]);
        $this->assertSame('2027-06', $bulan[11]);
    }

    public function test_pembayaran_menerbitkan_kuitansi_dan_kas_masuk_lalu_rekap_menghitung_tunggakan(): void
    {
        $this->put($this->url("santri/kelas/{$this->kelas}/tarif"), ['tarif_infaq' => '25000'])->assertSessionHasNoErrors();

        $this->bayar($this->santriA, '2026-07', 25000);          // lunas
        $this->bayar($this->santriA, '2026-08', 10000);          // kurang dari tarif
        $this->bayar($this->santriA, '2026-08', 5000, 'dicicil'); // pembayaran kedua untuk bulan yang sama

        $this->dalamTenant(function () {
            $this->assertSame(3, InfaqPendidikan::query()->count());
            $k = Kuitansi::query()->orderBy('id')->first();
            $this->assertSame('infaq-pendidikan', $k->jenis);
            $this->assertStringStartsWith('IPD/', $k->nomor);
            $this->assertSame('Pak Slamet', $k->donatur);
            $this->assertSame(25000, $k->jumlah);

            $trx = TransaksiKas::query()->findOrFail($k->transaksi_id);
            $this->assertSame('masuk', $trx->jenis);
            $this->assertSame(25000, (int) $trx->jumlah);
            $this->assertSame('Infaq pendidikan', $trx->kategori->nama);
            $this->assertNotNull($trx->alasanTerkunci(), 'Kas dari kuitansi tidak boleh diubah lewat Buku kas.');
        });

        $rekap = $this->dalamTenant(fn () => app(InfaqPendidikanService::class)->rekap(2026, null, '', now()));
        $baris = collect($rekap['baris'])->keyBy(fn ($b) => $b['santri']->id);

        $this->assertSame(40000, $baris[$this->santriA]['total']);
        $this->assertSame(15000, $baris[$this->santriA]['per_bulan']['2026-08']['total']);
        // Jatuh tempo Juli sampai Desember = 6 bulan x 25.000 = 150.000; Ahmad membayar 40.000.
        $this->assertSame(110000, $baris[$this->santriA]['tunggakan']);
        $this->assertSame(150000, $baris[$this->santriB]['tunggakan']);
        $this->assertSame(40000, $rekap['terkumpul']);
        $this->assertSame(300000, $rekap['target']);
        $this->assertSame(2, $rekap['menunggak']);

        $this->get($this->url('santri/infaq'))->assertOk()
            ->assertSee('Rp 40.000', false)->assertSee('Rp 110.000', false)->assertSee('Rp 150.000', false)
            ->assertSee('2 santri', false)->assertSee('Pak Slamet', false);
    }

    public function test_tanpa_tarif_tunggakan_tidak_dihitung_dan_nominal_bebas(): void
    {
        $this->bayar($this->santriA, '2026-09', 7500);

        $rekap = $this->dalamTenant(fn () => app(InfaqPendidikanService::class)->rekap(2026, null, '', now()));
        $this->assertNull($rekap['target']);
        $this->assertSame(0, $rekap['menunggak']);
        $this->assertSame(7500, $rekap['terkumpul']);
        $this->assertNull(collect($rekap['baris'])->first()['tunggakan']);
    }

    public function test_santri_bebas_tidak_punya_tunggakan_dan_bisa_dicabut(): void
    {
        $this->put($this->url("santri/kelas/{$this->kelas}/tarif"), ['tarif_infaq' => '20000']);
        $this->put($this->url("santri/{$this->santriB}/bebas-infaq"))->assertRedirect();

        $rekap = $this->dalamTenant(fn () => app(InfaqPendidikanService::class)->rekap(2026, null, '', now()));
        $baris = collect($rekap['baris'])->keyBy(fn ($b) => $b['santri']->id);
        $this->assertNull($baris[$this->santriB]['tunggakan']);
        $this->assertSame(120000, $baris[$this->santriA]['tunggakan']);
        $this->assertSame(120000, $rekap['target'], 'Santri bebas tidak masuk patokan.');
        $this->assertSame(1, $rekap['menunggak']);
        $this->get($this->url('santri/infaq'))->assertSee('Bebas', false);

        $this->put($this->url("santri/{$this->santriB}/bebas-infaq"))->assertRedirect();
        $this->assertFalse($this->dalamTenant(fn () => Santri::find($this->santriB)->bebas_infaq));
    }

    public function test_kuitansi_dibatalkan_pembayaran_tidak_dihitung(): void
    {
        $this->bayar($this->santriA, '2026-07', 30000);
        $kuitansi = $this->dalamTenant(fn () => Kuitansi::query()->first());

        $this->post($this->url("kuitansi/{$kuitansi->id}/batalkan"), ['alasan' => 'Salah catat nominal'])->assertRedirect();

        $rekap = $this->dalamTenant(fn () => app(InfaqPendidikanService::class)->rekap(2026, null, '', now()));
        $this->assertSame(0, $rekap['terkumpul']);
    }

    public function test_validasi_pembayaran(): void
    {
        $dasar = ['santri_id' => $this->santriA, 'bulan' => '2026-07', 'tanggal' => '2026-12-10', 'akun_id' => $this->akun, 'jumlah' => 10000];

        $this->post($this->url('santri/infaq'), array_merge($dasar, ['jumlah' => 0]))->assertSessionHasErrors('jumlah');
        $this->post($this->url('santri/infaq'), array_merge($dasar, ['bulan' => '2026-13']))->assertSessionHasErrors('bulan');
        $this->post($this->url('santri/infaq'), array_merge($dasar, ['santri_id' => 9999]))->assertSessionHasErrors('santri_id');

        $this->dalamTenant(fn () => Santri::find($this->santriA)->update(['aktif' => false]));
        $this->post($this->url('santri/infaq'), $dasar)->assertSessionHasErrors('santri_id');

        $this->dalamTenant(fn () => $this->assertSame(0, InfaqPendidikan::query()->count()));
    }

    public function test_hak_akses_per_peran(): void
    {
        $this->buatPengguna('sek@contoh.test', 'sekretaris', ['santri']);
        $this->buatPengguna('bend@contoh.test', 'bendahara', ['santri', 'kuitansi']);
        $dasar = ['santri_id' => $this->santriA, 'bulan' => '2026-07', 'tanggal' => '2026-12-10', 'akun_id' => $this->akun, 'jumlah' => 10000];

        // Sekretaris: boleh melihat, mengatur tarif dan pembebasan, tetapi tidak mencatat uang.
        $this->keluar();
        $this->masuk('sek@contoh.test');
        $this->get($this->url('santri/infaq'))->assertOk();
        $this->put($this->url("santri/kelas/{$this->kelas}/tarif"), ['tarif_infaq' => '15000'])->assertSessionHasNoErrors();
        $this->post($this->url('santri/infaq'), $dasar)->assertForbidden();

        // Bendahara: boleh mencatat, tetapi tidak mengatur tarif atau pembebasan.
        $this->keluar();
        $this->masuk('bend@contoh.test');
        $this->get($this->url('santri/infaq'))->assertOk();
        $this->post($this->url('santri/infaq'), $dasar)->assertSessionHasNoErrors();
        $this->put($this->url("santri/kelas/{$this->kelas}/tarif"), ['tarif_infaq' => '99000'])->assertForbidden();
        $this->put($this->url("santri/{$this->santriA}/bebas-infaq"))->assertForbidden();
        $this->dalamTenant(fn () => $this->assertSame(15000, KelasSantri::find($this->kelas)->tarif_infaq));
    }

    public function test_halaman_menampilkan_tombol_catat_hanya_bila_boleh(): void
    {
        $this->get($this->url('santri/infaq'))->assertOk()->assertSee('id="dlg-inf-form"', false)->assertSee('Tarif per kelas', false);
        $this->get($this->url('santri'))->assertOk()->assertSee('Infaq pendidikan', false);

        $this->buatPengguna('sek@contoh.test', 'sekretaris', ['santri']);
        $this->keluar();
        $this->masuk('sek@contoh.test');
        $this->get($this->url('santri/infaq'))->assertOk()->assertDontSee('id="dlg-inf-form"', false);
    }

    private function bayar(int $santri, string $bulan, int $jumlah, ?string $catatan = null): void
    {
        $this->post($this->url('santri/infaq'), [
            'santri_id' => $santri, 'bulan' => $bulan, 'tanggal' => '2026-12-10', 'akun_id' => $this->akun,
            'jumlah' => $jumlah, 'catatan' => $catatan,
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function buatPengguna(string $email, string $peran, array $tab): void
    {
        $this->dalamTenant(function () use ($email, $peran, $tab) {
            $u = User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123', 'tab_akses' => $tab]);
            $u->assignRole($peran);
        });
    }

    private function masuk(string $email): void
    {
        $this->post($this->url('masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function keluar(): void
    {
        $this->post($this->url('keluar'));
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::LEMBAGA));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
