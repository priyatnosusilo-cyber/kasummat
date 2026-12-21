<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TenantTestCase;

class LogoLembagaTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-logo';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Logo', 'modul' => ['B1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_logo_bisa_diunggah_tampil_di_menu_lalu_dihapus(): void
    {
        $this->get($this->url('beranda'))->assertSee('Masjid Uji Logo', false)->assertDontSee('logo-lembaga', false);

        $this->post($this->url('lembaga/logo'), [
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $this->get($this->url('logo-lembaga'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($this->url('beranda'))->assertSee('/l/'.self::LEMBAGA.'/logo-lembaga', false)->assertSee('class="ff-header-logo"', false);
        $this->get($this->url('jamaah'))->assertOk()->assertSee('/l/'.self::LEMBAGA.'/logo-lembaga', false);   // header halaman publik

        $this->delete($this->url('lembaga/logo'))->assertSessionHasNoErrors();

        $this->get($this->url('logo-lembaga'))->assertNotFound();
        $this->get($this->url('beranda'))->assertDontSee('logo-lembaga', false);
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('logo-lembaga', false);
    }

    public function test_berkas_bukan_gambar_ditolak(): void
    {
        $this->post($this->url('lembaga/logo'), [
            'logo' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('logo');

        $this->get($this->url('logo-lembaga'))->assertNotFound();
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }
}
