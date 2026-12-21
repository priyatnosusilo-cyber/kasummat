<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class MasukDanModulTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('alhuda', 'pcm');
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('http://localhost/l/alhuda/beranda')->assertRedirect('http://localhost/l/alhuda/masuk');
    }

    public function test_masuk_dengan_kata_sandi_benar_dan_salah(): void
    {
        $this->post('http://localhost/l/alhuda/masuk', ['email' => 'ahmad@contoh.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->post('http://localhost/l/alhuda/masuk', ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->get('http://localhost/l/alhuda/beranda')->assertOk()->assertSee('Ahmad Pengurus');
    }

    public function test_ketua_bisa_membuka_pengaturan_modul(): void
    {
        $this->masukSebagai('ahmad@contoh.test');

        $this->get('http://localhost/l/alhuda/modul')
            ->assertOk()
            ->assertSee('Kalender ormas (KHGT)')
            ->assertSee('Laporan kas');
    }

    public function test_pengurus_selain_ketua_tidak_bisa_mengubah_modul(): void
    {
        tenancy()->initialize(Tenant::find('alhuda'));
        try {
            $petugas = User::create(['name' => 'Petugas Kas', 'email' => 'petugas@contoh.test', 'password' => 'rahasia123']);
            $petugas->assignRole('petugas-kas');
        } finally {
            tenancy()->end();
        }

        $this->masukSebagai('petugas@contoh.test');

        $this->get('http://localhost/l/alhuda/modul')->assertForbidden();
        $this->put('http://localhost/l/alhuda/modul', ['modul' => ['B1']])->assertForbidden();
    }

    public function test_mematikan_laporan_kas_tanpa_kuitansi_ditolak_karena_bergantung(): void
    {
        $this->masukSebagai('ahmad@contoh.test');

        $this->put('http://localhost/l/alhuda/modul', ['modul' => ['D1', 'B2']])
            ->assertSessionHasErrors('modul');

        $this->assertSame(['B1', 'B2', 'D1'], Tenant::find('alhuda')->modul);
    }

    public function test_mematikan_modul_menyembunyikan_rute_dan_menyimpan_pilihan(): void
    {
        $this->masukSebagai('ahmad@contoh.test');

        $this->get('http://localhost/l/alhuda/kalender')->assertOk();

        $this->put('http://localhost/l/alhuda/modul', ['modul' => ['B1']])->assertSessionHasNoErrors();

        $lembaga = Tenant::find('alhuda');
        $this->assertFalse($lembaga->punyaModul('D1'));
        $this->assertFalse($lembaga->punyaModul('B2'));
        $this->assertTrue($lembaga->punyaModul('B1'));

        $this->get('http://localhost/l/alhuda/kalender')->assertNotFound();
        // Menu Kalender hilang; kas tetap tampil karena B1 masih aktif.
        $this->get('http://localhost/l/alhuda/beranda')
            ->assertOk()
            ->assertSee('Total dana', false)
            ->assertDontSee('/kalender"', false);
    }

    public function test_modul_inti_selalu_aktif(): void
    {
        $this->masukSebagai('ahmad@contoh.test');

        $this->put('http://localhost/l/alhuda/modul', ['modul' => []])->assertSessionHasNoErrors();

        $this->assertTrue(Tenant::find('alhuda')->punyaModul('inti'));
    }

    public function test_keluar_menghapus_sesi(): void
    {
        $this->masukSebagai('ahmad@contoh.test');

        $this->post('http://localhost/l/alhuda/keluar')->assertRedirect('http://localhost/l/alhuda/masuk');
        $this->get('http://localhost/l/alhuda/beranda')->assertRedirect('http://localhost/l/alhuda/masuk');
    }

    private function masukSebagai(string $email): void
    {
        $this->post('http://localhost/l/alhuda/masuk', ['email' => $email, 'password' => 'rahasia123'])
            ->assertRedirect();
    }
}
