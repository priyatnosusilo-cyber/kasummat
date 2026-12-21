<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Tenant;
use Tests\TenantTestCase;

/** Filter buku kas per minggu (Senin–Minggu): isi, saldo awal dan akhir, serta ekspornya. */
class BukuKasMingguanTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-kas-minggu';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Minggu', 'modul' => ['B1']]);
        $this->masuk();

        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1000000])->assertRedirect();

        // Senin 4 Jan 2027 sampai Minggu 10 Jan 2027 adalah satu minggu. 3 Jan dan 11 Jan berada di luar minggu itu.
        $this->catat('masuk', '2027-01-03', 100000, 'Akhir pekan lalu');
        $this->catat('masuk', '2027-01-04', 500000, 'Infaq Senin ini');
        $this->catat('keluar', '2027-01-10', 200000, 'Beli sapu lidi');
        $this->catat('masuk', '2027-01-11', 700000, 'Infaq Senin depan');
    }

    public function test_minggu_hanya_memuat_transaksi_senin_sampai_minggu(): void
    {
        $this->get($this->url('kas?mode=minggu&minggu=2027-01-04'))
            ->assertOk()
            ->assertSee('Infaq Senin ini', false)
            ->assertSee('Beli sapu lidi', false)
            ->assertDontSee('Akhir pekan lalu', false)
            ->assertDontSee('Infaq Senin depan', false);
    }

    public function test_tanggal_di_tengah_minggu_memakai_senin_minggu_itu(): void
    {
        // Rabu 6 Jan 2027 ada di minggu yang sama dengan 4 Jan.
        $this->get($this->url('kas?mode=minggu&minggu=2027-01-06'))
            ->assertOk()
            ->assertSee('4 Jan – 10 Jan 2027', false)
            ->assertSee('Infaq Senin ini', false);
    }

    public function test_saldo_awal_dan_akhir_minggu_mengikuti_transaksi_sebelumnya(): void
    {
        // Saldo awal minggu = saldo awal akun 1.000.000 + masuk 3 Jan (100.000) = 1.100.000.
        // Saldo akhir = 1.100.000 + 500.000 − 200.000 = 1.400.000.
        $this->get($this->url('kas?mode=minggu&minggu=2027-01-04'))
            ->assertOk()
            ->assertSee('Rp 1.100.000', false)
            ->assertSee('Rp 1.400.000', false);
    }

    public function test_minggu_yang_kosong_tetap_tampil_dengan_saldo_terbawa(): void
    {
        $this->get($this->url('kas?mode=minggu&minggu=2027-02-01'))
            ->assertOk()
            ->assertSee('Belum ada transaksi di minggu ini', false)
            // 1.000.000 + 100.000 + 500.000 − 200.000 + 700.000 = 2.100.000, terbawa ke minggu kosong ini.
            ->assertSee('Rp 2.100.000', false);
    }

    public function test_tanggal_tidak_valid_jatuh_ke_minggu_ini(): void
    {
        $this->get($this->url('kas?mode=minggu&minggu=bukan-tanggal'))
            ->assertOk()
            ->assertSee('Kas masuk minggu ini', false);
    }

    public function test_mode_bulan_tetap_seperti_semula(): void
    {
        $this->get($this->url('kas?bulan=2027-01'))
            ->assertOk()
            ->assertSee('Januari 2027', false)
            ->assertSee('Infaq Senin depan', false)
            ->assertSee('Akhir pekan lalu', false);
    }

    public function test_ekspor_minggu_memakai_nama_berkas_mingguan(): void
    {
        $this->get($this->url('kas/ekspor/xlsx?mode=minggu&minggu=2027-01-04'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="buku-kas-minggu-2027-01-04.xlsx"');

        $this->get($this->url('kas/ekspor/pdf?mode=minggu&minggu=2027-01-04'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="buku-kas-minggu-2027-01-04.pdf"');
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    private function masuk(): void
    {
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    private function catat(string $jenis, string $tanggal, int $jumlah, string $uraian): void
    {
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => $tanggal,
            'akun_id' => $this->akunId(),
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'uraian' => $uraian,
        ])->assertRedirect();
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => AkunKas::query()->value('id'));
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
