<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TenantTestCase;

/** Level laporan untuk jamaah: ringkasan (bawaan), rincian transaksi, dan rincian + bukti. */
class LaporanJamaahRincianTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-rincian-jamaah';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Rincian', 'modul' => ['B1']]);
        $this->masuk('ahmad@contoh.test');
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1000000])->assertRedirect();
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2026-10-05',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 300000,
            'uraian' => 'Infaq jumat pertama',
        ])->assertRedirect();
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2026-10-12',
            'akun_id' => $this->akunId(),
            'jenis' => 'keluar',
            'jumlah' => 45000,
            'uraian' => 'Beli sapu lidi',
            'bukti' => UploadedFile::fake()->create('nota.pdf', 40, 'application/pdf'),
        ])->assertRedirect();
        $this->post($this->url('kas/tutup'), ['bulan' => '2026-10'])->assertRedirect();
        $this->keluar();
    }

    public function test_bawaannya_hanya_ringkasan(): void
    {
        $this->get($this->url('jamaah/laporan/2026-10'))
            ->assertOk()
            ->assertSee('Rp 1.255.000', false)
            ->assertDontSee('Infaq jumat pertama', false)
            ->assertDontSee('Rincian transaksi', false);
    }

    public function test_rincian_menampilkan_setiap_transaksi_dengan_saldo_berjalan(): void
    {
        $this->aturLevel('rincian');

        $this->get($this->url('jamaah/laporan/2026-10'))
            ->assertOk()
            ->assertSee('Rincian transaksi', false)
            ->assertSee('Infaq jumat pertama', false)
            ->assertSee('Beli sapu lidi', false)
            ->assertSee('Rp 1.300.000', false)
            ->assertSee('Rp 1.255.000', false)
            ->assertDontSee('Lihat bukti', false);
    }

    public function test_rincian_bukti_memberi_tautan_yang_hanya_terbuka_dengan_tanda_tangan(): void
    {
        $this->aturLevel('rincian_bukti');

        $html = $this->get($this->url('jamaah/laporan/2026-10'))
            ->assertOk()
            ->assertSee('Lihat bukti', false)
            ->getContent();

        $tautan = $this->tautanBukti($html);
        $this->assertStringContainsString('signature=', $tautan);

        $this->get($tautan)->assertOk();

        $tanpaTandaTangan = explode('?', $tautan)[0];
        $this->get($tanpaTandaTangan)->assertForbidden();
    }

    public function test_bukti_langsung_mati_begitu_level_diturunkan(): void
    {
        $this->aturLevel('rincian_bukti');
        $tautan = $this->tautanBukti($this->get($this->url('jamaah/laporan/2026-10'))->getContent());
        $this->assertNotSame('', $tautan);

        $this->aturLevel('rincian');

        $this->get($tautan)->assertNotFound();
        $this->get($this->url('jamaah/laporan/2026-10'))->assertDontSee('Lihat bukti', false);
    }

    public function test_bendahara_tidak_bisa_mengubah_level(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Bendahara', 'email' => 'bd@contoh.test', 'password' => 'rahasia123'])->assignRole('bendahara'));

        $this->masuk('bd@contoh.test');
        $this->post($this->url('lembaga/laporan-jamaah'), ['level' => 'rincian'])->assertForbidden();
    }

    public function test_level_yang_tidak_dikenal_ditolak(): void
    {
        $this->masuk('ahmad@contoh.test');
        $this->post($this->url('lembaga/laporan-jamaah'), ['level' => 'semua-data'])->assertSessionHasErrors('level');
    }

    private function aturLevel(string $level): void
    {
        $this->masuk('ahmad@contoh.test');
        $this->post($this->url('lembaga/laporan-jamaah'), ['level' => $level])->assertRedirect();
        $this->keluar();
    }

    /** Mengambil tautan bukti pertama dari HTML halaman laporan. */
    private function tautanBukti(string $html): string
    {
        preg_match('#href="([^"]*/bukti/[^"]*)"#', $html, $cocok);

        return html_entity_decode($cocok[1] ?? '');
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
