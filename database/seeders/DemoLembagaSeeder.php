<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PendaftaranLembaga;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk pengembangan lokal: satu hierarki PCM > PRM > masjid dan satu lembaga ngaji.
 * Kata sandi semua akun contoh: rahasia123. Jangan dijalankan di produksi.
 */
class DemoLembagaSeeder extends Seeder
{
    private const KATA_SANDI = 'rahasia123';

    /** @var array<int, array<string, mixed>> urutan penting: induk harus dibuat lebih dulu */
    private array $daftar = [
        [
            'kode' => 'pcm-sukorejo',
            'nama' => 'PCM Sukorejo',
            'tipe' => 'pcm',
            'induk' => null,
            'email' => 'pcm.sukorejo@contoh.test',
            'nama_pendaftar' => 'Ketua PCM Sukorejo',
        ],
        [
            'kode' => 'tlangu-sukorejo',
            'nama' => 'PRM Tlangu Sukorejo',
            'tipe' => 'prm',
            'induk' => 'pcm-sukorejo',
            'email' => 'prm.tlangu@contoh.test',
            'nama_pendaftar' => 'Ketua PRM Tlangu',
        ],
        [
            'kode' => 'alhuda',
            'nama' => 'Masjid Al Huda',
            'tipe' => 'masjid',
            'induk' => 'tlangu-sukorejo',
            'email' => 'ahmad@contoh.test',
            'nama_pendaftar' => 'Ahmad Pengurus',
        ],
        [
            'kode' => 'mandiri',
            'nama' => 'TPQ Mandiri',
            'tipe' => 'lembaga_ngaji',
            'induk' => 'pcm-sukorejo',
            'email' => 'tpq.mandiri@contoh.test',
            'nama_pendaftar' => 'Pengelola TPQ Mandiri',
        ],
    ];

    public function run(): void
    {
        $this->bersihkan();

        $pendaftaran = app(PendaftaranLembaga::class);

        foreach ($this->daftar as $item) {
            $pendaftaran->daftar([
                'nama_pendaftar' => $item['nama_pendaftar'],
                'email' => $item['email'],
                'password' => self::KATA_SANDI,
                'nama' => $item['nama'],
                'kode' => $item['kode'],
                'tipe' => $item['tipe'],
                'induk_id' => $item['induk'],
                'ormas' => 'muhammadiyah',
                'sistem_hijriah' => 'khgt',
                'penyalur' => null,
                'nomor_mandat' => null,
                'alamat' => 'Sukorejo, Kendal',
                'lintang' => null,
                'bujur' => null,
                'modul' => ['B1', 'B2', 'D1'],
            ]);
        }
    }

    /** Menghapus contoh sebelumnya (lembaga, database, dan akun pusatnya) agar seeder bisa diulang. */
    private function bersihkan(): void
    {
        tenancy()->end();

        $kode = collect($this->daftar)->pluck('kode')->all();
        $email = collect($this->daftar)->pluck('email')->all();

        DB::table('tenants')->whereIn('id', $kode)->update(['parent_id' => null]);

        // Anak dihapus dulu, baru induk, agar kunci asing tidak menghalangi.
        foreach (array_reverse($kode) as $id) {
            Tenant::query()->whereKey($id)->first()?->delete();
        }

        User::query()->whereIn('email', $email)->delete();
    }
}
