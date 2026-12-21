<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * Dipasang setelah InitializeTenancyByPath. Membuat tautan rute otomatis
 * membawa parameter {tenant}, dan membagikan data lembaga ke semua view.
 */
class BagikanLembaga
{
    public function handle(Request $request, Closure $next)
    {
        $lembaga = tenant();

        URL::defaults(['tenant' => $lembaga->getTenantKey()]);
        View::share('lembaga', $lembaga);

        return $next($request);
    }
}
