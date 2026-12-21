<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Pinjaman;
use App\Models\PinjamanBayar;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\KasService;
use App\Support\SubLembaga;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/** Pinjaman dan talangan: saldo ikut bergerak, penerimaan dan penggunaan tidak. */
class PinjamanTest extends TenantTestCase
{
    private const KODE = 'uji-pinjam';

    private int $akun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Pinjam']);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->akun = $this->dalamTenant(fn () => AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1_000_000, 'aktif' => true])->id);
    }

    public function test_talangan_dan_pinjaman_menggerakkan_saldo_tanpa_masuk_penerimaan(): void
    {
        $this->catat('talangan', 'Pak Talang', 500_000)->assertSessionHasNoErrors();
        $this->catat('dipinjam', 'Mas Pinjam', 300_000)->assertSessionHasNoErrors();

        $this->assertSame(1_200_000, $this->kas());
        $rekap = $this->dalamTenant(fn () => app(KasService::class)->rekap(now()));
        $this->assertSame([0, 0, 200_000], [$rekap['masuk'], $rekap['keluar'], $rekap['pinjaman']]);
        $this->assertSame($rekap['saldo_awal'] + $rekap['pinjaman'], $rekap['saldo_akhir']);

        $this->get($this->url('kas'))->assertOk()->assertSee('Pak Talang')->assertSee('Utang kas');
        $this->get($this->url('kas/pinjaman'))->assertOk()->assertSee('Pak Talang')->assertSee('Mas Pinjam')->assertSee('Sisa');
        $this->get($this->url('keuangan'))->assertOk()->assertSee('Pinjaman belum lunas')->assertSee('Utang kas')->assertSee('Piutang kas')->assertDontSee('Pak Talang');
        $this->get($this->url('kas/ekspor/pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($this->url('kas/ekspor/xlsx'))->assertOk();
    }

    public function test_pembayaran_mengurangi_sisa_dan_tidak_boleh_berlebih(): void
    {
        $this->catat('talangan', 'Pak Talang', 500_000)->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => Pinjaman::query()->value('id'));

        $this->bayar($id, 200_000)->assertSessionHasNoErrors();
        $this->assertSame(300_000, $this->dalamTenant(fn () => Pinjaman::query()->first()->sisa()));
        $this->assertSame(1_300_000, $this->kas());
        $this->bayar($id, 300_001)->assertSessionHasErrors('jumlah');

        // Pinjaman yang sudah dibayar sebagian tidak bisa dihapus sebelum pembayarannya dihapus.
        $this->delete($this->url('kas/pinjaman/'.$id))->assertSessionHasErrors('pinjaman');
        $bayar = $this->dalamTenant(fn () => PinjamanBayar::query()->value('id'));
        $this->delete($this->url('kas/pinjaman/bayar/'.$bayar))->assertSessionHasNoErrors();
        $this->delete($this->url('kas/pinjaman/'.$id))->assertSessionHasNoErrors();
        $this->assertSame(1_000_000, $this->kas());
    }

    public function test_kas_tidak_bisa_dipinjamkan_melebihi_saldo_dan_bulan_tertutup_terkunci(): void
    {
        $this->catat('dipinjam', 'Mas Pinjam', 1_000_001)->assertSessionHasErrors('jumlah');

        $lalu = now()->subMonthNoOverflow()->startOfMonth();
        $this->post($this->url('kas/tutup'), ['bulan' => $lalu->format('Y-m')])->assertSessionHasNoErrors();
        $this->catat('talangan', 'Pak Talang', 10_000, $lalu->toDateString())->assertSessionHasErrors('tanggal');

        $this->assertSame(0, $this->dalamTenant(fn () => Pinjaman::query()->count()));
    }

    public function test_pinjaman_ikut_pos_unit_dan_catatan_bisa_diisi_belakangan(): void
    {
        $this->post($this->url('lembaga/unit'), ['nama' => 'TPQ Uji', 'jenis' => 'tpq'])->assertSessionHasNoErrors();
        $tpq = $this->dalamTenant(fn () => Unit::query()->value('id'));

        // Pos TPQ masih nol: tidak bisa meminjamkan dari sana walau kas umum cukup.
        $this->catat('dipinjam', 'Mas Pinjam', 50_000, null, $tpq)->assertSessionHasErrors('jumlah');
        $this->catat('talangan', 'Bu Talang', 80_000, null, $tpq)->assertSessionHasNoErrors();

        $saldo = $this->dalamTenant(fn () => array_column(SubLembaga::saldo(app(KasService::class)->saldoKasUmum(now()), now(), 'Umum'), 'saldo', 'nama'));
        $this->assertSame(['Umum' => 1_000_000, 'TPQ Uji' => 80_000], $saldo);

        $id = $this->dalamTenant(fn () => Pinjaman::query()->value('id'));
        $this->put($this->url('kas/pinjaman/'.$id.'/catatan'), ['catatan' => 'Untuk beli iqra'])->assertSessionHasNoErrors();
        $this->get($this->url('kas/pinjaman'))->assertSee('Untuk beli iqra');
        $this->delete($this->url('lembaga/unit/'.$tpq))->assertSessionHasErrors('unit');
    }

    public function test_laporan_publik_menyebut_pinjaman_tanpa_nama_orang(): void
    {
        $lalu = now()->subMonthNoOverflow()->startOfMonth();
        $this->catat('talangan', 'Pak Rahasia', 250_000, $lalu->toDateString())->assertSessionHasNoErrors();
        $this->post($this->url('kas/tutup'), ['bulan' => $lalu->format('Y-m')])->assertSessionHasNoErrors();
        $this->post($this->url('lembaga/laporan-jamaah'), ['level' => 'rincian'])->assertSessionHasNoErrors();
        $this->post($this->url('keluar'));

        $this->get($this->url('jamaah/laporan/'.$lalu->format('Y-m')))->assertOk()
            ->assertSee('Talangan diterima')->assertSee('pinjaman dan talangan')->assertDontSee('Pak Rahasia');
    }

    public function test_utang_kas_tampil_ke_jamaah_hanya_bila_dicentang(): void
    {
        $this->catat('talangan', 'Pak Rahasia', 250_000)->assertSessionHasNoErrors();
        $this->post($this->url('lembaga/halaman-publik'), ['bagian' => ['saldo']])->assertSessionHasNoErrors();
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('masih harus dikembalikan');

        $this->post($this->url('lembaga/halaman-publik'), ['bagian' => ['saldo', 'pinjaman']])->assertSessionHasNoErrors();
        $this->get($this->url('jamaah'))->assertOk()->assertSee('Saldo termasuk talangan')->assertSee('masih harus dikembalikan')->assertDontSee('Pak Rahasia');
    }

    public function test_petugas_kas_tidak_bisa_mencatat_pinjaman(): void
    {
        $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['petugas-kas']));

        $this->get($this->url('kas/pinjaman'))->assertForbidden();
        $this->catat('talangan', 'Pak Talang', 10_000)->assertForbidden();
    }

    private function kas(): int
    {
        return $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));
    }

    private function catat(string $jenis, string $nama, int $jumlah, ?string $tanggal = null, ?int $unit = null): TestResponse
    {
        return $this->post($this->url('kas/pinjaman'), [
            'jenis' => $jenis, 'nama' => $nama, 'jumlah' => $jumlah, 'tanggal' => $tanggal ?? now()->toDateString(),
            'akun_id' => $this->akun, 'unit_id' => $unit,
        ]);
    }

    private function bayar(int $id, int $jumlah): TestResponse
    {
        return $this->post($this->url('kas/pinjaman/'.$id.'/bayar'), ['jumlah' => $jumlah, 'tanggal' => now()->toDateString(), 'akun_id' => $this->akun]);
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
