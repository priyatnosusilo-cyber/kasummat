<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kuitansi;
use App\Models\KategoriKas;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\User;
use Tests\TenantTestCase;

class KuitansiTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-kwt';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Kuitansi', 'modul' => ['B1', 'B2', 'D1']]);
        $this->post('http://localhost/l/'.self::LEMBAGA.'/masuk', ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->post('http://localhost/l/'.self::LEMBAGA.'/kas/akun', ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0])
            ->assertRedirect();
    }

    public function test_terbitkan_kuitansi_infaq_dengan_nomor_seri_dan_catat_kas_masuk(): void
    {
        $this->terbitkan(['jumlah' => 500000, 'donatur' => 'Ahmad Fauzi'])
            ->assertRedirect();

        $this->dalamTenant(function () {
            $k = Kuitansi::query()->first();
            $this->assertSame('KWT/UJI-KWT/2026/000001', $k->nomor);
            $this->assertSame('lima ratus ribu rupiah', $k->terbilang);
            $this->assertFalse($k->bermaterai);
            $this->assertSame('Ahmad Fauzi', $k->donatur);

            $transaksi = TransaksiKas::find($k->transaksi_id);
            $this->assertSame('masuk', $transaksi->jenis);
            $this->assertSame(500000, $transaksi->jumlah);
            $this->assertSame('Infaq jumat', KategoriKas::find($transaksi->kategori_id)->nama);
            $this->assertStringContainsString('KWT/UJI-KWT/2026/000001', $transaksi->uraian);
        });
    }

    public function test_nomor_urut_naik_dan_seri_sedekah_terpisah(): void
    {
        $this->terbitkan(['jumlah' => 100000]);
        $this->terbitkan(['jumlah' => 100000]);
        $this->terbitkan(['jenis' => 'sedekah', 'jumlah' => 50000]);

        $this->dalamTenant(function () {
            $this->assertSame(['KWT/UJI-KWT/2026/000002', 'KWT/UJI-KWT/2026/000001'], Kuitansi::query()->where('jenis', 'infaq')->orderByDesc('nomor_urut')->pluck('nomor')->all());
            $this->assertSame('SDQ/UJI-KWT/2026/000001', Kuitansi::query()->where('jenis', 'sedekah')->value('nomor'));
        });
    }

    public function test_materai_mati_secara_bawaan_walau_nominal_besar(): void
    {
        $this->terbitkan(['jumlah' => 25000000, 'donatur' => 'Hamba Allah']);

        $this->dalamTenant(function () {
            $this->assertFalse(Kuitansi::query()->first()->bermaterai);
        });

        $this->get('http://localhost/l/'.self::LEMBAGA.'/kuitansi/baru')
            ->assertOk()
            ->assertDontSee('diberi materai');
    }

    public function test_materai_mengikuti_ambang_dan_anonim_tidak_mencetak_nama(): void
    {
        $this->dalamTenant(fn () => \App\Support\PengaturanLembaga::set('ambang_materai', '5000000'));

        $this->terbitkan(['jumlah' => 6000000, 'donatur' => 'Siti', 'anonim' => '1']);
        $this->terbitkan(['jumlah' => 1000000]);

        $this->dalamTenant(function () {
            $k = Kuitansi::query()->orderBy('nomor_urut')->first();
            $this->assertTrue($k->bermaterai);
            $this->assertTrue($k->anonim);
            $this->assertNull($k->donatur);
            $this->assertFalse(Kuitansi::query()->orderByDesc('nomor_urut')->first()->bermaterai);
        });
    }

    public function test_batalkan_membuat_koreksi_kas_keluar_dan_tidak_bisa_diulang(): void
    {
        $this->terbitkan(['jumlah' => 250000]);
        $id = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));

        $this->post("http://localhost/l/".self::LEMBAGA."/kuitansi/{$id}/batalkan", ['alasan' => 'Salah nominal'])
            ->assertRedirect();

        $this->dalamTenant(function () use ($id) {
            $k = Kuitansi::find($id);
            $this->assertSame('void', $k->status);
            $this->assertSame('Salah nominal', $k->void_alasan);

            $koreksi = TransaksiKas::query()->where('jenis', 'keluar')->first();
            $this->assertSame(250000, $koreksi->jumlah);
            $this->assertStringContainsString('Pembatalan kuitansi', $koreksi->uraian);
            $this->assertTrue(AuditLog::query()->where('aksi', 'batalkan')->exists());
        });

        $this->post("http://localhost/l/".self::LEMBAGA."/kuitansi/{$id}/batalkan", ['alasan' => 'Lagi'])
            ->assertSessionHasErrors('alasan');
    }

    public function test_pdf_kuitansi_dan_halaman_verifikasi(): void
    {
        $this->terbitkan(['jumlah' => 75000, 'donatur' => 'Budi']);
        [$id, $token] = $this->dalamTenant(fn () => [Kuitansi::query()->value('id'), Kuitansi::query()->value('token')]);

        $this->get("http://localhost/l/".self::LEMBAGA."/kuitansi/{$id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get("http://localhost/l/".self::LEMBAGA."/kuitansi/verifikasi/{$token}")
            ->assertOk()
            ->assertSee('KWT/UJI-KWT/2026/000001', false)
            ->assertSee('Sah', false)
            ->assertDontSee('Budi', false);

        $this->get("http://localhost/l/".self::LEMBAGA."/kuitansi/verifikasi/tidak-ada")->assertNotFound();
    }

    public function test_petugas_kas_tidak_bisa_membatalkan_kuitansi(): void
    {
        $this->terbitkan(['jumlah' => 10000]);
        $id = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));

        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));
        $this->post('http://localhost/l/'.self::LEMBAGA.'/keluar');
        $this->post('http://localhost/l/'.self::LEMBAGA.'/masuk', ['email' => 'pk@contoh.test', 'password' => 'rahasia123']);

        $this->post("http://localhost/l/".self::LEMBAGA."/kuitansi/{$id}/batalkan", ['alasan' => 'Coba-coba'])->assertForbidden();
    }

    public function test_pdf_kuitansi_bisa_diunduh_jamaah_tanpa_login(): void
    {
        $this->terbitkan(['jumlah' => 80000, 'donatur' => 'Dewi']);
        $token = $this->dalamTenant(fn () => Kuitansi::query()->value('token'));

        $this->post('http://localhost/l/'.self::LEMBAGA.'/keluar');

        $this->get("http://localhost/l/".self::LEMBAGA."/kuitansi/unduh/{$token}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get("http://localhost/l/".self::LEMBAGA."/kuitansi/unduh/tidak-ada")->assertNotFound();
    }

    /** @param  array<string, mixed>  $timpa */
    private function terbitkan(array $timpa = []): \Illuminate\Testing\TestResponse
    {
        $akun = $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id'));

        return $this->post('http://localhost/l/'.self::LEMBAGA.'/kuitansi', array_merge([
            'jenis' => 'infaq',
            'tanggal' => '2026-11-10',
            'akun_id' => $akun,
            'jumlah' => 100000,
        ], $timpa));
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
