<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\KunciHp;
use App\Services\KunciHpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasukController extends Controller
{
    public function create(): View
    {
        return view('masuk');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data, $request->boolean('ingat'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        if (Auth::user()->nonaktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi ketua.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    /** Keluar. Bila masuk lewat Kunci HP, kuncinya ikut dicabut: HP ini tidak masuk sendiri lagi. */
    public function destroy(Request $request, KunciHpService $kunciHp): RedirectResponse
    {
        $id = $request->session()->get(KunciHpService::SESI);
        if ($id !== null && ($kunci = KunciHp::query()->find($id)) !== null) {
            $kunciHp->cabut($kunci, 'keluar', $request->user()?->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $respons = redirect()->route('masuk');

        return $request->hasCookie(KunciHpService::COOKIE) ? $respons->withCookie($kunciHp->lupakanCookie()) : $respons;
    }
}
