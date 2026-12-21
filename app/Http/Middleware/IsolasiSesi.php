<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Semua lembaga berbagi satu domain, jadi satu sesi bisa terbawa dari lembaga ke lembaga.
 * Bila pengguna sedang masuk di lembaga lain, sesi dibersihkan dan dialihkan ke halaman masuk
 * lembaga yang dituju. Halaman publik (mis. kalender) tetap bisa dibuka tanpa login.
 */
class IsolasiSesi
{
    private const KUNCI = '_lembaga_kode';

    public function handle(Request $request, Closure $next)
    {
        $kode = tenant()?->getTenantKey();

        if ($request->session()->get(self::KUNCI) === $kode) {
            return $next($request);
        }

        $masihMasukDiLembagaLain = Auth::check();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->put(self::KUNCI, $kode);
        // Token CSRF dibuat ulang di sini; tanpa ini, kunjungan pertama ke halaman masuk
        // memuat token kosong dan kirim masuk gagal dengan "Page Expired".
        $request->session()->regenerateToken();

        if ($masihMasukDiLembagaLain && ! $request->routeIs('masuk', 'masuk.simpan')) {
            return redirect()->route('masuk', ['tenant' => $kode]);
        }

        return $next($request);
    }
}
