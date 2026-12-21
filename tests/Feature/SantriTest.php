<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

class SantriTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-santri';

    private const LEMBAGA_TANPA_MODUL = 'uji-santri-nol';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'TPQ Uji Santri', 'modul' => ['B1', 'E1']]);
        $this->daftarLembaga(self::LEMBAGA_TANPA_MODUL, 'masjid', ['nama' => 'Masjid Tanpa Santri', 'modul' => ['B1'], 'email' => 'nol@contoh.test']);
        $this->masuk(self::LEMBAGA, 'ahmad@contoh.test');
    }

    public function test_halaman_santri_tidak_bisa_dibuka_bila_modul_tidak_aktif(): void
    {
        $this->masuk(self::LEMBAGA_TANPA_MODUL, 'nol@contoh.test');

        $this->get($this->url(self::LEMBAGA_TANPA_MODUL, 'santri'))->assertNotFound();
    }

    public function test_ketua_menambah_santri_dengan_kelas_wali_dan_foto(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Jilid 1', 'urutan' => 1])->assertRedirect();
        $kelas = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Jilid 1')->first());

        $this->post($this->url(self::LEMBAGA, 'santri'), [
            'nama' => 'Aisyah Putri',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2016-03-10',
            'kelas_id' => $kelas->id,
            'nama_wali' => 'Budi Santoso',
            'telp_wali' => '081234567890',
            'foto' => UploadedFile::fake()->image('foto.jpg', 300, 300),
        ])->assertRedirect();

        $santri = $this->dalamTenant(fn () => Santri::query()->where('nama', 'Aisyah Putri')->first());
        $this->assertNotNull($santri);
        $this->assertSame($kelas->id, $santri->kelas_id);
        $this->assertTrue($santri->aktif);
        $this->assertNotNull($santri->foto_path);

        $this->get($this->url(self::LEMBAGA, 'santri'))
            ->assertOk()
            ->assertSee('Aisyah Putri', false)
            ->assertSee('Budi Santoso', false)
            ->assertSee('081234567890', false);

        // Foto tidak tersedia tanpa login.
        $this->keluar();
        $this->get($this->url(self::LEMBAGA, 'santri/'.$santri->id.'/foto'))->assertRedirect();
        $this->masuk(self::LEMBAGA, 'ahmad@contoh.test');
        $this->get($this->url(self::LEMBAGA, 'santri/'.$santri->id.'/foto'))->assertOk();

        $this->dalamTenant(fn () => Storage::disk('local')->delete($santri->foto_path));
    }

    public function test_nama_dan_wali_wajib_diisi(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri'), ['nama' => '', 'nama_wali' => ''])
            ->assertSessionHasErrors(['nama', 'nama_wali']);
    }

    public function test_bendahara_hanya_melihat_tidak_bisa_menambah(): void
    {
        $this->buatPengguna(self::LEMBAGA, 'tpq@contoh.test', 'bendahara', ['santri']);
        $this->keluar();
        $this->masuk(self::LEMBAGA, 'tpq@contoh.test');

        $this->get($this->url(self::LEMBAGA, 'santri'))->assertOk();
        $this->post($this->url(self::LEMBAGA, 'santri'), ['nama' => 'Tidak boleh', 'nama_wali' => 'Wali'])
            ->assertForbidden();
    }

    public function test_santri_nonaktif_tidak_dihitung_dan_keluar_dari_rekap_infaq(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri'), ['nama' => 'Umar', 'nama_wali' => 'Hasan'])->assertRedirect();
        $id = $this->dalamTenant(fn () => Santri::query()->where('nama', 'Umar')->value('id'));

        $this->get($this->url(self::LEMBAGA, 'santri'))->assertSee('1 aktif', false);
        $this->get($this->url(self::LEMBAGA, 'santri/infaq'))->assertOk()->assertSee('Umar', false);

        $this->put($this->url(self::LEMBAGA, "santri/{$id}/status"))->assertRedirect();

        $this->get($this->url(self::LEMBAGA, 'santri'))->assertSee('0 aktif', false)->assertSee('Nonaktif', false);
        $this->get($this->url(self::LEMBAGA, 'santri/infaq'))->assertOk()->assertDontSee('Umar', false);
    }

    public function test_menu_santri_hanya_muncul_bila_modul_aktif(): void
    {
        $this->get($this->url(self::LEMBAGA, 'beranda'))->assertSee('Data santri', false);

        $this->masuk(self::LEMBAGA_TANPA_MODUL, 'nol@contoh.test');
        $this->get($this->url(self::LEMBAGA_TANPA_MODUL, 'beranda'))->assertDontSee('Data santri', false);
    }

    public function test_kelas_bisa_diubah_namanya_dan_urutannya(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Iqra 1', 'urutan' => 5])->assertRedirect();
        $id = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Iqra 1')->value('id'));

        $this->put($this->url(self::LEMBAGA, "santri/kelas/{$id}"), ['nama' => 'Iqra 2', 'urutan' => 7])->assertRedirect();

        $kelas = $this->dalamTenant(fn () => KelasSantri::find($id));
        $this->assertSame('Iqra 2', $kelas->nama);
        $this->assertSame(7, $kelas->urutan);
    }

    public function test_kelas_tidak_bisa_diubah_menjadi_nama_yang_sudah_ada(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Tahsin', 'urutan' => 1])->assertRedirect();
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Tajwid', 'urutan' => 2])->assertRedirect();
        $idTajwid = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Tajwid')->value('id'));

        $this->put($this->url(self::LEMBAGA, "santri/kelas/{$idTajwid}"), ['nama' => 'Tahsin', 'urutan' => 2])
            ->assertSessionHasErrors('nama');
    }

    public function test_kelas_kosong_bisa_dihapus(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Sementara', 'urutan' => 9])->assertRedirect();
        $id = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Sementara')->value('id'));

        $this->delete($this->url(self::LEMBAGA, "santri/kelas/{$id}"))->assertRedirect();

        $this->assertNull($this->dalamTenant(fn () => KelasSantri::find($id)));
    }

    public function test_kelas_yang_masih_dipakai_santri_tidak_bisa_dihapus(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Dipakai', 'urutan' => 3])->assertRedirect();
        $idKelas = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Dipakai')->value('id'));
        $this->post($this->url(self::LEMBAGA, 'santri'), ['nama' => 'Hamzah', 'nama_wali' => 'Ayah Hamzah', 'kelas_id' => $idKelas])
            ->assertRedirect();

        $this->delete($this->url(self::LEMBAGA, "santri/kelas/{$idKelas}"))->assertSessionHasErrors('kelas');

        $this->assertNotNull($this->dalamTenant(fn () => KelasSantri::find($idKelas)));
        $this->assertSame($idKelas, $this->dalamTenant(fn () => Santri::query()->where('nama', 'Hamzah')->value('kelas_id')));
    }

    public function test_bendahara_tidak_bisa_mengubah_atau_menghapus_kelas(): void
    {
        $this->post($this->url(self::LEMBAGA, 'santri/kelas'), ['nama' => 'Khusus', 'urutan' => 4])->assertRedirect();
        $id = $this->dalamTenant(fn () => KelasSantri::query()->where('nama', 'Khusus')->value('id'));

        $this->buatPengguna(self::LEMBAGA, 'tpq2@contoh.test', 'bendahara', ['santri']);
        $this->keluar();
        $this->masuk(self::LEMBAGA, 'tpq2@contoh.test');

        $this->put($this->url(self::LEMBAGA, "santri/kelas/{$id}"), ['nama' => 'Ganti', 'urutan' => 1])->assertForbidden();
        $this->delete($this->url(self::LEMBAGA, "santri/kelas/{$id}"))->assertForbidden();
    }

    private function buatPengguna(string $kode, string $email, string $peran, array $tab): void
    {
        $this->dalamTenant($kode, function () use ($email, $peran, $tab) {
            $u = User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123', 'tab_akses' => $tab]);
            $u->assignRole($peran);
        });
    }

    private function masuk(string $kode, string $email): void
    {
        $this->post($this->url($kode, 'masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function keluar(): void
    {
        $this->post($this->url(self::LEMBAGA, 'keluar'));
    }

    private function url(string $kode, string $jalur): string
    {
        return 'http://localhost/l/'.$kode.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(string|callable $kode, ?callable $fungsi = null): mixed
    {
        if (is_callable($kode)) {
            $fungsi = $kode;
            $kode = self::LEMBAGA;
        }

        tenancy()->initialize(Tenant::find($kode));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
