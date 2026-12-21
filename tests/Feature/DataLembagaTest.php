<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

/** Ketua memperbaiki data yang diisi saat pendaftaran dari halaman Data lembaga. */
class DataLembagaTest extends TenantTestCase
{
    private const KODE = 'uji-data';

    private Tenant $lembaga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lembaga = $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Lembaga Uji']);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_ketua_mengubah_data_lembaga_tanpa_mengubah_link(): void
    {
        $this->get($this->url('lembaga/pengaturan'))->assertOk()->assertSee('Simpan data lembaga')->assertSee('tidak bisa diubah');

        $this->put($this->url('lembaga/data'), $this->isian(['nama' => 'Yayasan Uji Baru', 'tipe' => 'yayasan', 'alamat' => 'Jl. Baru 1', 'penyalur' => '']))
            ->assertSessionHasNoErrors();

        $lembaga = Tenant::query()->findOrFail($this->lembaga->getTenantKey());
        $this->assertSame(['Yayasan Uji Baru', 'yayasan', 'Jl. Baru 1', 'KLL Sukorejo'], [$lembaga->nama, $lembaga->tipe, $lembaga->alamat, $lembaga->penyalur]);
        $this->assertSame($this->lembaga->getTenantKey(), $lembaga->getTenantKey());
        $this->get($this->url('beranda'))->assertOk()->assertSee('Yayasan Uji Baru');
    }

    public function test_isian_salah_ditolak_dan_induk_tidak_boleh_diri_sendiri(): void
    {

        $this->put($this->url('lembaga/data'), $this->isian(['nama' => '']))->assertSessionHasErrors('nama');
        $this->put($this->url('lembaga/data'), $this->isian(['tipe' => 'lain']))->assertSessionHasErrors('tipe');
        $this->put($this->url('lembaga/data'), $this->isian(['induk_id' => (string) $this->lembaga->getTenantKey()]))->assertSessionHasErrors('induk_id');
        $this->put($this->url('lembaga/data'), $this->isian(['induk_id' => 'tidak-ada']))->assertSessionHasErrors('induk_id');
    }

    public function test_selain_ketua_tidak_bisa_mengubah(): void
    {
        tenancy()->initialize($this->lembaga);
        User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']);
        tenancy()->end();

        $this->put($this->url('lembaga/data'), $this->isian(['nama' => 'Diubah Bendahara']))->assertForbidden();
        $this->assertNotSame('Diubah Bendahara', Tenant::query()->findOrFail($this->lembaga->getTenantKey())->nama);
    }

    public function test_warna_tampilan_per_lembaga(): void
    {
        $this->get($this->url('beranda'))->assertOk()->assertSee('data-tema="biru"', false);

        $this->post($this->url('lembaga/warna'), ['warna' => 'ungu'])->assertSessionHasErrors('warna');
        $this->post($this->url('lembaga/warna'), ['warna' => 'hijau'])->assertSessionHasNoErrors();

        $this->get($this->url('beranda'))->assertOk()->assertSee('data-tema="hijau"', false);
        $this->get($this->url('lembaga/pengaturan'))->assertOk()->assertSee('Simpan warna');

        // Halaman publik mengikuti; halaman pusat tetap warna bawaan.
        $this->post($this->url('keluar'));
        $this->get($this->url('jamaah'))->assertOk()->assertSee('data-tema="hijau"', false);
        tenancy()->end();
        $this->get('http://localhost/daftar/akun')->assertOk()->assertSee('data-tema="biru"', false);
    }

    public function test_bendahara_tidak_bisa_mengganti_warna(): void
    {
        tenancy()->initialize($this->lembaga);
        User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']);
        tenancy()->end();

        $this->post($this->url('lembaga/warna'), ['warna' => 'hitam'])->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $timpa
     * @return array<string, mixed>
     */
    private function isian(array $timpa = []): array
    {
        return array_merge([
            'nama' => 'Lembaga Uji', 'tipe' => 'masjid', 'induk_id' => '', 'ormas' => 'lainnya',
            'sistem_hijriah' => 'khgt', 'alamat' => '', 'lintang' => '', 'bujur' => '', 'penyalur' => '', 'nomor_mandat' => '',
        ], $timpa);
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::KODE.'/'.$jalur;
    }
}
