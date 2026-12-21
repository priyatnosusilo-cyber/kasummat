<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TabAkses;
use Closure;
use Illuminate\Http\Request;

/** Hanya pengguna yang diberi akses ke tab tertentu (lihat App\Support\TabAkses). */
class TabAksesMiddleware
{
    public function handle(Request $request, Closure $next, string $tab)
    {
        abort_unless(TabAkses::boleh($request->user(), $tab), 403);

        return $next($request);
    }
}
