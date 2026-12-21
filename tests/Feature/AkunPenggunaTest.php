<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TenantTestCase;

class AkunPenggunaTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-akun';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Akun', 'modul' => ['B1']]);
        $this->masuk('ahmad@contoh.test');
    }

    public function test_ketua_mengganti_kata_sandi_pengurus_lain(): void
    {
        $id = $this->buatPengguna('kas@contoh.test', 'petugas-kas');

        $this->put($this->url("pengguna/{$id}/kata-sandi"), ['password' => 'sandibaru99'])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $this->keluar();
        $this->post($this->url('masuk'), ['email' => 'kas@contoh.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->post($this->url('masuk'), ['email' => 'kas@contoh.test', 'password' => 'sandibaru99'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_kata_sandi_terlalu_pendek_ditolak(): void
    {
        $id = $this->buatPengguna('kas@contoh.test', 'petugas-kas');

        $this->put($this->url("pengguna/{$id}/kata-sandi"), ['password' => 'pendek'])->assertSessionHasErrors('password');
    }

    public function test_petugas_tidak_bisa_mengganti_kata_sandi_orang_lain(): void
    {
        $idKetua = $this->idPengguna('ahmad@contoh.test');
        $this->buatPengguna('kas@contoh.test', 'petugas-kas');
        $this->keluar();
        $this->masuk('kas@contoh.test');

        $this->put($this->url("pengguna/{$idKetua}/kata-sandi"), ['password' => 'sandibaru99'])->assertForbidden();
        $this->put($this->url("pengguna/{$idKetua}/status"), ['aksi' => 'nonaktifkan'])->assertForbidden();
    }

    public function test_kata_sandi_sendiri_tidak_lewat_jalur_ketua(): void
    {
        $idKetua = $this->idPengguna('ahmad@contoh.test');

        $this->put($this->url("pengguna/{$idKetua}/kata-sandi"), ['password' => 'sandibaru99'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('rahasia123', $this->dalamTenant(fn () => User::find($idKetua)->password)));
    }

    public function test_pengguna_mengganti_kata_sandi_sendiri_dengan_sandi_lama(): void
    {
        $this->get($this->url('akun/kata-sandi'))->assertOk()->assertSee('Ganti kata sandi', false);

        $this->put($this->url('akun/kata-sandi'), [
            'password_lama' => 'salah-salah',
            'password' => 'sandibaru99',
            'password_confirmation' => 'sandibaru99',
        ])->assertSessionHasErrors('password_lama');

        $this->put($this->url('akun/kata-sandi'), [
            'password_lama' => 'rahasia123',
            'password' => 'sandibaru99',
            'password_confirmation' => 'beda-sekali',
        ])->assertSessionHasErrors('password');

        $this->put($this->url('akun/kata-sandi'), [
            'password_lama' => 'rahasia123',
            'password' => 'sandibaru99',
            'password_confirmation' => 'sandibaru99',
        ])->assertSessionHasNoErrors()->assertSessionHas('ok');

        $this->keluar();
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'sandibaru99'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_peran_biasa_juga_bisa_ganti_kata_sandi_sendiri(): void
    {
        $this->buatPengguna('kas@contoh.test', 'petugas-kas');
        $this->keluar();
        $this->masuk('kas@contoh.test');

        $this->get($this->url('akun/kata-sandi'))->assertOk();
        $this->put($this->url('akun/kata-sandi'), [
            'password_lama' => 'rahasia123',
            'password' => 'sandibaru99',
            'password_confirmation' => 'sandibaru99',
        ])->assertSessionHas('ok');
    }

    public function test_pengguna_nonaktif_tidak_bisa_masuk_dan_bisa_diaktifkan_lagi(): void
    {
        $id = $this->buatPengguna('kas@contoh.test', 'petugas-kas');

        $this->put($this->url("pengguna/{$id}/status"), ['aksi' => 'nonaktifkan'])->assertSessionHas('ok');
        $this->assertNotNull($this->dalamTenant(fn () => User::find($id)->nonaktif_pada));
        $this->get($this->url('pengguna'))->assertOk()->assertSee('Nonaktif', false)->assertSee('Aktifkan kembali', false);

        $this->keluar();
        $this->post($this->url('masuk'), ['email' => 'kas@contoh.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->masuk('ahmad@contoh.test');
        $this->put($this->url("pengguna/{$id}/status"), ['aksi' => 'aktifkan'])->assertSessionHas('ok');
        $this->keluar();
        $this->post($this->url('masuk'), ['email' => 'kas@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_sesi_yang_masih_terbuka_ditutup_saat_dinonaktifkan(): void
    {
        $id = $this->buatPengguna('kas@contoh.test', 'petugas-kas');
        $this->keluar();
        $this->masuk('kas@contoh.test');
        $this->get($this->url('beranda'))->assertOk();

        $this->dalamTenant(fn () => User::find($id)->forceFill(['nonaktif_pada' => now()])->save());

        // Di tes, guard menyimpan pengguna lama antar-request; di server tiap request memuat ulang dari database.
        $this->app['auth']->forgetGuards();
        $this->get($this->url('beranda'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_ketua_tidak_bisa_menonaktifkan_akunnya_sendiri(): void
    {
        $idKetua = $this->idPengguna('ahmad@contoh.test');

        $this->put($this->url("pengguna/{$idKetua}/status"), ['aksi' => 'nonaktifkan'])->assertSessionHasErrors('aksi');
        $this->assertNull($this->dalamTenant(fn () => User::find($idKetua)->nonaktif_pada));
    }

    public function test_halaman_masuk_dan_pengguna_punya_tombol_tampilkan_kata_sandi(): void
    {
        $this->buatPengguna('kas@contoh.test', 'petugas-kas');
        // Tombol mata dipasang oleh app.js pada setiap kolom type=password; pastikan kolomnya ada di halaman.
        $this->get($this->url('akun/kata-sandi'))->assertSee('type="password"', false);
        $this->get($this->url('pengguna'))->assertSee('Reset kata sandi', false)->assertSee('Ganti kata sandi saya', false);
    }

    private function buatPengguna(string $email, string $peran): int
    {
        return $this->dalamTenant(function () use ($email, $peran) {
            $u = User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123', 'tab_akses' => ['kas']]);
            $u->assignRole($peran);

            return $u->id;
        });
    }

    private function idPengguna(string $email): int
    {
        return $this->dalamTenant(fn () => User::query()->where('email', $email)->value('id'));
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
