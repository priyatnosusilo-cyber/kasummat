<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\KategoriKas;
use App\Models\Kuitansi;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Models\ZakatFitrah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

class ZakatFitrahTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-zakat';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Zakat', 'modul' => ['B1', 'B2', 'D1', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_penerimaan_zakat_menerbitkan_kuitansi_zakat_tanpa_masuk_kas_umum(): void
    {
        $this->penerimaan('Pak Hasan', 4, 60000);

        $this->dalamTenant(function () {
            $z = ZakatFitrah::query()->first();
            $this->assertSame('penerimaan', $z->jenis);
            $this->assertNotNull($z->kuitansi_id);

            $k = Kuitansi::find($z->kuitansi_id);
            $this->assertSame('zakat', $k->jenis);
            $this->assertStringStartsWith('ZKT/', $k->nomor);
            $this->assertNull($k->transaksi_id, 'Kuitansi zakat tidak punya transaksi kas.');

            $this->assertSame(0, TransaksiKas::query()->count(), 'Zakat tidak boleh masuk kas umum.');
        });

        $this->get($this->url('zakat'))->assertOk()->assertSee('Rp 60.000', false);
    }

    public function test_setoran_mengurangi_saldo_dan_menyimpan_bukti(): void
    {
        $this->penerimaan('Ibu Siti', 2, 100000);

        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(),
            'penyalur' => 'KLL Sukorejo',
            'nilai' => 40000,
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 40, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () {
            $setor = ZakatFitrah::query()->where('jenis', 'setoran')->first();
            $this->assertSame(40000, $setor->nilai);
            $this->assertNotNull($setor->bukti_setor);
            Storage::disk('local')->delete($setor->bukti_setor);
        });

        $this->get($this->url('zakat'))->assertOk()->assertSee('Rp 60.000', false);
    }

    public function test_setoran_melebihi_saldo_ditolak(): void
    {
        $this->penerimaan('Pak Umar', 1, 20000);

        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(),
            'penyalur' => 'KLL Sukorejo',
            'nilai' => 50000,
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('nilai');
    }

    public function test_laporan_zakat_menampilkan_total_tahun_itu(): void
    {
        $this->penerimaan('Pak Hasan', 3, 90000);

        $this->get($this->url('zakat/laporan?tahun='.now()->year))
            ->assertOk()
            ->assertSee('Rp 90.000', false)
            ->assertSee('Pak Hasan', false);
    }

    public function test_petugas_kas_tidak_bisa_mencatat_setoran(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pz@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pz@contoh.test', 'password' => 'rahasia123']);

        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(),
            'penyalur' => 'KLL Sukorejo',
            'nilai' => 1000,
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_modul_zakat_mati_menyembunyikan_halaman(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1']])->assertSessionHasNoErrors();

        $this->get($this->url('zakat'))->assertNotFound();
    }

    private function penerimaan(string $muzakki, int $jiwa, int $nilai): void
    {
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(),
            'muzakki' => $muzakki,
            'jumlah_jiwa' => $jiwa,
            'nilai' => $nilai,
        ])->assertRedirect();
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
