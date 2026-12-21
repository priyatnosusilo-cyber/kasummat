<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\AturanHierarki;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TenantTestCase;

class PendaftaranLembagaTest extends TenantTestCase
{
    public function test_pendaftaran_dimulai_dari_langkah_akun(): void
    {
        $this->get('http://localhost/daftar')->assertRedirect('http://localhost/daftar/akun');

        $this->get('http://localhost/daftar/akun')
            ->assertOk()
            ->assertSee('Buat akun pendaftar')
            ->assertSee('Langkah', false);
    }

    public function test_langkah_lembaga_dan_modul_menolak_akses_tanpa_langkah_sebelumnya(): void
    {
        $this->get('http://localhost/daftar/lembaga')->assertRedirect('http://localhost/daftar/akun');
        $this->get('http://localhost/daftar/modul')->assertRedirect('http://localhost/daftar/lembaga');
    }

    public function test_kolom_alamat_web_dijelaskan_dan_terisi_dari_nama(): void
    {
        $this->langkahAkun();

        $this->get('http://localhost/daftar/lembaga')->assertOk()
            ->assertSee('Alamat web (link)')
            ->assertSee('data-slug-dari="nama"', false)
            ->assertSee('data-slug-pratinjau="kode"', false)
            ->assertSee('Ini bukan alamat rumah')
            ->assertSee('Alamat rumah / gedung');
    }

    public function test_pendaftaran_membuat_lembaga_dengan_database_domain_dan_ketua(): void
    {
        $lembaga = $this->daftarLembaga('alhuda', 'pcm');

        $this->assertSame('alhuda', $lembaga->id);
        $this->assertSame('pcm', $lembaga->tipe);
        $this->assertSame('khgt', $lembaga->sistem_hijriah);
        $this->assertSame('KLL Sukorejo', $lembaga->penyalur);
        $this->assertSame(['B1', 'B2', 'D1'], $lembaga->modul);

        $ada = DB::select('SELECT SCHEMA_NAME s FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [config('tenancy.database.prefix').'alhuda']);
        $this->assertCount(1, $ada, 'Database lembaga harus dibuat.');

        $this->assertSame(1, User::query()->where('email', 'ahmad@contoh.test')->count(), 'Akun pendaftar ada di pusat.');

        tenancy()->initialize($lembaga);
        try {
            $ketua = User::query()->where('email', 'ahmad@contoh.test')->first();
            $this->assertNotNull($ketua, 'Pengurus pertama ada di database lembaga.');
            $this->assertTrue($ketua->hasRole('ketua'));
            $this->assertTrue(Role::query()->where('name', 'bendahara')->exists());
        } finally {
            tenancy()->end();
        }
    }

    public function test_tiga_langkah_membuat_lembaga_dan_mengarahkan_ke_subdomain(): void
    {
        $this->langkahAkun();
        $this->langkahLembaga()->assertRedirect('http://localhost/daftar/modul');

        $this->langkahModul()->assertRedirect('http://localhost/l/alhuda/masuk?baru=1');

        $this->assertNotNull(Tenant::find('alhuda'));
    }

    public function test_kata_sandi_tidak_disimpan_sebagai_teks_biasa_di_sesi(): void
    {
        $this->langkahAkun();

        $this->assertNotSame('rahasia123', $this->sesiPendaftaran()['password'] ?? null);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::isHashed($this->sesiPendaftaran()['password'] ?? ''));
    }

    public function test_induk_boleh_dikosongkan_untuk_semua_tipe(): void
    {
        foreach (array_keys(\App\Support\Lembaga::TIPE) as $tipe) {
            $this->langkahAkun();
            $this->langkahLembaga(['kode' => 'tanpa-induk-'.str_replace('_', '-', $tipe), 'tipe' => $tipe, 'induk_id' => null])
                ->assertSessionHasNoErrors()
                ->assertRedirect('http://localhost/daftar/modul');
        }
    }

    public function test_induk_tidak_dibatasi_tipe(): void
    {
        $masjid = $this->daftarLembaga('masjid-kota', 'masjid', ['nama' => 'Masjid Kota', 'email' => 'x@contoh.test']);

        $this->langkahAkun();
        $this->langkahLembaga(['kode' => 'prm-kota', 'tipe' => 'prm', 'induk_id' => $masjid->id])
            ->assertSessionHasNoErrors();
    }

