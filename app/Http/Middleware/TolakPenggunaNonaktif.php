<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pengguna yang dinonaktifkan ketua langsung keluar, juga bila sesinya masih terbuka atau memakai "ingat saya". */
class TolakPenggunaNonaktif
{
    public function handle(Request $request, Closure $next)
    {
        $pengguna = Auth::user();

        if ($pengguna !== null && $pengguna->nonaktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('masuk', ['tenant' => tenant()?->getTenantKey()])
                ->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi ketua.']);
        }

        return $next($request);
    }
}
