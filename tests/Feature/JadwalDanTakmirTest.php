<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\JadwalIbadah;
use App\Models\PengurusTakmir;
use App\Models\PeriodeTakmir;
use App\Models\PetugasIbadah;
use App\Models\Tenant;
use App\Models\User;
use Tests\TenantTestCase;

class JadwalDanTakmirTest extends TenantTestCase
{
    private const MODUL_PENUH = ['B1', 'B2', 'D1', 'A1', 'C1'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('uji-org', 'masjid', ['nama' => 'Masjid Uji Organisasi', 'modul' => self::MODUL_PENUH]);
        $this->masukSebagai('ahmad@contoh.test');
    }

    public function test_modul_jadwal_mati_menyembunyikan_halaman(): void
    {
        $this->daftarLembaga('uji-tanpa', 'masjid', ['nama' => 'Masjid Tanpa', 'email' => 'tanpa@contoh.test', 'modul' => ['B1']]);
        $this->post('http://localhost/l/uji-tanpa/masuk', ['email' => 'tanpa@contoh.test', 'password' => 'rahasia123']);

        $this->get('http://localhost/l/uji-tanpa/jadwal-ibadah')->assertNotFound();
        $this->get('http://localhost/l/uji-tanpa/takmir')->assertNotFound();
    }

    public function test_jadwal_bulanan_berputar_dan_tidak_menimpa_yang_sudah_ada(): void
    {
        $p1 = $this->tambahPetugas('Pak Hasan');
        $p2 = $this->tambahPetugas('Pak Umar');

        $this->post('http://localhost/l/uji-org/jadwal-ibadah/buat', ['bulan' => '2027-02'])
            ->assertRedirect();

        // Februari 2027: empat pekan yang Seninnya jatuh 1, 8, 15, dan 22 Februari. Tiap pekan: 4 tugas.
        $this->dalamTenant(function () use ($p1, $p2) {
            $this->assertSame(16, JadwalIbadah::query()->whereBetween('tanggal', ['2027-02-01', '2027-02-28'])->count());

            $this->assertSame($p1->id, JadwalIbadah::query()->where('tanggal', '2027-02-01')->where('jenis', 'imam_sholat')->value('petugas_id'));
            $this->assertSame($p2->id, JadwalIbadah::query()->where('tanggal', '2027-02-08')->where('jenis', 'imam_sholat')->value('petugas_id'));
            $this->assertSame($p1->id, JadwalIbadah::query()->where('tanggal', '2027-02-15')->where('jenis', 'imam_sholat')->value('petugas_id'));
            $this->assertNull(JadwalIbadah::query()->where('tanggal', '2027-02-02')->where('jenis', 'imam_sholat')->first(), 'Imam sholat hanya dicatat per pekan.');

            // 5 Februari 2027 adalah Jumat.
            $this->assertNotNull(JadwalIbadah::query()->where('tanggal', '2027-02-05')->where('jenis', 'khatib_jumat')->first());
            $this->assertNotNull(JadwalIbadah::query()->where('tanggal', '2027-02-12')->where('jenis', 'khatib_jumat')->first(), 'Khatib Jumat tercatat pada hari Jumat pekan itu.');
            $this->assertNull(JadwalIbadah::query()->where('tanggal', '2027-02-02')->where('jenis', 'khatib_jumat')->first());
        });

        $this->get('http://localhost/l/uji-org/jadwal-ibadah?bulan=2027-02')
            ->assertOk()
            ->assertSee('Jadwal mingguan', false)
            ->assertSee('Pekan', false)
            ->assertSee('Jumat', false);

        // Membuat ulang tidak menambah apa pun dan tidak mengubah yang sudah ada.
        $this->post('http://localhost/l/uji-org/jadwal-ibadah/buat', ['bulan' => '2027-02'])
            ->assertSessionHas('ok', 'Tidak ada jadwal baru. Tambahkan petugas aktif atau semua tanggal sudah terisi.');
    }

    public function test_jadwal_jumat_hanya_dibuat_untuk_khatib_dan_imam_jumat(): void
    {
        $this->tambahPetugas('Pak Hasan');

        $this->post('http://localhost/l/uji-org/jadwal-ibadah/buat', ['bulan' => '2027-02'])
            ->assertSessionHas('ok', '16 jadwal dibuat untuk Februari 2027.');
    }

