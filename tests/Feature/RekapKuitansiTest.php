<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\KategoriKas;
use App\Models\Kuitansi;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/** Kategori pada kuitansi dan rekap per nama dengan target bulanan. */
class RekapKuitansiTest extends TenantTestCase
{
    private const KODE = 'uji-rekap';

    private int $akun;

    private int $parkir;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-03-15 10:00:00');
        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Rekap']);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->akun = $this->dalamTenant(fn () => AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0, 'aktif' => true])->id);
        $this->parkir = $this->dalamTenant(fn () => KategoriKas::create(['nama' => 'Infaq parkir'])->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kategori_kuitansi_dipakai_juga_di_buku_kas(): void
    {
        $this->terbitkan('Pak A', 20_000, '2026-01-05')->assertSessionHasNoErrors();

        $k = $this->dalamTenant(fn () => Kuitansi::query()->with('transaksi')->firstOrFail());
        $this->assertSame($this->parkir, (int) $k->kategori_id);
        $this->assertSame($this->parkir, (int) $k->transaksi->kategori_id);
        $this->assertSame('Infaq parkir', $k->uraian);
        $this->get($this->url('kuitansi/baru'))->assertOk()->assertSee('Infaq parkir')->assertSee('Pak A');
    }

    public function test_rekap_menggabungkan_nama_per_bulan_dan_menghitung_target(): void
    {
        $this->terbitkan('Pak A', 20_000, '2026-01-05');
        $this->terbitkan('pak  a', 100_000, '2026-02-05');
        $this->terbitkan('Pak A', 60_000, '2026-03-05');
        $this->terbitkan('Pak B', 60_000, '2026-01-10');
        $this->terbitkan('Pak B', 30_000, '2026-02-10');
        $this->terbitkan('Pak C', 10_000, '2026-03-01');
        $this->terbitkan(null, 7_000, '2026-03-02');
        $this->post($this->url('kuitansi/rekap/target'), ['kategori' => $this->parkir, 'tahun' => 2026, 'target' => 60_000])->assertSessionHasNoErrors();

        $this->get($this->url('kuitansi/rekap?kategori='.$this->parkir.'&tahun=2026'))->assertOk()
            ->assertSee('Kurang 90.000')->assertSee('Pas')
            ->assertViewHas('rekap', function (array $r): bool {
                $ringkas = array_map(fn (array $o) => [strtolower($o['nama']), $o['total'], $o['selisih']], $r['baris']);

                return $r['bulan'] === [1, 2, 3]
                    && $ringkas === [['pak a', 180_000, 0], ['pak b', 90_000, -90_000], ['pak c', 10_000, -50_000]]
                    && $r['tanpaNama'] === ['jumlah' => 1, 'total' => 7_000];
            });
    }

    public function test_kuitansi_batal_tidak_dihitung(): void
    {
        $this->terbitkan('Pak A', 20_000, '2026-03-05');
        $id = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));
        $this->post($this->url('kuitansi/'.$id.'/batalkan'), ['alasan' => 'Salah catat'])->assertSessionHasNoErrors();

        $this->get($this->url('kuitansi/rekap?kategori='.$this->parkir))->assertOk()->assertViewHas('rekap', fn (array $r) => $r['baris'] === []);
    }

    public function test_buku_kas_menandai_dan_menyaring_kas_masuk_tanpa_kuitansi(): void
    {
        $this->terbitkan('Pak A', 20_000, '2026-03-05');
        $this->post($this->url('kas/transaksi'), ['jenis' => 'masuk', 'tanggal' => '2026-03-06', 'akun_id' => $this->akun, 'jumlah' => 75_000, 'uraian' => 'Kotak amal Jumat'])->assertSessionHasNoErrors();

        $this->get($this->url('kas'))->assertOk()->assertSee('Tanpa kuitansi')->assertViewHas('totalTanpaKuitansi', 75_000);
        $this->get($this->url('kas?kuitansi=tanpa'))->assertOk()
            ->assertViewHas('transaksi', fn ($t) => $t->count() === 1 && $t->first()->uraian === 'Kotak amal Jumat');
    }

    private function terbitkan(?string $nama, int $jumlah, string $tanggal): TestResponse
    {
        return $this->post($this->url('kuitansi'), [
            'jenis' => 'infaq', 'kategori_id' => $this->parkir, 'tanggal' => $tanggal, 'akun_id' => $this->akun,
            'jumlah' => $jumlah, 'donatur' => $nama, 'anonim' => $nama === null ? 1 : 0,
        ]);
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::KODE.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::KODE));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
