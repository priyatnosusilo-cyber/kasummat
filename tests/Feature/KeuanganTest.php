<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class KeuanganTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-keuangan';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Keuangan', 'modul' => ['B1', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 5000000])->assertRedirect();
    }

    public function test_total_dana_hanya_dari_akun_dan_zakat_tidak_ikut(): void
    {
        $akun = $this->akunId();

        $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $akun, 'jenis' => 'masuk', 'jumlah' => 1000000, 'uraian' => 'Infaq jumat',
        ])->assertRedirect();
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $akun, 'jenis' => 'keluar', 'jumlah' => 200000, 'uraian' => 'Listrik',
        ])->assertRedirect();

        // Setoran qurban masuk ke akun, tetapi tercatat sebagai titipan sehingga tidak menambah kas umum.
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => 3500000])->assertRedirect();
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url("qurban/{$penabung}/setor"), [
            'tanggal' => now()->toDateString(), 'akun_id' => $akun, 'nilai' => 500000,
        ])->assertSessionHasNoErrors();

        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Pak Hasan', 'jumlah_jiwa' => 1, 'nilai' => 60000,
        ])->assertRedirect();

        $this->get($this->url('keuangan'))
            ->assertOk()
            ->assertSee('Ringkasan dana', false)
            ->assertSee('Rp 6.300.000', false)   // total dana = jumlah seluruh akun
            ->assertSee('Rp 5.800.000', false)   // kas umum: jumlah akun dikurangi titipan 500.000
            ->assertSee('Rp 500.000', false)     // tabungan qurban
            ->assertDontSee('Rp 6.360.000', false) // zakat tidak ikut dihitung
            ->assertDontSee('Buku terpisah', false); // kartu zakat lama tidak tampil lagi
    }

    public function test_dana_per_proyek_menampilkan_saldo_dan_sisa_anggaran(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi serambi', 'tipe' => 'umum', 'anggaran' => 2000000]);
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'masuk', 'jumlah' => 800000, 'uraian' => 'Donatur serambi',
        ])->assertRedirect();
        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'keluar', 'jumlah' => 300000, 'uraian' => 'Semen',
        ])->assertRedirect();

        $this->get($this->url('keuangan'))
            ->assertOk()
            ->assertSee('Dana per proyek', false)
            ->assertSee('Renovasi serambi', false)
            ->assertSee('Rp 500.000', false)     // saldo dana proyek: masuk 800.000 - keluar 300.000
            ->assertSee('Rp 1.200.000', false);  // sisa target: 2.000.000 - dana masuk 800.000
    }

    public function test_pengguna_tanpa_tab_keuangan_tidak_bisa_membukanya(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));

        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->get($this->url('keuangan'))->assertForbidden();
    }

    public function test_transaksi_kas_bisa_dicatat_untuk_proyek_dari_form(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Pagar masjid', 'tipe' => 'umum', 'anggaran' => 1000000]);
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        // Form mengirim proyek_id sebagai string; tidak boleh menghasilkan error 500.
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'masuk',
            'jumlah' => 250000, 'uraian' => 'Donasi pagar', 'proyek_id' => (string) $proyek,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals($proyek, $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->value('proyek_id')));
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => AkunKas::query()->value('id'));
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
