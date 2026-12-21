<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\Middleware\InitializeTenancyByPath;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Lembaga yang tidak dikenal di /l/{kode} cukup 404, bukan galat server.
        InitializeTenancyByPath::$onFail = static fn () => abort(404);

        // Hari pertama pekan ditulis Ahad (bukan Minggu) di semua tanggal yang tampil.
        $penerjemah = \Carbon\Carbon::getTranslator();
        $semula = $penerjemah->getLocale();
        $penerjemah->setLocale('id');
        $penerjemah->setTranslations([
            'weekdays' => ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            'weekdays_short' => ['Ahd', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
            'weekdays_min' => ['Ahd', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        ]);
        $penerjemah->setLocale($semula);
    }
}
