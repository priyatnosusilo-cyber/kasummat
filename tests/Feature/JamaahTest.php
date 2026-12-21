<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class JamaahTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-jamaah';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Jamaah', 'modul' => ['B1', 'B2', 'D1']]);
        $this->masuk('ahmad@contoh.test');
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1000000])->assertRedirect();
    }

    public function test_halaman_jamaah_bisa_dibuka_tanpa_login(): void
    {
        $this->keluar();

        $this->get($this->url('jamaah'))
            ->assertOk()
            ->assertSee('Masjid Uji Jamaah', false)
            ->assertSee('Pengumuman', false);
    }

    public function test_pengumuman_tampil_lalu_bisa_disembunyikan_dan_kedaluwarsa(): void
    {
        $this->post($this->url('pengumuman'), ['judul' => 'Kajian Ahad pagi', 'isi' => 'Pukul 06.00 di serambi.'])
            ->assertRedirect();

        $this->post($this->url('pengumuman'), [
            'judul' => 'Lama sekali',
            'isi' => 'Sudah lewat.',
            'tampil_mulai' => '2020-01-01',
            'tampil_sampai' => '2020-02-01',
        ])->assertRedirect();

        $this->keluar();
        $this->get($this->url('jamaah'))
            ->assertSee('Kajian Ahad pagi', false)
            ->assertDontSee('Lama sekali', false);

        $this->masuk('ahmad@contoh.test');
        $idPengumuman = $this->dalamTenant(fn () => \App\Models\Pengumuman::query()->where('judul', 'Kajian Ahad pagi')->value('id'));
        $this->put($this->url("pengumuman/{$idPengumuman}/status"))->assertRedirect();

        $this->keluar();
        $this->get($this->url('jamaah'))->assertDontSee('Kajian Ahad pagi', false);
    }

    public function test_laporan_hanya_untuk_bulan_yang_sudah_ditutup_dan_tanpa_nama_donatur(): void
    {
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2026-10-05',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 300000,
            'uraian' => 'Infaq dari Ahmad Rahasia',
        ])->assertRedirect();

        $this->keluar();
        $this->get($this->url('jamaah/laporan/2026-10'))->assertNotFound();

        $this->masuk('ahmad@contoh.test');
        $this->post($this->url('kas/tutup'), ['bulan' => '2026-10'])->assertRedirect();

        $this->keluar();
        $this->get($this->url('jamaah/laporan/2026-10'))
            ->assertOk()
            ->assertSee('Oktober 2026', false)
            ->assertSee('Rp 300.000', false)
            ->assertDontSee('Ahmad Rahasia', false);

        $this->get($this->url('jamaah'))->assertSee('Lihat laporan', false);
    }

    public function test_laporan_mengikuti_modul_b1(): void
    {
        $this->masuk('ahmad@contoh.test');
        $this->put($this->url('modul'), ['modul' => ['D1']])->assertSessionHasNoErrors();

        $this->keluar();
        $this->get($this->url('jamaah/laporan/2026-10'))->assertNotFound();
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('Laporan kas', false);
    }

    public function test_petugas_kas_tidak_bisa_menulis_pengumuman(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));

        $this->keluar();
        $this->masuk('pk@contoh.test');

        $this->post($this->url('pengumuman'), ['judul' => 'Coba', 'isi' => 'Coba'])->assertForbidden();
        $this->get($this->url('pengumuman'))->assertForbidden();
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    private function masuk(string $email): void
    {
        $this->post($this->url('masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function keluar(): void
    {
        $this->post($this->url('keluar'));
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id'));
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
