<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Tenant;
use App\Services\PendaftaranLembaga;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dasar tes untuk lembaga. Tanpa RefreshDatabase: pembuatan database lembaga (DDL)
 * tidak boleh berada di dalam transaksi uji. Database pusat dibangun ulang tiap tes.
 */
abstract class TenantTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bersihkanLembaga();
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        $this->bersihkanLembaga();

        parent::tearDown();
    }

    protected function bersihkanLembaga(): void
    {
        // Setelah permintaan ke subdomain lembaga, koneksi masih menunjuk database lembaga; kembali ke pusat dulu.
        tenancy()->end();

        if (Schema::hasTable('tenants')) {
            // Lepas relasi induk-anak dulu agar penghapusan tidak terhambat kunci asing.
            DB::table('tenants')->update(['parent_id' => null]);
            Tenant::all()->each->delete();
        }
    }

    /** @param  array<string, mixed>  $timpa */
    protected function daftarLembaga(string $kode = 'alhuda', string $tipe = 'pcm', array $timpa = []): Tenant
    {
        $data = array_merge([
            'nama_pendaftar' => 'Ahmad Pengurus',
            'email' => 'ahmad@contoh.test',
            'password' => 'rahasia123',
            'nama' => 'Masjid Al Huda',
            'kode' => $kode,
            'tipe' => $tipe,
            'induk_id' => null,
            'ormas' => 'muhammadiyah',
            'sistem_hijriah' => 'khgt',
            'penyalur' => 'KLL Sukorejo',
            'nomor_mandat' => null,
            'alamat' => 'Jl. Contoh 1',
            'lintang' => null,
            'bujur' => null,
            'modul' => ['B1', 'B2', 'D1'],
        ], $timpa);

        return app(PendaftaranLembaga::class)->daftar($data);
    }
}
