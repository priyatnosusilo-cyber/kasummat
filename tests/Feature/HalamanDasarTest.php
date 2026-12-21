<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TenantTestCase;

class HalamanDasarTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('uji-masjid', 'masjid', ['nama' => 'Masjid Al Hikmah']);
    }

    public function test_merek_dan_tagline_terpusat_di_config_brand(): void
    {
        $this->assertSame('KasUmmat', config('brand.nama'));
        $this->assertSame('Menjaga Amanah, Menguatkan Kepercayaan.', config('brand.tagline'));
    }

    public function test_halaman_pusat_menampilkan_branding_dan_tagline(): void
    {
        $this->get('http://localhost/')
            ->assertOk()
            ->assertSee('Menjaga Amanah,', false)
            ->assertSee('Menguatkan Kepercayaan.', false)
            ->assertSee('img/logo-mendatar.png', false);
    }

    public function test_beranda_lembaga_punya_sidebar_header_dan_pita_kpi(): void
    {
        $this->loginSebagai('uji-masjid');

        $this->get('http://localhost/l/uji-masjid/beranda')
            ->assertOk()
            ->assertSee('class="ff-shell"', false)
            ->assertSee('class="ff-rail"', false)
            ->assertSee('class="ff-header"', false)
            ->assertSee('class="ff-kpi-band"', false)
            ->assertSee('Masjid Al Hikmah')
            ->assertSee('Didukung oleh', false)
            ->assertSee('Menjaga Amanah, Menguatkan Kepercayaan.', false);
    }

    public function test_lembaga_tidak_dikenal_menghasilkan_404(): void
    {
        $this->get('http://localhost/l/tidak-ada/beranda')->assertNotFound();
    }

    public function test_kalender_menampilkan_bulan_yang_dipilih(): void
    {
        $this->get('http://localhost/l/uji-masjid/kalender?bulan=2026-02')
            ->assertOk()
            ->assertSee('Februari 2026')
            ->assertSee('class="ff-kal"', false);
    }

    public function test_kalender_bulan_tidak_valid_jatuh_ke_bulan_ini(): void
    {
        $this->get('http://localhost/l/uji-masjid/kalender?bulan=bukan-bulan')
            ->assertOk()
            ->assertSee(now()->translatedFormat('F Y'));
    }

    public function test_kalender_selalu_berisi_kelipatan_tujuh_sel(): void
    {
        $response = $this->get('http://localhost/l/uji-masjid/kalender?bulan=2026-02')->assertOk();

        // Februari 2026 mulai hari Ahad dan 28 hari: pas empat pekan, tanpa tanggal bulan lain.
        $this->assertSame(28, substr_count($response->getContent(), 'role="gridcell"'));
    }

    private function loginSebagai(string $kode): void
    {
        $this->post("http://localhost/l/{$kode}/masuk", [
            'email' => 'ahmad@contoh.test',
            'password' => 'rahasia123',
        ])->assertRedirect();
    }
}
