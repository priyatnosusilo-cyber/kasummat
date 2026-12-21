<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class DanaBebasProyekTest extends TenantTestCase
{
    private const L = 'uji-dana-bebas';

    private const CATATAN = 'dana bebas yang akan dipakai proyek harus dipindahkan dulu lewat Pindah dana (khusus ketua).';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::L, 'masjid', ['nama' => 'Masjid Uji Dana Bebas', 'modul' => ['B1', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 5_000_000])->assertRedirect();
        $this->post($this->url('proyek'), ['nama' => 'Pembangunan Gedung', 'tipe' => 'umum', 'anggaran' => 10_000_000]);
    }

    public function test_catatan_tampil_di_form_kas_keluar_ringkasan_proyek_dan_pindah_dana_tapi_tidak_di_kas_masuk(): void
    {
        $this->get($this->url('kas/transaksi/baru?jenis=keluar'))->assertOk()->assertSee(self::CATATAN, false);
        $this->get($this->url('kas/transaksi/baru?jenis=masuk'))->assertOk()->assertDontSee(self::CATATAN, false);
        $this->get($this->url('keuangan'))->assertOk()->assertSee(self::CATATAN, false);
        $this->get($this->url('proyek'))->assertOk()->assertSee(self::CATATAN, false);
        $this->get($this->url('kas/pindah'))->assertOk()->assertSee(self::CATATAN, false);
    }

    public function test_pengeluaran_proyek_yang_kurang_ditolak_dengan_petunjuk_dan_tombol_untuk_ketua(): void
    {
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $respons = $this->from($this->url('kas/transaksi/baru?jenis=keluar'))->followingRedirects()
            ->post($this->url('kas/transaksi'), [
                'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'keluar', 'jumlah' => 400_000, 'uraian' => 'Bayar tukang', 'proyek_id' => $proyek,
            ]);

        $respons->assertSee('Pindah dana (khusus ketua)', false);
        $respons->assertSee('Pindahkan Rp 400.000 dari dana bebas', false);
        $respons->assertSee('ke=p%3A'.$proyek.'&amp;jumlah=400000', false);
        $this->assertSame(0, $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->where('jenis', 'keluar')->count()));
    }

    public function test_bendahara_diminta_menghubungi_ketua_tanpa_tombol_pindah(): void
    {
        $proyek = $this->dalamTenant(function () {
            $u = User::create(['name' => 'Bendahara Uji', 'email' => 'bendahara@contoh.test', 'password' => 'rahasia123', 'tab_akses' => null]);
            $u->assignRole('bendahara');

            return Proyek::query()->value('id');
        });
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'bendahara@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $respons = $this->from($this->url('kas/transaksi/baru?jenis=keluar'))->followingRedirects()
            ->post($this->url('kas/transaksi'), [
                'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'keluar', 'jumlah' => 400_000, 'uraian' => 'Bayar tukang', 'proyek_id' => $proyek,
            ]);

        $respons->assertSee('Minta ketua memindahkan dana dari dana bebas dulu.', false);
        $respons->assertDontSee('dari dana bebas</a>', false);
    }

    public function test_form_pindah_dana_terisi_dari_tautan(): void
    {
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $html = $this->get($this->url('kas/pindah?ke=p:'.$proyek.'&jumlah=400000'))->assertOk()->getContent();

        $this->assertStringContainsString('value="400000"', $html);
        $this->assertMatchesRegularExpression('/<option value="p:'.$proyek.'"\s+selected>/', $html);
    }

    public function test_setelah_dipindahkan_pengeluaran_proyek_berhasil(): void
    {
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url('kas/pindah'), [
            'dari' => 'umum', 'ke' => 'p:'.$proyek, 'jumlah' => 400_000, 'tanggal' => now()->toDateString(), 'alasan' => 'Dana bebas untuk gedung',
        ])->assertRedirect();
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akunId(), 'jenis' => 'keluar', 'jumlah' => 400_000, 'uraian' => 'Bayar tukang', 'proyek_id' => $proyek,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function akunId(): int
    {
        return (int) $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id'));
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::L.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::L));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