    public function test_yayasan_bisa_didaftarkan_dan_menjadi_pilihan_induk(): void
    {
        $this->langkahAkun();
        // Belum ada calon induk: kolom induk tidak ditampilkan.
        $this->get('http://localhost/daftar/lembaga')->assertOk()->assertSee('Yayasan')->assertDontSee('name="induk_id"', false);

        $yayasan = $this->daftarLembaga('yayasan-uji', 'yayasan', ['nama' => 'Yayasan Uji', 'email' => 'y@contoh.test']);
        $this->assertSame('yayasan', $yayasan->tipe);

        $this->langkahAkun();
        $this->get('http://localhost/daftar/lembaga')->assertOk()->assertSee('name="induk_id"', false)->assertSee('Yayasan Uji');
    }

    public function test_masjid_boleh_di_bawah_prm(): void
    {
        $pcm = $this->daftarLembaga('pcm-induk', 'pcm', ['email' => 'induk@contoh.test']);
        $prm = $this->daftarLembaga('prm-ranting', 'prm', ['nama' => 'PRM Ranting', 'induk_id' => $pcm->id, 'email' => 'prm1@contoh.test']);

        $masjid = $this->daftarLembaga('masjid-ranting', 'masjid', ['nama' => 'Masjid Ranting', 'induk_id' => $prm->id, 'email' => 'msj@contoh.test']);

        $this->assertSame($prm->id, $masjid->parent_id);
        $this->assertCount(1, $prm->fresh()->anak);
    }

    public function test_kode_terlarang_dan_format_salah_ditolak(): void
    {
        $this->langkahAkun();
        $this->langkahLembaga(['kode' => 'admin'])->assertSessionHasErrors('kode');
        $this->langkahLembaga(['kode' => 'Al Huda!'])->assertSessionHasErrors('kode');
    }

    public function test_modul_turunan_tanpa_syarat_ditolak(): void
    {
        $this->langkahAkun();
        $this->langkahLembaga();

        $this->langkahModul(['modul' => ['B2']])->assertSessionHasErrors('modul');
    }

    public function test_persetujuan_wajib(): void
    {
        $this->langkahAkun();
        $this->langkahLembaga();

        $this->langkahModul(['setuju' => null])->assertSessionHasErrors('setuju');
    }

    public function test_aturan_lingkaran_hierarki_terdeteksi(): void
    {
        $pcm = $this->daftarLembaga('pcm-a', 'pcm', ['email' => 'a@contoh.test']);
        $prm = $this->daftarLembaga('prm-b', 'prm', ['nama' => 'PRM B', 'induk_id' => $pcm->id, 'email' => 'b@contoh.test']);

        $this->assertTrue(AturanHierarki::membentukLingkaran($pcm->id, $prm->id), 'PCM di bawah PRM-nya sendiri membentuk lingkaran.');
        $this->assertFalse(AturanHierarki::membentukLingkaran($prm->id, $pcm->id));
    }

    private function langkahAkun(): TestResponse
    {
        return $this->post('http://localhost/daftar/akun', [
            'nama_pendaftar' => 'Ahmad Pengurus',
            'email' => 'ahmad@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);
    }

    /** @param  array<string, mixed>  $timpa */
    private function langkahLembaga(array $timpa = []): TestResponse
    {
        return $this->post('http://localhost/daftar/lembaga', array_merge([
            'nama' => 'Masjid Al Huda',
            'kode' => 'alhuda',
            'tipe' => 'pcm',
            'induk_id' => null,
            'ormas' => 'muhammadiyah',
            'sistem_hijriah' => 'khgt',
            'penyalur' => '',
        ], $timpa));
    }

    /** @param  array<string, mixed>  $timpa */
    private function langkahModul(array $timpa = []): TestResponse
    {
        $data = array_merge(['modul' => ['B1', 'B2', 'D1'], 'setuju' => '1'], $timpa);
        if ($data['setuju'] === null) {
            unset($data['setuju']);
        }

        return $this->post('http://localhost/daftar/modul', $data);
    }

    /** @return array<string, mixed> */
    private function sesiPendaftaran(): array
    {
        return session('pendaftaran', []);
    }
}
