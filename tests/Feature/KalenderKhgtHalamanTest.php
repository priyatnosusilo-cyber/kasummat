<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TenantTestCase;

class KalenderKhgtHalamanTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('uji-kalender', 'masjid', ['nama' => 'Masjid Uji Kalender']);
    }

    public function test_kalender_menampilkan_tanggal_hijriah_dan_pasaran(): void
    {
        $this->get('http://localhost/l/uji-kalender/kalender?bulan=2026-12')
            ->assertOk()
            ->assertSee('kal-judul-h', false)
            ->assertSee('Jumadilakhir – Rajab ١٤٤٨', false)
            ->assertSee('kal-h', false)
            ->assertSee('Rajab', false)
            ->assertSee('Pon', false);
    }

    public function test_filter_hijriah_membuka_bulan_masehi_tempat_awal_bulan_hijriah_jatuh(): void
    {
        $this->get('http://localhost/l/uji-kalender/kalender?hijri=1448-9')
            ->assertOk()
            ->assertSee('Kalender Februari 2027', false)
            ->assertSee('value="1448-9" selected', false);
    }

    public function test_bulan_di_luar_tabel_diberi_catatan_taksiran(): void
    {
        $this->get('http://localhost/l/uji-kalender/kalender?bulan=2033-01')
            ->assertOk()
            ->assertSee('Jangan dipakai untuk penetapan ibadah', false);
    }

    public function test_halaman_tentang_khgt_memuat_penjelasan_resmi_muhammadiyah_dengan_sumber(): void
    {
        $this->get('http://localhost/l/uji-kalender/kalender/tentang-khgt')
            ->assertOk()
            ->assertSee('Tentang KHGT', false)
            ->assertSee('Penjelasan resmi Muhammadiyah', false)
            ->assertSee('https://khgt.muhammadiyah.or.id/', false)
            ->assertDontSee('Pasaran Jawa', false);
    }

    public function test_lembaga_kemenag_diberi_catatan_bahwa_data_pemerintah_belum_tersedia(): void
    {
        $this->daftarLembaga('uji-kemenag', 'masjid', [
            'nama' => 'Masjid Uji Kemenag',
            'email' => 'kemenag@contoh.test',
            'sistem_hijriah' => 'kemenag',
        ]);

        $this->get('http://localhost/l/uji-kemenag/kalender?bulan=2026-12')
            ->assertOk()
            ->assertSee('Kalender pemerintah belum tersedia', false);
    }
}
