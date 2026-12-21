<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Angka ringkas untuk halaman utama (tanpa login). Hanya jumlah keseluruhan: tidak ada nama
 * lembaga, nama orang, maupun nominal uang. Dihitung dari semua lembaga lalu disimpan satu jam.
 *
 * Selama lembaga yang bergabung masih di bawah ambang, halaman menampilkan target satu tahun
 * ke depan (bertanda bintang), bukan angka sebenarnya.
 */
final class StatistikPublik
{
    /** Jumlah lembaga minimal sebelum angka sebenarnya ditampilkan. */
    public const AMBANG = 5;

    public const KUNCI = 'statistik-publik';

    /** Target satu tahun ke depan, dipakai selama angka sebenarnya belum layak tampil. */
    public const TARGET = ['lembaga' => 12, 'guru' => 48, 'jamaah' => 1240, 'kuitansi' => 3560];

    /**
     * @return array{target: bool, lembaga: int, guru: int, jamaah: int, kuitansi: int}
     */
    public function ambil(): array
    {
        return Cache::remember(self::KUNCI, now()->addHour(), function (): array {
            $nyata = $this->hitung();

            if ($nyata['lembaga'] < self::AMBANG) {
                return ['target' => true] + self::TARGET;
            }

            return ['target' => false] + $nyata;
        });
    }

    public function lupakan(): void
    {
        Cache::forget(self::KUNCI);
    }

    /** @return array{lembaga: int, guru: int, jamaah: int, kuitansi: int} */
    public function hitung(): array
    {
        $total = ['lembaga' => 0, 'guru' => 0, 'jamaah' => 0, 'kuitansi' => 0];

        $lembaga = Tenant::query()->whereNull('dihapus_pada')->get();

        foreach ($lembaga as $tenant) {
            $total['lembaga']++;

            try {
                $tenant->run(function () use (&$total): void {
                    $total['guru'] += $this->jumlah('guru', ['aktif' => true]);
                    $total['jamaah'] += $this->jumlah('jamaah', ['aktif' => true]);
                    $total['kuitansi'] += $this->jumlah('kuitansi', ['status' => 'aktif']);
                });
            } catch (Throwable $e) {
                // Satu lembaga yang bermasalah tidak boleh merusak halaman utama.
                report($e);
            }
        }

        return $total;
    }

    /** @param array<string, mixed> $where */
    private function jumlah(string $tabel, array $where): int
    {
        if (! Schema::hasTable($tabel)) {
            return 0;
        }

        return (int) DB::table($tabel)->where($where)->count();
    }
}
