<?php

use App\Console\Commands\HapusLembagaKadaluarsa;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Masa tenggang hapus lembaga 30 hari; database dihapus setelah lewat.
Schedule::command(HapusLembagaKadaluarsa::class)->dailyAt('02:00');
