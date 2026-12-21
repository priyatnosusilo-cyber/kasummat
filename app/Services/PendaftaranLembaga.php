<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Lembaga;
use App\Support\Peran;
use Spatie\Permission\Models\Role;

/**
 * Membuat lembaga baru: akun pendaftar (pusat), lembaga dengan database sendiri,
 * domain, peran awal, dan pengurus pertama sebagai ketua.
 */
class PendaftaranLembaga
{
    /**
     * @param  array<string, mixed>  $data  hasil validasi DaftarLembagaRequest
     */
    public function daftar(array $data): Tenant
    {
        $pendaftar = User::create([
            'name' => $data['nama_pendaftar'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $lembaga = Tenant::create([
            'id' => $data['kode'],
            'nama' => $data['nama'],
            'tipe' => $data['tipe'],
            'parent_id' => ($data['induk_id'] ?? null) ?: null,
            'ormas' => ($data['ormas'] ?? null) ?: null,
            'sistem_hijriah' => $data['sistem_hijriah'],
            'penyalur' => ($data['penyalur'] ?? null) ?: Lembaga::PENYALUR_BAWAAN,
            'nomor_mandat' => ($data['nomor_mandat'] ?? null) ?: null,
            'alamat' => ($data['alamat'] ?? null) ?: null,
            'lintang' => $data['lintang'] ?? null,
            'bujur' => $data['bujur'] ?? null,
            'modul' => array_values($data['modul'] ?? []),
            'pendaftar_id' => $pendaftar->id,
        ]);


        // Pengurus pertama dibuat di dalam database lembaga, memakai kata sandi yang sudah di-hash.
        tenancy()->initialize($lembaga);
        try {
            foreach (array_keys(Peran::DAFTAR) as $peran) {
                Role::findOrCreate($peran, 'web');
            }

            $ketua = User::create([
                'name' => $data['nama_pendaftar'],
                'email' => $data['email'],
                'password' => $pendaftar->password,
            ]);
            $ketua->assignRole('ketua');
        } finally {
            tenancy()->end();
        }

        return $lembaga;
    }
}
