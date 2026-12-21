<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Tenant;
use App\Models\TransaksiBatal;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\KasService;
use Carbon\Carbon;
use Tests\TenantTestCase;

/** Ketua membatalkan transaksi kas yang salah catat; jejaknya tetap ada. */
class BatalKasTest extends TenantTestCase
{
    private const KODE = 'uji-batal';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-03-10 10:00:00');
        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Batal', 'modul' => ['B1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_ketua_membatalkan_transaksi_ganda(): void
    {
        $id = $this->catat('Infaq kotak amal', 150000);
        $this->catat('Infaq kotak amal', 150000);

        $this->delete($this->url('kas/transaksi/'.$id), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->delete($this->url('kas/transaksi/'.$id), ['alasan' => 'Tercatat dua kali'])->assertSessionHasNoErrors();

        $this->assertSame(150000, (int) $this->dalamTenant(fn () => TransaksiKas::query()->sum('jumlah')));
        $batal = $this->dalamTenant(fn () => TransaksiBatal::query()->get());
        $this->assertCount(1, $batal);
        $this->assertSame(['Tercatat dua kali', 150000, $id], [$batal[0]->alasan, $batal[0]->jumlah, (int) $batal[0]->transaksi_id]);
        $this->get($this->url('kas?bulan=2026-03'))->assertOk()->assertSee('Dibatalkan')->assertSee('Tercatat dua kali')->assertSee('Batalkan');
    }

    public function test_bulan_ditutup_dan_peran_lain_ditolak(): void
    {
        $id = $this->catat('Infaq lama', 50000);
        // Hanya bulan yang sudah lewat yang bisa ditutup.
        Carbon::setTestNow('2026-04-02 10:00:00');
        $this->post($this->url('kas/tutup'), ['bulan' => '2026-03'])->assertSessionHasNoErrors();
        $this->delete($this->url('kas/transaksi/'.$id), ['alasan' => 'Salah'])->assertSessionHasErrors();

        $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']));
        // Dalam tes, objek pengguna dari permintaan sebelumnya masih menyimpan peran lama.
        $this->app['auth']->forgetGuards();
        $this->delete($this->url('kas/transaksi/'.$id), ['alasan' => 'Salah'])->assertForbidden();
        $this->assertSame(1, $this->dalamTenant(fn () => TransaksiKas::query()->count()));
    }

    private function catat(string $uraian, int $jumlah): int
    {
        return $this->dalamTenant(function () use ($uraian, $jumlah) {
            $akun = AkunKas::query()->firstOrCreate(['nama' => 'Kas tunai'], ['saldo_awal' => 0]);

            return app(KasService::class)->catat(['tanggal' => '2026-03-09', 'akun_id' => $akun->id, 'jenis' => 'masuk', 'jumlah' => $jumlah, 'uraian' => $uraian], null)->id;
        });
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::KODE.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::KODE));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
