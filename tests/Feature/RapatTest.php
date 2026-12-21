<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Rapat;
use App\Models\TindakLanjut;
use App\Models\Tenant;
use Tests\TenantTestCase;

class RapatTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-rapat';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Rapat', 'modul' => ['B1', 'B2', 'D1', 'C2']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_ringkasan_rapat_dan_tindak_lanjut_dengan_status(): void
    {
        $this->post($this->url('rapat'), [
            'judul' => 'Rapat persiapan Ramadan',
            'tanggal' => '2027-01-20',
            'agenda' => 'Jadwal tarawih',
            'keputusan' => 'Tarawih 20 rakaat',
        ])->assertRedirect();

        $rapat = $this->dalamTenant(fn () => Rapat::query()->first());

        $this->post($this->url("rapat/{$rapat->id}/tindak-lanjut"), [
            'uraian' => 'Cetak jadwal imam',
            'penanggung_jawab' => 'Sekretaris',
            'tenggat' => '2027-02-01',
        ])->assertRedirect();

        $tindak = $this->dalamTenant(fn () => TindakLanjut::query()->first());
        $this->assertSame('belum', $tindak->status);

        $this->put($this->url("tindak-lanjut/{$tindak->id}"), ['status' => 'selesai'])->assertRedirect();

        $this->dalamTenant(fn () => $this->assertSame('selesai', TindakLanjut::find($tindak->id)->status));

        $this->get($this->url("rapat/{$rapat->id}"))->assertOk()->assertSee('Cetak jadwal imam', false);
        $this->get($this->url('rapat'))->assertOk()->assertSee('Rapat persiapan Ramadan', false);
    }

    public function test_status_tindak_lanjut_harus_salah_satu_pilihan(): void
    {
        $this->post($this->url('rapat'), ['judul' => 'Rapat', 'tanggal' => '2027-01-20']);
        $rapat = $this->dalamTenant(fn () => Rapat::query()->first());
        $this->post($this->url("rapat/{$rapat->id}/tindak-lanjut"), ['uraian' => 'Tugas']);
        $tindak = $this->dalamTenant(fn () => TindakLanjut::query()->first());

        $this->put($this->url("tindak-lanjut/{$tindak->id}"), ['status' => 'entah'])->assertSessionHasErrors('status');
    }

    public function test_modul_rapat_mati_menyembunyikan_halaman(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1']])->assertSessionHasNoErrors();

        $this->get($this->url('rapat'))->assertNotFound();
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
