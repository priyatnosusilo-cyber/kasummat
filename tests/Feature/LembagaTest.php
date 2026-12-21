<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TenantTestCase;
use ZipArchive;

class LembagaTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-data';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Data', 'modul' => ['B1', 'B2', 'D1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0])->assertRedirect();
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2026-10-05',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'masuk',
            'jumlah' => 150000,
            'uraian' => 'Infaq uji',
        ])->assertRedirect();
    }

    public function test_ekspor_semua_data_menghasilkan_zip_dengan_isi_lengkap(): void
    {
        $respons = $this->get($this->url('lembaga/ekspor'))->assertOk();
        $respons->assertHeader('Content-Type', 'application/zip');

        $berkas = tempnam(sys_get_temp_dir(), 'uji-ekspor').'.zip';
        file_put_contents($berkas, $respons->streamedContent() ?: $respons->getContent());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($berkas) === true);

        $nama = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama[] = $zip->getNameIndex($i);
        }
        $zip->close();
        @unlink($berkas);

        $this->assertContains('buku-data.xlsx', $nama);
        $this->assertContains('BACA-SAYA.txt', $nama);
        $this->assertContains('laporan-kas/2026-10.pdf', $nama);
    }

    public function test_petugas_kas_tidak_bisa_mengekspor_atau_menghapus_lembaga(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pk@contoh.test', 'password' => 'rahasia123']);

        $this->get($this->url('lembaga/ekspor'))->assertForbidden();
        $this->post($this->url('lembaga/hapus'), ['konfirmasi' => self::LEMBAGA])->assertForbidden();
    }

    public function test_ajukan_hapus_perlu_kode_lembaga_dan_bisa_dibatalkan(): void
    {
        $this->post($this->url('lembaga/hapus'), ['konfirmasi' => 'salah'])->assertSessionHasErrors('konfirmasi');
        $this->assertNull($this->dihapusPada());

        $this->post($this->url('lembaga/hapus'), ['konfirmasi' => self::LEMBAGA])->assertRedirect();
        $this->assertNotNull($this->dihapusPada());
        $this->assertTrue($this->dihapusPada()->greaterThan(now()->addDays(29)));

        $this->get($this->url('beranda'))->assertSee('dijadwalkan dihapus', false);

        $this->delete($this->url('lembaga/hapus'))->assertRedirect();
        $this->assertNull($this->dihapusPada());
    }

    public function test_perintah_terjadwal_menghapus_lembaga_yang_masa_tenggangnya_lewat(): void
    {
        $this->daftarLembaga('uji-kadaluarsa', 'masjid', ['nama' => 'Masjid Kadaluarsa', 'email' => 'kadaluarsa@contoh.test']);

        Tenant::find('uji-kadaluarsa')->update(['dihapus_pada' => now()->subDay()]);
        Tenant::find(self::LEMBAGA)->update(['dihapus_pada' => now()->addDays(10)]);

        Artisan::call('lembaga:hapus-kadaluarsa');

        $this->assertNull(Tenant::find('uji-kadaluarsa'), 'Lembaga yang masa tenggangnya lewat harus dihapus.');
        $this->assertNotNull(Tenant::find(self::LEMBAGA), 'Lembaga yang masih dalam tenggang tidak boleh dihapus.');
    }

    private function dihapusPada(): ?\Carbon\CarbonInterface
    {
        return Tenant::find(self::LEMBAGA)->dihapus_pada;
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
