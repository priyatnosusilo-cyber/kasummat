<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class AksesTabTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-tab';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Tab', 'modul' => ['B1', 'B2', 'D1', 'B3', 'B4', 'C1', 'A1']]);
        $this->masuk('ahmad@contoh.test');
    }

    public function test_ketua_bisa_membuka_halaman_pengguna_dan_petugas_tidak(): void
    {
        $this->get($this->url('pengguna'))->assertOk()->assertSee('Pengguna dan akses', false);

        $this->buatPengguna('kas@contoh.test', 'petugas-kas', ['kas']);
        $this->keluar();
        $this->masuk('kas@contoh.test');

        $this->get($this->url('pengguna'))->assertForbidden();
    }

    public function test_pengguna_hanya_bisa_membuka_tab_yang_dicentang(): void
    {
        $this->buatPengguna('qurban@contoh.test', 'bendahara', ['qurban']);
        $this->keluar();
        $this->masuk('qurban@contoh.test');

        $this->get($this->url('qurban'))->assertOk();
        $this->get($this->url('kas'))->assertForbidden();
        $this->get($this->url('takmir'))->assertForbidden();
    }

    public function test_tab_bawaan_peran_dipakai_bila_tidak_dicentang(): void
    {
        $this->post($this->url('pengguna'), [
            'nama' => 'Sekretaris Baru',
            'email' => 'sek@contoh.test',
            'password' => 'rahasia123',
            'peran' => 'sekretaris',
        ])->assertRedirect();

        $this->keluar();
        $this->masuk('sek@contoh.test');

        $this->get($this->url('takmir'))->assertOk();
        $this->get($this->url('kas'))->assertForbidden();
    }

    public function test_ketua_tidak_bisa_menurunkan_perannya_sendiri(): void
    {
        $idKetua = $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->value('id'));

        $this->put($this->url("pengguna/{$idKetua}"), ['peran' => 'bendahara', 'tabs' => ['kas']])
            ->assertSessionHasErrors('peran');
    }

    public function test_pengguna_tanpa_catatan_bisa_dihapus_dan_yang_sudah_mencatat_tidak(): void
    {
        $this->buatPengguna('kosong@contoh.test', 'sekretaris', ['agenda']);
        $idKosong = $this->dalamTenant(fn () => User::query()->where('email', 'kosong@contoh.test')->value('id'));

        $this->get($this->url('pengguna'))->assertOk()->assertSee('Hapus akun');

        $this->delete($this->url('pengguna/'.$idKosong))->assertSessionHasNoErrors();
        $this->assertNull($this->dalamTenant(fn () => User::query()->where('email', 'kosong@contoh.test')->first()));

        // Pengurus yang sudah mencatat kas hanya boleh dinonaktifkan, supaya jejaknya tetap bisa ditelusuri.
        $this->buatPengguna('pencatat@contoh.test', 'bendahara', ['kas']);
        $idPencatat = $this->dalamTenant(fn () => User::query()->where('email', 'pencatat@contoh.test')->value('id'));
        $this->dalamTenant(function () use ($idPencatat) {
            \App\Models\AuditLog::catat($idPencatat, 'tambah', 'transaksi_kas', null, null);
        });

        $this->delete($this->url('pengguna/'.$idPencatat))->assertSessionHasErrors('hapus');
        $this->assertNotNull($this->dalamTenant(fn () => User::query()->find($idPencatat)));
    }

    public function test_ketua_satu_satunya_dan_akun_sendiri_tidak_bisa_dihapus(): void
    {
        $idKetua = $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->value('id'));

        $this->delete($this->url('pengguna/'.$idKetua))->assertSessionHasErrors('hapus');
        $this->assertNotNull($this->dalamTenant(fn () => User::query()->find($idKetua)));
    }

    private function buatPengguna(string $email, string $peran, array $tab): void
    {
        $this->dalamTenant(function () use ($email, $peran, $tab) {
            $u = User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123', 'tab_akses' => $tab]);
            $u->assignRole($peran);
        });
    }

    private function masuk(string $email): void
    {
        $this->post($this->url('masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function keluar(): void
    {
        $this->post($this->url('keluar'));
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
