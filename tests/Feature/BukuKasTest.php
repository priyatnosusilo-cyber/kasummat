<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\KasService;
use Carbon\Carbon;
use Tests\TenantTestCase;

class BukuKasTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga('uji-kas', 'masjid', ['nama' => 'Masjid Uji Kas', 'modul' => ['B1', 'B2', 'D1']]);
        $this->post('http://localhost/l/uji-kas/masuk', ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->post('http://localhost/l/uji-kas/kas/akun', [
            'nama' => 'Kas tunai',
            'jenis' => 'kas',
            'saldo_awal' => 1000000,
        ])->assertRedirect();
    }

    public function test_kategori_bawaan_tersedia_di_pengaturan(): void
    {
        $this->get('http://localhost/l/uji-kas/kas/pengaturan')
            ->assertOk()
            ->assertSee('Infaq jumat', false)
            ->assertSee('Listrik dan air', false);
    }

    public function test_kas_masuk_dan_keluar_membentuk_rekap_bulanan(): void
    {
        $this->catat('masuk', '2027-01-10', 500000, 'Infaq jumat pekan pertama');
        $this->catat('keluar', '2027-01-15', 200000, 'Bayar listrik');

        $this->get('http://localhost/l/uji-kas/kas?bulan=2027-01')
            ->assertOk()
            ->assertSee('Rp 500.000', false)
            ->assertSee('Rp 200.000', false)
            ->assertSee('Rp 1.300.000', false);

        $rekap = $this->dalamTenant(fn () => app(KasService::class)->rekap(Carbon::create(2027, 1, 1)));

        $this->assertSame(1000000, $rekap['saldo_awal']);
        $this->assertSame(500000, $rekap['masuk']);
        $this->assertSame(200000, $rekap['keluar']);
        $this->assertSame(1300000, $rekap['saldo_akhir']);
    }

    public function test_tutup_buku_mengunci_transaksi_bulan_itu(): void
    {
        $this->catat('masuk', '2026-11-10', 300000, 'Infaq');

        $this->post('http://localhost/l/uji-kas/kas/tutup', ['bulan' => '2026-11'])->assertRedirect();

        $this->post('http://localhost/l/uji-kas/kas/transaksi', [
            'tanggal' => '2026-11-20',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 10000,
            'uraian' => 'Lewat tutup buku',
        ])->assertSessionHasErrors('tanggal');

        $idTransaksi = $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->value('id'));

        $this->put("http://localhost/l/uji-kas/kas/transaksi/{$idTransaksi}", [
            'tanggal' => '2026-11-10',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 999,
            'uraian' => 'Diubah setelah tutup',
        ])->assertSessionHasErrors('tanggal');

        $this->dalamTenant(fn () => $this->assertSame(300000, (int) \App\Models\TransaksiKas::find($idTransaksi)->jumlah));
    }

    public function test_bulan_yang_belum_lewat_tidak_bisa_ditutup(): void
    {
        $this->post('http://localhost/l/uji-kas/kas/tutup', ['bulan' => '2026-12'])
            ->assertSessionHasErrors('bulan');
    }

    public function test_petugas_kas_bisa_mencatat_tetapi_tidak_menutup_buku(): void
    {
        $this->dalamTenant(function () {
            User::create(['name' => 'Petugas Kas', 'email' => 'kas@contoh.test', 'password' => 'rahasia123'])
                ->assignRole('petugas-kas');
        });

        $this->post('http://localhost/l/uji-kas/keluar');
        $this->post('http://localhost/l/uji-kas/masuk', ['email' => 'kas@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect();

        $this->catat('masuk', '2026-10-05', 50000, 'Sedekah');

        $this->post('http://localhost/l/uji-kas/kas/tutup', ['bulan' => '2026-10'])->assertForbidden();
        $this->get('http://localhost/l/uji-kas/kas/pengaturan')->assertForbidden();
    }

    public function test_setiap_perubahan_tercatat_di_audit_log(): void
    {
        $this->catat('masuk', '2027-01-10', 100000, 'Infaq');

        $idTransaksi = $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->value('id'));
        $this->put("http://localhost/l/uji-kas/kas/transaksi/{$idTransaksi}", [
            'tanggal' => '2027-01-10',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 150000,
            'uraian' => 'Infaq (dikoreksi)',
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () {
            $this->assertSame(2, AuditLog::query()->where('tabel', 'transaksi_kas')->count());
            $ubah = AuditLog::query()->where('aksi', 'ubah')->first();
            $this->assertSame(100000, $ubah->detail['sebelum']['jumlah']);
            $this->assertSame(150000, $ubah->detail['sesudah']['jumlah']);
        });
    }

    public function test_jumlah_harus_bilangan_positif(): void
    {
        $this->post('http://localhost/l/uji-kas/kas/transaksi', [
            'tanggal' => '2027-01-10',
            'akun_id' => $this->akunId(),
            'jenis' => 'masuk',
            'jumlah' => 0,
            'uraian' => 'Nol',
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_mematikan_laporan_kas_menyembunyikan_halaman(): void
    {
        $this->put('http://localhost/l/uji-kas/modul', ['modul' => ['D1']])->assertSessionHasNoErrors();

        $this->get('http://localhost/l/uji-kas/kas')->assertNotFound();
    }

    public function test_ekspor_excel_dan_pdf_menghasilkan_berkas_yang_benar(): void
    {
        $this->catat('masuk', '2027-01-10', 500000, 'Infaq');

        $excel = $this->get('http://localhost/l/uji-kas/kas/ekspor/xlsx?bulan=2027-01')->assertOk();
        $excel->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $excel->getContent(), 'Excel (xlsx) adalah berkas zip.');

        $pdf = $this->get('http://localhost/l/uji-kas/kas/ekspor/pdf?bulan=2027-01')->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_lampiran_bukti_disimpan_dan_bisa_diunduh(): void
    {
        $this->post('http://localhost/l/uji-kas/kas/transaksi', [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->akunId(),
            'jenis' => 'keluar',
            'jumlah' => 45000,
            'uraian' => 'Beli sapu',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->create('nota.pdf', 40, 'application/pdf'),
        ])->assertRedirect();

        $transaksi = $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->where('uraian', 'Beli sapu')->first());
        $this->assertNotNull($transaksi->bukti_path);

        $this->get("http://localhost/l/uji-kas/kas/transaksi/{$transaksi->id}/bukti")->assertOk();

        $this->dalamTenant(fn () => \Illuminate\Support\Facades\Storage::disk('local')->delete($transaksi->bukti_path));
    }

    public function test_berkas_bukti_yang_bukan_gambar_atau_pdf_ditolak(): void
    {
        $this->post('http://localhost/l/uji-kas/kas/transaksi', [
            'tanggal' => '2027-01-12',
            'akun_id' => $this->akunId(),
            'jenis' => 'keluar',
            'jumlah' => 1000,
            'uraian' => 'Berkas salah',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('bukti');
    }

    private function catat(string $jenis, string $tanggal, int $jumlah, string $uraian): void
    {
        $this->post('http://localhost/l/uji-kas/kas/transaksi', [
            'tanggal' => $tanggal,
            'akun_id' => $this->akunId(),
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'uraian' => $uraian,
        ])->assertRedirect();
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => \App\Models\AkunKas::query()->value('id'));
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find('uji-kas'));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
