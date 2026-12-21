<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Proyek;
use App\Models\Tenant;
use Tests\TenantTestCase;

class BerandaTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-beranda';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Beranda', 'modul' => ['B1', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1000000])->assertRedirect();
    }

    public function test_beranda_menampilkan_catatan_pengumuman_zakat_dan_proyek_lewat_anggaran(): void
    {
        $this->post($this->url('pengumuman'), ['judul' => 'Kajian Ahad pagi', 'isi' => 'Pukul 06.00.'])->assertRedirect();

        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Pak Hasan', 'jumlah_jiwa' => 1, 'nilai' => 60000,
        ])->assertRedirect();

        $this->post($this->url('proyek'), ['nama' => 'Pagar masjid', 'tipe' => 'umum', 'anggaran' => 100000]);
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        // Belanja melebihi dana kini ditolak aplikasi; data lama seperti ini tetap harus diberi peringatan.
        $this->dalamTenant(fn () => \App\Models\TransaksiKas::create([
            'tanggal' => now()->toDateString(),
            'akun_id' => AkunKas::query()->value('id'),
            'proyek_id' => $proyek, 'jenis' => 'keluar', 'jumlah' => 150000, 'uraian' => 'Besi pagar',
        ]));

        $this->get($this->url('beranda'))
            ->assertOk()
            ->assertSee('Perlu perhatian', false)
            ->assertDontSee('Dana per proyek', false)      // rincian proyek ada di menu Proyek, bukan di beranda
            ->assertDontSee('pengumuman tampil', false)
            ->assertSee('Saldo zakat fitrah Rp 60.000 belum disetor', false)
            ->assertSee('Proyek Pagar masjid sudah belanja melebihi dana yang masuk', false)
            ->assertDontSee('Saldo zakat fitrah</div>', false);
    }

    public function test_beranda_sederhana_hanya_pintasan_penting_tanpa_menu_semua_tab(): void
    {
        $html = $this->get($this->url('beranda'))->assertOk()->getContent();
        $isi = substr($html, (int) strpos($html, 'id="isi"'));

        // Pintasan harian untuk ketua: kas masuk, kas keluar; kuitansi tidak ada karena modul B2 mati.
        $this->assertStringContainsString('Catat kas masuk', $isi);
        $this->assertStringContainsString('Catat kas keluar', $isi);
        $this->assertStringNotContainsString('Buat kuitansi', $isi);

        // Menu semua tab tidak diulang di beranda (sudah ada di menu samping).
        $this->assertStringNotContainsString('Sesuai modul dan akses Anda', $isi);
        $this->assertStringNotContainsString('>Tabungan qurban</a>', $isi);
        $this->assertStringNotContainsString('>Data santri dan guru</a>', $isi);
    }

    public function test_beranda_menampilkan_ringkasan_jadwal_ibadah_bila_modul_aktif(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B3', 'B4', 'A1']])->assertRedirect();

        $this->get($this->url('beranda'))
            ->assertOk()
            ->assertSee('Jadwal ibadah pekan ini', false)
            ->assertSee('4 belum diisi', false)
            ->assertSee('Imam sholat', false);
    }

    public function test_beranda_memuat_kartu_dan_catatan_utang_talangan_yang_sama_dengan_ringkasan_dana(): void
    {
        $this->dalamTenant(function (): void {
            $akun = \App\Models\AkunKas::query()->firstOrFail();
            app(\App\Services\PinjamanService::class)->catat([
                'jenis' => 'talangan', 'nama' => 'Hamba Allah', 'tanggal' => now()->toDateString(), 'jumlah' => 3_000_000,
                'akun_id' => $akun->id, 'unit_id' => null, 'catatan' => null,
            ], null);
            // Uang talangan sudah dipakai, jadi kas kembali ke saldo semula sementara utang tetap.
            app(\App\Services\KasService::class)->catat([
                'tanggal' => now()->toDateString(), 'akun_id' => $akun->id, 'jenis' => 'keluar', 'jumlah' => 3_000_000, 'uraian' => 'Dipakai belanja',
            ], null);
        });

        $beranda = $this->get($this->url('beranda'))->assertOk();
        $beranda->assertSeeInOrder(['Total dana', 'Kas umum', 'Dana bebas', 'Utang talangan', 'Kas neto', 'Tabungan qurban'], false);
        $beranda->assertSee('Utang talangan Rp 3.000.000 belum dikembalikan; dana saat ini belum cukup menutupnya (kurang Rp 2.000.000).', false);
        $beranda->assertSee('Lihat pinjaman', false);
        $beranda->assertSee('−Rp 2.000.000', false)->assertSee('Total dana belum cukup menutup utang', false);

        // Angka kartu sama dengan Ringkasan dana.
        $ringkasan = $this->get($this->url('keuangan'))->assertOk()->getContent();
        foreach (['Rp 1.000.000', 'Rp 3.000.000'] as $angka) {
            $this->assertStringContainsString($angka, $ringkasan);
            $this->assertStringContainsString($angka, $beranda->getContent());
        }
    }

    public function test_beranda_tanpa_utang_tidak_menampilkan_kartu_dan_catatan_talangan(): void
    {
        $beranda = $this->get($this->url('beranda'))->assertOk();

        $beranda->assertSee('Dana bebas', false)->assertDontSee('Utang talangan', false)->assertDontSee('Kas neto', false);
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