    public function test_pengganti_dan_petugas_nonaktif(): void
    {
        $p1 = $this->tambahPetugas('Pak Hasan');
        $p2 = $this->tambahPetugas('Pak Umar');
        $this->post('http://localhost/l/uji-org/jadwal-ibadah/buat', ['bulan' => '2027-02']);

        $jadwal = $this->dalamTenant(fn () => JadwalIbadah::query()->where('tanggal', '2027-02-01')->where('jenis', 'imam_sholat')->first());

        $this->put("http://localhost/l/uji-org/jadwal-ibadah/{$jadwal->id}", [
            'petugas_id' => $p1->id,
            'pengganti_id' => $p2->id,
            'catatan' => 'Sakit, digantikan',
        ])->assertRedirect();

        $this->dalamTenant(function () use ($jadwal, $p2) {
            $tersimpan = JadwalIbadah::find($jadwal->id);
            $this->assertSame($p2->id, $tersimpan->pengganti_id);
            $this->assertSame('Sakit, digantikan', $tersimpan->catatan);
        });

        $this->put("http://localhost/l/uji-org/petugas-ibadah/{$p2->id}/status")->assertRedirect();

        $this->dalamTenant(fn () => $this->assertFalse((bool) PetugasIbadah::find($p2->id)->aktif));
    }

    public function test_petugas_kas_tidak_bisa_membuat_jadwal(): void
    {
        $this->buatPengguna('petugas-kas@contoh.test', 'petugas-kas');
        $this->masukSebagai('petugas-kas@contoh.test');

        $this->post('http://localhost/l/uji-org/jadwal-ibadah/buat', ['bulan' => '2027-02'])->assertForbidden();
        $this->get('http://localhost/l/uji-org/jadwal-ibadah')->assertForbidden();
    }

    public function test_takmir_periode_pengurus_dan_pergantian(): void
    {
        $this->post('http://localhost/l/uji-org/takmir/periode', [
            'nama' => 'Kepengurusan 2026–2031',
            'mulai' => '2026-01-01',
            'sk_nomor' => '012/SK/2026',
            'sk_tanggal' => '2025-12-20',
        ])->assertRedirect();

        $periode = $this->dalamTenant(fn () => PeriodeTakmir::query()->first());
        $this->assertNotNull($periode);

        $this->post('http://localhost/l/uji-org/takmir/pengurus', [
            'periode_id' => $periode->id,
            'jabatan_id' => $this->jabatanId('Ketua'),
            'nama' => 'Pak Hasan',
            'mulai' => '2026-01-01',
        ])->assertRedirect();

        $pengurus = $this->dalamTenant(fn () => PengurusTakmir::query()->first());

        $this->get('http://localhost/l/uji-org/takmir')
            ->assertOk()
            ->assertSee('Pak Hasan', false)
            ->assertSee('Kepengurusan 2026–2031', false);

        // Pergantian: pengurus lama masuk riwayat, lalu pengganti dicatat sebagai baris baru.
        $this->put("http://localhost/l/uji-org/takmir/pengurus/{$pengurus->id}/ganti", [
            'selesai' => '2027-06-30',
            'catatan' => 'Sudah menyelesaikan masa bakti',
        ])->assertRedirect();

        $this->post('http://localhost/l/uji-org/takmir/pengurus', [
            'periode_id' => $periode->id,
            'jabatan_id' => $this->jabatanId('Ketua'),
            'nama' => 'Pak Umar',
            'mulai' => '2027-07-01',
        ])->assertRedirect();

        $this->dalamTenant(function () use ($pengurus) {
            $this->assertSame('2027-06-30', PengurusTakmir::find($pengurus->id)->selesai->toDateString());
            $this->assertSame(2, PengurusTakmir::query()->count());
        });

        $this->get('http://localhost/l/uji-org/takmir')
            ->assertOk()
            ->assertSee('Riwayat pergantian', false)
            ->assertSee('Pak Umar', false);
    }

    public function test_petugas_kas_tidak_bisa_mengubah_struktur_takmir(): void
    {
        $this->buatPengguna('kas2@contoh.test', 'petugas-kas');
        $this->masukSebagai('kas2@contoh.test');

        $this->post('http://localhost/l/uji-org/takmir/periode', ['nama' => 'X', 'mulai' => '2026-01-01'])->assertForbidden();
        $this->get('http://localhost/l/uji-org/takmir')->assertForbidden();
    }

    private function jabatanId(string $nama): int
    {
        return $this->dalamTenant(fn () => \App\Models\JabatanTakmir::query()->where('nama', $nama)->value('id'));
    }

    private function tambahPetugas(string $nama): PetugasIbadah
    {
        $this->post('http://localhost/l/uji-org/petugas-ibadah', ['nama' => $nama]);

        return $this->dalamTenant(fn () => PetugasIbadah::query()->where('nama', $nama)->first());
    }

    private function buatPengguna(string $email, string $peran): void
    {
        $this->dalamTenant(function () use ($email, $peran) {
            User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123'])->assignRole($peran);
        });
    }

    private function masukSebagai(string $email): void
    {
        $this->post('http://localhost/l/uji-org/masuk', ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find('uji-org'));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
