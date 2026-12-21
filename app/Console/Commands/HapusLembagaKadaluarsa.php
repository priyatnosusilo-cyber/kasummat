<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;

/** Menghapus lembaga yang masa tenggang hapusnya (30 hari) sudah lewat. Dijalankan terjadwal tiap hari. */
class HapusLembagaKadaluarsa extends Command
{
    protected $signature = 'lembaga:hapus-kadaluarsa';

    protected $description = 'Hapus lembaga yang masa tenggangnya sudah lewat, termasuk database-nya';

    public function handle(): int
    {
        $daftar = Tenant::query()
            ->whereNotNull('dihapus_pada')
            ->where('dihapus_pada', '<=', now())
            ->get();

        foreach ($daftar as $lembaga) {
            if ($lembaga->anak()->exists()) {
                $this->warn("Dilewati {$lembaga->id}: masih punya lembaga di bawahnya.");

                continue;
            }

            $lembaga->delete();
            $this->info("Dihapus {$lembaga->id}.");
        }

        if ($daftar->isEmpty()) {
            $this->info('Tidak ada lembaga yang melewati masa tenggang.');
        }

        return self::SUCCESS;
    }
}
