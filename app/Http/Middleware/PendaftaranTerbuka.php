<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pendaftaran lembaga hanya bisa dibuka bila PENDAFTARAN_TERBUKA=true (config/pendaftaran.php). */
class PendaftaranTerbuka
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('pendaftaran.terbuka'), 404);

        return $next($request);
    }
}
