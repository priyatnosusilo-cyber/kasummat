<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaKalender;
use App\Models\AkunKas;
use App\Models\JadwalIbadah;
use App\Models\KelasSantri;
use App\Models\PetugasIbadah;
use App\Models\Proyek;
use App\Models\Santri;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InfaqPendidikanService;
use App\Support\HalamanPublik;
use App\Support\JenisIbadah;
use Carbon\Carbon;
use Tests\TenantTestCase;

class HalamanPublikTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-publik';

    private int $akun;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 09:00:00');
        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Publik', 'modul' => ['A1', 'B1', 'B2', 'B4', 'D1', 'D2', 'E1']]);
        $this->masuk('ahmad@contoh.test');
        $this->akun = $this->dalamTenant(fn () => AkunKas::create(['nama' => 'Kas', 'jenis' => 'kas', 'saldo_awal' => 2500000, 'aktif' => true])->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_alamat_lembaga_membuka_halaman_depan_bagi_tamu_dan_beranda_bagi_pengurus(): void
    {
        $this->get($this->url(''))->assertRedirect($this->url('beranda'));    // sudah masuk

        $this->keluar();
        $this->get($this->url(''))->assertRedirect($this->url('jamaah'));
        $this->get($this->url('jamaah'))->assertOk()->assertSee('Masuk pengurus', false)->assertDontSee('Beranda pengurus', false);

        // Ketua mematikan halaman depan: tamu kembali diarahkan ke beranda (lalu ke login).
        $this->masuk('ahmad@contoh.test');
        $this->simpanPengaturan(['depan' => null]);
        $this->keluar();
        $this->get($this->url(''))->assertRedirect($this->url('beranda'));
    }

    public function test_bawaan_hanya_kalender_pengumuman_dan_laporan(): void
    {
        $this->isiData();
        $this->keluar();

        $html = $this->get($this->url('jamaah'))->assertOk()->getContent();

        $this->assertStringContainsString('Kalender Desember 2026', $html);
        $this->assertStringContainsString('class="kal-ar" lang="ar"', $html);
        $this->assertStringContainsString('Pengumuman', $html);
        $this->assertStringNotContainsString('Petugas pekan ini', $html);
        $this->assertStringNotContainsString('Jadwal kajian', $html);
        $this->assertStringNotContainsString('Saldo kas', $html);
        $this->assertStringNotContainsString('Rp 2.540.000', $html);
        $this->assertStringNotContainsString('Pembangunan serambi', $html);
        $this->assertStringNotContainsString('santri aktif', $html);
        $this->assertStringNotContainsString('Infaq pendidikan', $html);
    }

    public function test_semua_bagian_dihidupkan_dan_data_pribadi_tidak_bocor(): void
    {
        $this->isiData();
        $this->simpanPengaturan([
            'bagian' => ['kalender', 'jadwal', 'kajian', 'pengumuman', 'saldo', 'proyek', 'santri', 'infaq', 'laporan'],
            'depan' => '1', 'santri_kelas' => '1', 'proyek' => [$this->proyekTampil],
        ]);
        $this->keluar();

        $html = $this->get($this->url('jamaah'))->assertOk()->getContent();

        $this->assertStringContainsString('Petugas pekan ini', $html);
        $this->assertStringContainsString('Ust. Hadi', $html);
        $this->assertStringContainsString('Kajian tafsir Ahad', $html);
        $this->assertStringContainsString('Rp 2.540.000', $html);                    // saldo kas: 2.500.000 awal + 40.000 infaq
        $this->assertStringContainsString('Pembangunan serambi', $html);              // proyek yang dipilih
        $this->assertStringNotContainsString('Proyek internal', $html);               // proyek yang tidak dipilih
        $this->assertStringContainsString('2 santri aktif', $html);
        $this->assertStringContainsString('Jilid 1', $html);
        $this->assertStringContainsString('Rp 40.000', $html);                         // total infaq pendidikan

        // Data pribadi anak dan wali tidak pernah ke halaman publik.
        foreach (['Ahmad Fauzi', 'Nur Aisyah', 'Pak Slamet', 'Bu Wiwik'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $html, $rahasia.' tidak boleh tampil di halaman publik');
        }
    }

    public function test_jumlah_santri_tanpa_rincian_kelas_dan_modul_nonaktif_menyembunyikan_bagian(): void
    {
        $this->isiData();
        $this->simpanPengaturan(['bagian' => ['santri'], 'depan' => '1']);   // santri_kelas tidak dicentang
        $this->keluar();

        $html = $this->get($this->url('jamaah'))->getContent();
        $this->assertStringContainsString('2 santri aktif', $html);
        $this->assertStringNotContainsString('Jilid 1', $html);

        // Modul E1 dimatikan: bagian santri hilang walau saklarnya hidup.
        $this->masuk('ahmad@contoh.test');
        $this->put($this->url('modul'), ['modul' => ['A1', 'B1', 'B2', 'B4', 'D1', 'D2']])->assertSessionHasNoErrors();
        $this->keluar();
        $this->get($this->url('jamaah'))->assertOk()->assertDontSee('santri aktif', false);
    }

    public function test_hanya_ketua_yang_mengatur_halaman_publik(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Bendahara', 'email' => 'bend@contoh.test', 'password' => 'rahasia123'])->assignRole('bendahara'));
        $this->keluar();
        $this->masuk('bend@contoh.test');

        $this->post($this->url('lembaga/halaman-publik'), ['bagian' => ['saldo']])->assertForbidden();
        $this->assertFalse($this->dalamTenant(fn () => HalamanPublik::aktif('saldo')));
    }

    public function test_pengaturan_menampilkan_semua_saklar_dan_daftar_proyek(): void
    {
        $this->isiData();

        $this->get($this->url('lembaga/pengaturan'))->assertOk()
            ->assertSee('Halaman depan publik', false)
            ->assertSee('Rekap infaq pendidikan', false)
            ->assertSee('Pembangunan serambi', false)
            ->assertSee('Proyek internal', false);
    }

    public function test_agenda_kajian_bisa_ditambah_lewat_kalender(): void
    {
        $this->post($this->url('agenda'), ['tanggal' => '2026-12-13', 'judul' => 'Kajian subuh', 'jenis' => 'kajian'])->assertSessionHasNoErrors();
        $this->dalamTenant(fn () => $this->assertSame('kajian', AgendaKalender::query()->value('jenis')));
    }

    private int $proyekTampil = 0;

    private function isiData(): void
    {
        $this->proyekTampil = $this->dalamTenant(function () {
            $petugas = PetugasIbadah::create(['nama' => 'Ust. Hadi', 'aktif' => true])->id;
            $senin = now()->startOfWeek(Carbon::MONDAY);
            JadwalIbadah::create(['tanggal' => JenisIbadah::tanggalTugas('khatib_jumat', $senin)->toDateString(), 'jenis' => 'khatib_jumat', 'petugas_id' => $petugas]);

            AgendaKalender::create(['tanggal' => '2026-12-13', 'judul' => 'Kajian tafsir Ahad', 'jenis' => 'kajian']);
            AgendaKalender::create(['tanggal' => '2026-12-25', 'judul' => 'Libur contoh', 'jenis' => 'libur']);

            $tampil = Proyek::create(['nama' => 'Pembangunan serambi', 'tipe' => 'umum', 'anggaran' => 10000000, 'status' => 'berjalan', 'tampil_publik' => false])->id;
            Proyek::create(['nama' => 'Proyek internal', 'tipe' => 'umum', 'anggaran' => 5000000, 'status' => 'berjalan']);

            $kelas = KelasSantri::create(['nama' => 'Jilid 1', 'urutan' => 1, 'tarif_infaq' => 25000])->id;
            Santri::create(['nama' => 'Ahmad Fauzi', 'kelas_id' => $kelas, 'nama_wali' => 'Pak Slamet', 'aktif' => true]);
            Santri::create(['nama' => 'Nur Aisyah', 'kelas_id' => $kelas, 'nama_wali' => 'Bu Wiwik', 'aktif' => true]);
            Santri::create(['nama' => 'Sudah keluar', 'kelas_id' => $kelas, 'nama_wali' => 'Wali X', 'aktif' => false]);

            return $tampil;
        });

        $a = $this->dalamTenant(fn () => Santri::query()->where('nama', 'Ahmad Fauzi')->value('id'));
        $this->post($this->url('santri/infaq'), ['santri_id' => $a, 'bulan' => '2026-08', 'tanggal' => '2026-12-10', 'akun_id' => $this->akun, 'jumlah' => 25000])->assertSessionHasNoErrors();
        $this->post($this->url('santri/infaq'), ['santri_id' => $a, 'bulan' => '2026-09', 'tanggal' => '2026-12-10', 'akun_id' => $this->akun, 'jumlah' => 15000])->assertSessionHasNoErrors();
    }

    /** @param array<string, mixed> $data */
    private function simpanPengaturan(array $data): void
    {
        $this->post($this->url('lembaga/halaman-publik'), $data)->assertSessionHasNoErrors()->assertRedirect();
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
        return 'http://localhost/l/'.self::LEMBAGA.($jalur === '' ? '' : '/'.$jalur);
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
