<?php

use App\Http\Middleware\BagikanLembaga;
use App\Http\Middleware\ModulAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'modul' => ModulAktif::class,
            'role' => RoleMiddleware::class,
            'lembaga' => BagikanLembaga::class,
            'tab' => \App\Http\Middleware\TabAksesMiddleware::class,
        ]);

        // Layar absen di HP bersama terbuka berjam-jam; pengamannya tautan rahasia, bukan token sesi.
        $middleware->validateCsrfTokens(except: ['l/*/absen-guru/*']);

        // Laravel mengurutkan ulang middleware menurut prioritas, sehingga `auth` berjalan lebih dulu dari
        // middleware kelompok lembaga. Isolasi sesi dan Kunci HP harus mendahuluinya: HP berkunci masuk
        // dulu, baru diperiksa `auth`. Isolasi sesi lebih dulu supaya tidak mengeluarkan yang baru masuk.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\IsolasiSesi::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\MasukKunciHp::class,
        );

        // Tamu yang belum masuk dikirim ke halaman masuk lembaga.
        $middleware->redirectGuestsTo(fn () => route('masuk', ['tenant' => tenant()?->getTenantKey()]));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
