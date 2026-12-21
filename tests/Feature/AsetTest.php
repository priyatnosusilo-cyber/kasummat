<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\AsetBerkas;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/** Daftar aset: data dan surat, lokasi, foto serta dokumen, dan siapa yang boleh. */
class AsetTest extends TenantTestCase
{
    private const KODE = 'uji-aset';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Aset', 'modul' => ['B1', 'C3']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_mencatat_aset_dengan_foto_dan_dokumen(): void
    {
        $this->post($this->url('aset'), $this->isian())->assertSessionHasNoErrors()->assertRedirect();
        $id = $this->idAset();

        $this->get($this->url('aset/'.$id))->assertOk()->assertSee('AIW/12/2020')->assertSee('https://www.google.com/maps?q=-6.921,110.204', false);
        $this->get($this->url('aset?cari=AIW'))->assertOk()->assertSee('Tanah wakaf utara');
        $this->get($this->url('aset/ekspor'))->assertOk();

        $this->post($this->url('aset/'.$id.'/berkas'), [
            'foto' => [UploadedFile::fake()->image('tanah.jpg')],
            'dokumen' => [UploadedFile::fake()->create('sertifikat.pdf', 40, 'application/pdf')],
        ])->assertSessionHasNoErrors();
        $berkas = $this->dalamTenant(fn () => AsetBerkas::query()->orderBy('id')->get());
        $this->assertSame(['foto', 'dokumen'], $berkas->pluck('tipe')->all());
        $this->get($this->url('aset/'.$id.'/berkas/'.$berkas[1]->id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post($this->url('aset/'.$id.'/berkas'), ['dokumen' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('dokumen.0');
        $this->post($this->url('aset/'.$id.'/berkas'), [])->assertSessionHasErrors('foto');

        $this->delete($this->url('aset/'.$id))->assertRedirect();
        $this->assertSame(0, $this->dalamTenant(fn () => AsetBerkas::query()->count()));
        $this->assertSame([], $this->dalamTenant(fn () => Storage::disk('local')->allFiles('aset/'.$id)));
    }

    public function test_tautan_lokasi_berbahaya_ditolak_dan_peran_lain_hanya_membaca(): void
    {
        $this->post($this->url('aset'), ['lokasi' => 'javascript:alert(1)'] + $this->isian())->assertSessionHasErrors('lokasi');
        $this->post($this->url('aset'), $this->isian())->assertSessionHasNoErrors();
        $id = $this->idAset();

        $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->firstOrFail()->syncRoles(['bendahara']));
        // Dalam tes, objek pengguna dari permintaan sebelumnya masih menyimpan peran lama.
        $this->app['auth']->forgetGuards();
        $this->get($this->url('aset/'.$id))->assertOk()->assertDontSee('Hapus aset ini')->assertDontSee('Unggah');
        $this->post($this->url('aset'), $this->isian())->assertForbidden();
        $this->delete($this->url('aset/'.$id))->assertForbidden();

        $this->post($this->url('keluar'));
        $this->get($this->url('aset/'.$id))->assertRedirect();
    }

    /** @return array<string, mixed> */
    private function isian(): array
    {
        return [
            'nama' => 'Tanah wakaf utara', 'jenis' => 'tanah', 'kondisi' => 'baik', 'asal' => 'wakaf', 'pemberi' => 'Pak Contoh',
            'surat_jenis' => 'Akta Ikrar Wakaf', 'surat_nomor' => 'AIW/12/2020', 'lokasi' => '-6.921, 110.204',
        ];
    }

    private function idAset(): int
    {
        return (int) $this->dalamTenant(fn () => Aset::query()->value('id'));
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
