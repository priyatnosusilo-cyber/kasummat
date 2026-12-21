<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\Tenant;
use Tests\TenantTestCase;

class ProyekTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-proyek';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Proyek', 'modul' => ['B1', 'B2', 'D1', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0])->assertRedirect();
    }

    public function test_pencapaian_proyek_dihitung_dari_dana_masuk_dibagi_target(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Pagar serambi', 'tipe' => 'umum', 'anggaran' => 5000000])->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->first());

        $this->catat('masuk', 2000000, $proyek->id, 'Infaq pagar');
        $this->catat('keluar', 500000, $proyek->id, 'Beli besi');

        $this->get($this->url("proyek/{$proyek->id}"))
            ->assertOk()
            ->assertSee('40% pencapaian dari target', false)
            ->assertSee('Sisa target', false);
    }

    public function test_transaksi_proyek_membentuk_anggaran_dan_realisasi(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi atap', 'tipe' => 'umum', 'anggaran' => 5000000])->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->first());

        $this->catat('masuk', 2000000, $proyek->id, 'Infaq renovasi');
        $this->catat('keluar', 1500000, $proyek->id, 'Beli genteng');
        $this->catat('keluar', 100000, null, 'Kas umum, bukan proyek');

        $this->get($this->url("proyek/{$proyek->id}"))
            ->assertOk()
            ->assertSee('Infaq renovasi', false)
            ->assertSee('Rp 1.500.000', false)
            ->assertDontSee('Kas umum, bukan proyek', false);
    }

    public function test_proyek_ditutup_tidak_menerima_transaksi_baru(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Kegiatan Ramadan', 'tipe' => 'umum', 'anggaran' => 0])->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->first());

        $this->put($this->url("proyek/{$proyek->id}"), ['nama' => 'Kegiatan Ramadan', 'tipe' => 'umum', 'anggaran' => 0, 'status' => 'ditutup'])
            ->assertRedirect();

        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2027-01-10',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'masuk',
            'jumlah' => 1000,
            'uraian' => 'Terlambat',
            'proyek_id' => $proyek->id,
        ])->assertSessionHasErrors('proyek_id');
    }

    public function test_proyek_kurban_tanpa_transaksi_masuk_bisa_dibuka(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Kurban uji', 'tipe' => 'kurban', 'anggaran' => 25000000]);
        $id = $this->dalamTenant(fn () => Proyek::query()->value('id'));


        $this->get($this->url("proyek/{$id}"))->assertOk()->assertSee('Kurban uji', false);
    }

    public function test_transaksi_bisa_dicatat_langsung_dari_halaman_proyek(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi serambi', 'tipe' => 'umum', 'anggaran' => 2000000]);
        $id = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->danai($id);

        $this->post($this->url("proyek/{$id}/transaksi"), [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'keluar',
            'jumlah' => 350000,
            'uraian' => 'Beli semen',
        ])->assertRedirect();

        $this->get($this->url("proyek/{$id}"))->assertOk()->assertSee('Beli semen', false)->assertSee('Rp 350.000', false);
        $this->dalamTenant(fn () => $this->assertSame(2, \App\Models\TransaksiKas::query()->where('proyek_id', $id)->count()));
    }

    public function test_modul_proyek_mati_menyembunyikan_halaman(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1']])->assertSessionHasNoErrors();

        $this->get($this->url('proyek'))->assertNotFound();
    }

    public function test_pos_anggaran_menghitung_realisasi_per_pos(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Qurban 1448', 'tipe' => 'kurban', 'anggaran' => 10000000]);
        $id = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$id}/pos"), ['nama' => 'Hewan', 'anggaran' => 3000000])->assertSessionHasNoErrors();
        $this->post($this->url("proyek/{$id}/pos"), ['nama' => 'Distribusi', 'anggaran' => 1000000])->assertSessionHasNoErrors();
        $posHewan = $this->dalamTenant(fn () => \App\Models\PosAnggaran::query()->where('nama', 'Hewan')->value('id'));
        $this->danai($id);

        $this->post($this->url("proyek/{$id}/transaksi"), [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'keluar',
            'jumlah' => 1200000,
            'uraian' => 'Bayar sapi',
            'pos_id' => $posHewan,
        ])->assertRedirect();

        $this->get($this->url("proyek/{$id}"))
            ->assertOk()
            ->assertSee('Hewan', false)
            ->assertSee('Rp 1.800.000', false)
            ->assertSee('40% terpakai', false)
            ->assertSee('Pos: Hewan', false);
    }

    public function test_pos_dari_proyek_lain_ditolak_saat_mencatat_transaksi(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Proyek A', 'tipe' => 'umum', 'anggaran' => 0]);
        $this->post($this->url('proyek'), ['nama' => 'Proyek B', 'tipe' => 'umum', 'anggaran' => 0]);
        [$idA, $idB] = $this->dalamTenant(fn () => Proyek::query()->orderBy('id')->pluck('id')->all());

        $this->post($this->url("proyek/{$idA}/pos"), ['nama' => 'Konsumsi', 'anggaran' => 500000]);
        $posA = $this->dalamTenant(fn () => \App\Models\PosAnggaran::query()->value('id'));

        $this->post($this->url("proyek/{$idB}/transaksi"), [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'keluar',
            'jumlah' => 10000,
            'uraian' => 'Salah pos',
            'pos_id' => $posA,
        ])->assertSessionHasErrors('pos_id');
    }

    public function test_pos_yang_sudah_dipakai_tidak_bisa_dihapus(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Serambi', 'tipe' => 'umum', 'anggaran' => 0]);
        $id = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url("proyek/{$id}/pos"), ['nama' => 'Keramik', 'anggaran' => 0]);
        $pos = $this->dalamTenant(fn () => \App\Models\PosAnggaran::query()->value('id'));
        $this->danai($id);

        $this->post($this->url("proyek/{$id}/transaksi"), [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'keluar',
            'jumlah' => 50000,
            'uraian' => 'Beli keramik',
            'pos_id' => $pos,
        ])->assertRedirect();

        $this->delete($this->url("pos/{$pos}"))->assertSessionHasErrors('pos');
        $this->dalamTenant(fn () => $this->assertTrue(\App\Models\PosAnggaran::query()->whereKey($pos)->exists()));
    }

    public function test_pos_kosong_bisa_dihapus_dan_nama_ganda_ditolak(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Masjid kecil', 'tipe' => 'umum', 'anggaran' => 0]);
        $id = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$id}/pos"), ['nama' => 'Tukang', 'anggaran' => 100000])->assertSessionHasNoErrors();
        $this->post($this->url("proyek/{$id}/pos"), ['nama' => 'Tukang', 'anggaran' => 200000])->assertSessionHasErrors('nama');

        $pos = $this->dalamTenant(fn () => \App\Models\PosAnggaran::query()->value('id'));
        $this->delete($this->url("pos/{$pos}"))->assertSessionHasNoErrors();
        $this->dalamTenant(fn () => $this->assertFalse(\App\Models\PosAnggaran::query()->whereKey($pos)->exists()));
    }

    private function catat(string $jenis, int $jumlah, ?int $proyekId, string $uraian): void
    {
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => '2027-01-10',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'uraian' => $uraian,
            'proyek_id' => $proyekId,
        ])->assertRedirect();
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    /** Dana masuk ke proyek dulu: pengeluaran proyek kini tidak boleh melebihi dananya. */
    private function danai(int $id, int $jumlah = 5000000): void
    {
        $this->post($this->url("proyek/{$id}/transaksi"), [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id')),
            'jenis' => 'masuk', 'jumlah' => $jumlah, 'uraian' => 'Infaq proyek',
        ])->assertSessionHasNoErrors();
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
