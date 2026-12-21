<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AbsenGuru;
use App\Models\Guru;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PengaturanLembaga;
use Carbon\Carbon;
use Tests\TenantTestCase;

/** Data guru TPQ, absen datang oleh pengurus, dan absen dari HP bersama lewat tautan. */
class GuruAbsenTest extends TenantTestCase
{
    private const KODE = 'uji-guru';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-03-10 15:42:00');
        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'TPQ Uji Guru', 'modul' => ['B1', 'E1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('santri/guru'), ['nama' => 'Bu Siti'])->assertSessionHasNoErrors();
        $this->post($this->url('santri/guru'), ['nama' => 'Pak Ahmad'])->assertSessionHasNoErrors();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guru_absen_sendiri_dari_hp_bersama_tanpa_login(): void
    {
        $token = $this->tautan();
        $siti = $this->guru('Bu Siti');
        $this->post($this->url('keluar'));

        $this->get($this->url('absen-guru/'.$token))->assertOk()
            ->assertSee('Bu Siti')->assertSee('Pak Ahmad')->assertDontSee('Beranda pengurus')->assertDontSee('Buku kas');
        $this->post($this->url('absen-guru/'.$token.'/'.$siti))->assertRedirect();

        Carbon::setTestNow('2026-03-10 17:00:00');
        $this->post($this->url('absen-guru/'.$token.'/'.$siti))->assertRedirect();

        $catatan = $this->dalamTenant(fn () => AbsenGuru::query()->get());
        $this->assertCount(1, $catatan);
        $this->assertSame(['hadir', '15:42', 'tautan'], [$catatan[0]->status, $catatan[0]->jamPendek(), $catatan[0]->sumber]);
        $this->get($this->url('absen-guru/'.$token))->assertSee('15:42');
    }

    public function test_tautan_salah_atau_dimatikan_tidak_bisa_dipakai(): void
    {
        $token = $this->tautan();
        $this->get($this->url('absen-guru/salah'))->assertNotFound();

        $this->delete($this->url('santri/guru/tautan'))->assertSessionHasNoErrors();
        $this->get($this->url('absen-guru/'.$token))->assertNotFound();
        $this->post($this->url('absen-guru/'.$token.'/'.$this->guru('Bu Siti')))->assertNotFound();
        $this->assertSame(0, $this->dalamTenant(fn () => AbsenGuru::query()->count()));
    }

    public function test_pengurus_mengisi_izin_tanpa_menimpa_absen_dari_hp_bersama(): void
    {
        $token = $this->tautan();
        [$siti, $ahmad] = [$this->guru('Bu Siti'), $this->guru('Pak Ahmad')];
        // Halaman pengurus dibuka saat keduanya belum absen, lalu Bu Siti absen sebelum disimpan.
        $this->post($this->url('absen-guru/'.$token.'/'.$siti))->assertRedirect();
        $this->post($this->url('santri/guru/absen'), [
            'tanggal' => '2026-03-10',
            'status' => [$siti => '', $ahmad => 'izin'],
            'jam' => [$siti => '', $ahmad => ''],
            'lama' => [$siti => '|', $ahmad => '|'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['hadir', 'izin'], $this->dalamTenant(fn () => AbsenGuru::query()->orderBy('guru_id')->pluck('status')->all()));
        $this->get($this->url('santri/guru/rekap?bulan=2026-03'))->assertOk()->assertSee('15:42')->assertSee('Pak Ahmad');
        $this->delete($this->url('santri/guru/'.$siti))->assertSessionHasErrors('guru');
        $this->get($this->url('santri/guru'))->assertOk()->assertSee('1 hadir dari 2 guru');
    }

    public function test_peran_lain_tidak_bisa_mengubah(): void
    {
        $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']));
        // Dalam tes, objek pengguna dari permintaan sebelumnya masih menyimpan peran lama.
        $this->app['auth']->forgetGuards();

        $this->post($this->url('santri/guru'), ['nama' => 'Orang Baru'])->assertForbidden();
        $this->post($this->url('santri/guru/tautan'))->assertForbidden();
    }

    private function tautan(): string
    {
        $this->post($this->url('santri/guru/tautan'))->assertSessionHasNoErrors();

        return (string) $this->dalamTenant(fn () => PengaturanLembaga::get('absen_token'));
    }

    private function guru(string $nama): int
    {
        return (int) $this->dalamTenant(fn () => Guru::query()->where('nama', $nama)->value('id'));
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
