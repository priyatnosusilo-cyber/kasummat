<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Rute hanya bisa dibuka bila salah satu modul yang disebut aktif, mis. 'modul:B1' atau 'modul:D1,D2'.
 */
class ModulAktif
{
    public function handle(Request $request, Closure $next, string ...$kode)
    {
        $lembaga = tenant();

        abort_unless($lembaga !== null && collect($kode)->contains(fn (string $k) => $lembaga->punyaModul($k)), 404);

        return $next($request);
    }
}
