<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\KunciHp;
use App\Services\KunciHpService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kunci HP di setiap halaman lembaga:
 * - belum masuk tapi HP ini berkunci: masuk sebagai pemiliknya;
 * - masuk lewat kunci yang lalu dicabut ketua: langsung keluar;
 * - masih masuk dan ketua menandai "ingat HP yang sudah masuk": pasang kunci di HP ini.
 */
class MasukKunciHp
{
    public function __construct(private readonly KunciHpService $kunciHp)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $sesi = $request->session();

        if (Auth::check()) {
            $id = $sesi->get(KunciHpService::SESI);

            if ($id !== null) {
                $kunci = KunciHp::query()->find($id);

                if ($kunci === null || ! $kunci->aktif() || $kunci->user_id !== Auth::id()) {
                    Auth::logout();
                    $sesi->invalidate();
                    $sesi->regenerateToken();

                    return redirect()
                        ->route('masuk', ['tenant' => tenant()?->getTenantKey()])
                        ->withErrors(['email' => 'Kunci HP ini sudah dicabut. Minta tautan masuk baru ke ketua.'])
                        ->withCookie($this->kunciHp->lupakanCookie());
                }

                $this->kunciHp->sentuh($kunci);

                return $next($request);
            }

            $pengguna = Auth::user();
            $tunggu = KunciHpService::boleh($pengguna)
                ? KunciHp::query()->where('user_id', $pengguna->id)->where('cara', 'otomatis')->menunggu()->first()
                : null;

            if ($tunggu === null) {
                return $next($request);
            }

            $cookie = $this->kunciHp->pasang($tunggu, $request);
            $sesi->put(KunciHpService::SESI, $tunggu->id);

            return $this->denganCookie($next($request), $cookie);
        }

        if (! $request->hasCookie(KunciHpService::COOKIE)) {
            return $next($request);
        }

        $kunci = $this->kunciHp->dariCookie($request);

        if ($kunci === null) {
            return $this->denganCookie($next($request), $this->kunciHp->lupakanCookie());
        }

        Auth::login($kunci->user);
        $sesi->regenerate();
        $sesi->put(KunciHpService::SESI, $kunci->id);
        $this->kunciHp->sentuh($kunci);

        return $next($request);
    }

    private function denganCookie(Response $respons, Cookie $cookie): Response
    {
        $respons->headers->setCookie($cookie);

        return $respons;
    }
}
