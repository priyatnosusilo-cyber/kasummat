<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TenantTestCase;

/** Semua lembaga berbagi satu domain, jadi login di satu lembaga tidak boleh terbawa ke lembaga lain. */
class IsolasiSesiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('uji-a', 'masjid', ['nama' => 'Masjid Uji A', 'email' => 'a@contoh.test']);
        $this->daftarLembaga('uji-b', 'masjid', ['nama' => 'Masjid Uji B', 'email' => 'b@contoh.test']);
    }

    public function test_login_di_satu_lembaga_tidak_berlaku_di_lembaga_lain(): void
    {
        $this->post('http://localhost/l/uji-a/masuk', ['email' => 'a@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->get('http://localhost/l/uji-a/beranda')->assertOk();

        $this->get('http://localhost/l/uji-b/beranda')
            ->assertRedirect('http://localhost/l/uji-b/masuk');
    }

    public function test_setelah_pindah_lembaga_sesi_lama_tidak_bisa_dipakai_kembali(): void
    {
        $this->post('http://localhost/l/uji-a/masuk', ['email' => 'a@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->get('http://localhost/l/uji-b/masuk')->assertOk();

        $this->get('http://localhost/l/uji-a/beranda')
            ->assertRedirect('http://localhost/l/uji-a/masuk');
    }
}
