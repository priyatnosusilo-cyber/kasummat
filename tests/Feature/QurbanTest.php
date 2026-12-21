<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TitipanQurban;
use App\Models\User;
use App\Services\KasService;
use Tests\TenantTestCase;

class QurbanTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-qurban';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Qurban', 'modul' => ['B1', 'B2', 'D1', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 5000000])->assertRedirect();
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => 3500000])->assertRedirect();
    }

    public function test_setoran_qurban_adalah_titipan_dan_tidak_menambah_kas_umum(): void
    {
        $kasSebelum = $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), [
            'tanggal' => '2026-10-10',
            'akun_id' => $this->akunId(),
            'nilai' => 500000,
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () use ($kasSebelum) {
            $p = PenabungQurban::query()->first();
            $this->assertSame(500000, (new \App\Services\QurbanService(app(KasService::class)))->saldoPenabung($p));
            $this->assertSame($kasSebelum, app(KasService::class)->saldoKasUmum(now()), 'Setoran qurban tidak menambah kas umum.');
        });
    }

    public function test_tanda_terima_setoran_berupa_pdf_dan_tidak_membuat_transaksi_kas(): void
    {
        $setor = $this->url('qurban/'.$this->penabungId().'/setor');
        $this->post($setor, ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($setor, ['tanggal' => '2026-09-01', 'akun_id' => $this->akunId(), 'nilai' => 250000]);

        [$pertama, $kedua] = $this->dalamTenant(fn () => TitipanQurban::query()->orderBy('id')->pluck('id')->all());
        $jumlahTransaksi = $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->count());

        // Nomor mengikuti urutan pencatatan, jadi setoran bertanggal mundur tidak menggeser yang sudah terbit.
        $this->dalamTenant(function () use ($pertama, $kedua) {
            $layanan = app(\App\Services\QurbanService::class);
            $nomor = $layanan->nomorTandaTerima('UJI-QURBAN');
            $this->assertSame('QRB/UJI-QURBAN/2026/000001', $nomor[$pertama]);
            $this->assertSame('QRB/UJI-QURBAN/2026/000002', $nomor[$kedua]);
            $this->assertSame(500000, $layanan->saldoSampai(TitipanQurban::find($pertama)));
            $this->assertSame(750000, $layanan->saldoSampai(TitipanQurban::find($kedua)));
        });

        $this->get($this->url('qurban'))->assertOk()->assertSee('Riwayat setoran')->assertSee('QRB/UJI-QURBAN/2026/000002');

        $pdf = $this->get($this->url("qurban/titipan/{$pertama}/tanda-terima.pdf"))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('tanda-terima-QRB-UJI-QURBAN-2026-000001.pdf', (string) $pdf->headers->get('Content-Disposition'));

        $this->assertSame($jumlahTransaksi, $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->count()));
    }

    public function test_tanda_terima_hanya_untuk_setoran(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($this->url('qurban/'.$this->penabungId().'/kembali'), ['tanggal' => '2026-10-11', 'akun_id' => $this->akunId(), 'nilai' => 100000]);
        $id = $this->dalamTenant(fn () => TitipanQurban::query()->where('jenis', 'kembali')->value('id'));

        $this->get($this->url("qurban/titipan/{$id}/tanda-terima.pdf"))->assertNotFound();
    }

    public function test_daftar_penabung_bisa_dicari_disaring_dan_diurutkan(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Bu Zahra', 'target' => 1000000])->assertRedirect();
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Umar', 'target' => 1000000])->assertRedirect();
        $umar = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Pak Umar')->value('id'));
        $this->post($this->url('qurban/'.$umar.'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000000])->assertSessionHasNoErrors();
        // Satu permintaan kosong supaya pesan sukses dari langkah di atas tidak ikut terbaca assertDontSee.
        $this->get($this->url('qurban'))->assertOk();

        // Ketik nama: hanya yang cocok yang tampil.
        $this->get($this->url('qurban?cari=zahra'))->assertOk()
            ->assertSee('Bu Zahra')->assertDontSee('Pak Umar')->assertSee('1 dari 3 orang');

        // Target terpenuhi, belum penuh, dan belum menyetor sama sekali.
        $this->get($this->url('qurban?saring=lunas&cari=umar'))->assertOk()->assertSee('Pak Umar')->assertSee('1 dari 3 orang');
        $this->get($this->url('qurban?saring=lunas&cari=zahra'))->assertOk()->assertSee('0 dari 3 orang');
        $this->get($this->url('qurban?saring=belum&cari=zahra'))->assertOk()->assertSee('1 dari 3 orang');
        $this->get($this->url('qurban?saring=kosong&cari=umar'))->assertOk()->assertSee('0 dari 3 orang');

        // Urutan nama.
        $az = $this->get($this->url('qurban?urut=a-z'))->getContent();
        $za = $this->get($this->url('qurban?urut=z-a'))->getContent();
        $this->assertLessThan(strpos($az, 'Pak Umar'), strpos($az, 'Bu Zahra'), 'A-Z: Bu Zahra di atas Pak Umar.');
        $this->assertLessThan(strpos($za, 'Bu Zahra'), strpos($za, 'Pak Umar'), 'Z-A: Pak Umar di atas Bu Zahra.');
    }

    public function test_penabung_tanpa_titipan_bisa_dihapus_dan_yang_sudah_menyetor_tidak(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Salah Ketik', 'target' => 0])->assertRedirect();
        $salah = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Salah Ketik')->value('id'));

        $this->get($this->url('qurban'))->assertOk()->assertSee('Hapus penabung');

        $this->delete($this->url('qurban/penabung/'.$salah))->assertSessionHasNoErrors();
        $this->assertNull($this->dalamTenant(fn () => PenabungQurban::query()->find($salah)));

        // Sudah pernah menyetor: tidak boleh dihapus walau saldonya sudah nol karena dikembalikan.
        $hasan = $this->penabungId();
        $this->post($this->url('qurban/'.$hasan.'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 200000]);
        $this->post($this->url('qurban/'.$hasan.'/kembali'), ['tanggal' => '2026-10-12', 'akun_id' => $this->akunId(), 'nilai' => 200000]);

        $this->delete($this->url('qurban/penabung/'.$hasan))->assertSessionHasErrors('penabung');
        $this->assertNotNull($this->dalamTenant(fn () => PenabungQurban::query()->find($hasan)));
    }

    public function test_petugas_kas_tidak_bisa_menghapus_penabung(): void
    {
        $id = $this->penabungId();
        $this->post($this->url('keluar'));
        $this->dalamTenant(function () {
            \App\Models\User::create(['name' => 'Petugas', 'email' => 'petugas@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas');
        });
        $this->post($this->url('masuk'), ['email' => 'petugas@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->delete($this->url('qurban/penabung/'.$id))->assertForbidden();
        $this->assertNotNull($this->dalamTenant(fn () => PenabungQurban::query()->find($id)));
    }

    public function test_pengembalian_tidak_boleh_melebihi_saldo_titipan(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 300000]);

        $this->post($this->url('qurban/'.$this->penabungId().'/kembali'), [
            'tanggal' => '2026-10-11',
            'akun_id' => $this->akunId(),
            'nilai' => 400000,
        ])->assertSessionHasErrors('nilai');
    }

    public function test_dana_titipan_dipakai_hewan_dicatat_di_proyek_kurban_tanpa_mengubah_kas_umum(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Kurban 1448 H', 'tipe' => 'kurban', 'anggaran' => 3500000])->assertRedirect();
        $proyekId = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000000]);
        $kasSebelum = $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));

        $this->post($this->url('qurban/'.$this->penabungId().'/pakai'), [
            'tanggal' => '2026-11-05',
            'akun_id' => $this->akunId(),
            'nilai' => 800000,
            'proyek_id' => $proyekId,
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () use ($kasSebelum, $proyekId) {
            $this->assertSame($kasSebelum, app(KasService::class)->saldoKasUmum(now()), 'Pemakaian titipan tidak mengurangi kas umum.');
            $this->assertSame(200000, (new \App\Services\QurbanService(app(KasService::class)))->saldoPenabung(PenabungQurban::query()->first()));
            $this->assertSame(800000, (int) TitipanQurban::query()->where('jenis', 'pakai')->sum('nilai'));
            $this->assertSame(800000, (int) \App\Models\TransaksiKas::query()->where('proyek_id', $proyekId)->where('jenis', 'keluar')->sum('jumlah'));
        });
    }

    public function test_pemakaian_hanya_ke_proyek_kurban(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi', 'tipe' => 'umum', 'anggaran' => 0]);
        $proyekUmum = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);

        $this->post($this->url('qurban/'.$this->penabungId().'/pakai'), [
            'tanggal' => '2026-11-05',
            'akun_id' => $this->akunId(),
            'nilai' => 100000,
            'proyek_id' => $proyekUmum,
        ])->assertSessionHasErrors('proyek_id');
    }

    public function test_petugas_kas_tidak_bisa_mencatat_titipan(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pq@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pq@contoh.test', 'password' => 'rahasia123']);

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000])
            ->assertForbidden();
    }

    public function test_modul_qurban_mati_menyembunyikan_halaman(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1', 'B4']])->assertSessionHasNoErrors();

        $this->get($this->url('qurban'))->assertNotFound();
    }

    public function test_data_jamaah_bisa_ditambah_dan_dicari(): void
    {
        $this->post($this->url('data-jamaah'), ['nama' => 'Ibu Sri Wahyuni', 'kontak' => '081234567890'])->assertRedirect();

        $this->get($this->url('data-jamaah?cari=Sri'))->assertOk()->assertSee('Ibu Sri Wahyuni', false);
        $this->get($this->url('data-jamaah?cari=Tidak'))->assertDontSee('Ibu Sri Wahyuni', false);
    }

    public function test_halaman_qurban_menampilkan_penabung_dan_titipan(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 250000]);

        $this->get($this->url('qurban'))
            ->assertOk()
            ->assertSee('Pak Hasan', false)
            ->assertSee('Rp 250.000', false)
            ->assertSee('Titipan qurban', false);
    }

    private function penabungId(): int
    {
        return $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => AkunKas::query()->value('id'));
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
