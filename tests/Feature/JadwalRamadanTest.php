<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\JadwalIbadah;
use App\Models\PetugasIbadah;
use App\Models\Tenant;
use App\Support\JadwalRamadan;
use App\Support\PengaturanLembaga;
use Carbon\Carbon;
use Tests\TenantTestCase;

/** Jadwal harian Ramadan: isi cepat, tabel 30 hari, dan tampilan di halaman jamaah. */
class JadwalRamadanTest extends TenantTestCase
{
    private const KODE = 'uji-ramadan';

    private Carbon $awal;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-01-20 10:00:00');
        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Ramadan', 'modul' => ['A1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->awal = JadwalRamadan::periode()['awal'];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_periode_ramadan_1448_jatuh_di_februari_2027(): void
    {
        $p = JadwalRamadan::periode();
        $this->assertSame(1448, $p['th']);
        $this->assertSame('2027-02', $p['awal']->format('Y-m'));
        $this->assertContains($p['hari'], [29, 30]);
    }

    public function test_isi_cepat_satu_orang_dan_bergiliran_tanpa_menimpa(): void
    {
        [$a, $b] = [$this->petugas('Ust. Ahmad'), $this->petugas('Ust. Budi')];
        $tgl = fn (int $n) => $this->awal->copy()->addDays($n)->toDateString();

        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_tarawih', 'dari' => $tgl(0), 'sampai' => $tgl(9), 'petugas' => [$a]])->assertSessionHasNoErrors();
        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_magrib', 'dari' => $tgl(0), 'sampai' => $tgl(3), 'petugas' => [$a, $b]])->assertSessionHasNoErrors();
        // Hari yang sudah terisi dilewati, kecuali diminta ditimpa.
        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_magrib', 'dari' => $tgl(0), 'sampai' => $tgl(5), 'petugas' => [$b]])->assertSessionHasNoErrors();

        $this->assertSame(10, $this->dalamTenant(fn () => JadwalIbadah::query()->where('jenis', 'imam_tarawih')->where('petugas_id', $a)->count()));
        $magrib = $this->dalamTenant(fn () => JadwalIbadah::query()->where('jenis', 'imam_magrib')->orderBy('tanggal')->pluck('petugas_id')->all());
        $this->assertSame([$a, $b, $a, $b, $b, $b], $magrib);

        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_tarawih', 'dari' => '2027-01-01', 'sampai' => '2027-01-02', 'petugas' => [$a]])->assertSessionHasErrors('dari');
    }

    public function test_tabel_menyimpan_dan_tidak_menimpa_isian_baru(): void
    {
        $a = $this->petugas('Ust. Ahmad');
        $hari = $this->awal->toDateString();
        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_subuh', 'dari' => $hari, 'sampai' => $hari, 'petugas' => [$a]]);

        // Formulir lama: sel imam subuh dikira masih kosong, jadi tidak boleh menghapus isian yang baru masuk.
        $this->post($this->url('jadwal-ibadah/ramadan'), [
            'tahun' => 1448,
            'lama' => [$hari => ['imam_subuh' => '', 'kajian_iftar' => '']],
            'petugas' => [$hari => ['imam_subuh' => '', 'kajian_iftar' => (string) $a]],
        ])->assertSessionHasNoErrors();

        $baris = $this->dalamTenant(fn () => JadwalIbadah::query()->orderBy('jenis')->pluck('petugas_id', 'jenis')->all());
        $this->assertSame(['imam_subuh' => $a, 'kajian_iftar' => $a], $baris);
        $this->get($this->url('jadwal-ibadah/ramadan'))->assertOk()
            ->assertSee('Imam isya &amp; tarawih', false)->assertSee("Kajian Iftar Jama'i")->assertSee('Kajian subuh')->assertDontSee('Tema');
    }

    public function test_hari_pertama_pekan_ditulis_ahad(): void
    {
        $ahad = Carbon::parse('2027-02-14');
        $this->assertSame('Ahad', $ahad->translatedFormat('l'));
        $this->assertSame('Ahd', $ahad->translatedFormat('D'));
        $this->assertSame('Senin', $ahad->copy()->addDay()->translatedFormat('l'));
    }

    public function test_halaman_jamaah_hanya_tampil_bila_dinyalakan_dan_mendekati_ramadan(): void
    {
        $a = $this->petugas('Ust. Ahmad');
        $hari = $this->awal->toDateString();
        $this->post($this->url('jadwal-ibadah/ramadan/isi'), ['jenis' => 'imam_tarawih', 'dari' => $hari, 'sampai' => $hari, 'petugas' => [$a]]);
        $this->post($this->url('keluar'));

        Carbon::setTestNow($this->awal->copy()->subDays(5));
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('Jadwal Ramadan 1448');
        $this->get($this->url('jamaah/ramadan'))->assertNotFound();

        $this->dalamTenant(fn () => PengaturanLembaga::set('publik_ramadan', '1'));
        $this->get($this->url('jamaah'))->assertOk()->assertSee('Jadwal Ramadan 1448')->assertSee('Ust. Ahmad')->assertSee('5 hari lagi');
        $this->get($this->url('jamaah/ramadan'))->assertOk()->assertSee('Ust. Ahmad');

        // Jauh sebelum Ramadan, bagian ringkas hilang sendiri.
        Carbon::setTestNow('2027-01-05');
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('Jadwal Ramadan 1448');
    }

    private function petugas(string $nama): int
    {
        return $this->dalamTenant(fn () => PetugasIbadah::create(['nama' => $nama, 'aktif' => true])->id);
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
