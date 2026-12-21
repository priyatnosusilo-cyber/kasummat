<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Akun pengguna yang sedang masuk (semua peran): ganti kata sandi sendiri. */
class AkunController extends Controller
{
    public function sandi(): View
    {
        return view('akun.sandi');
    }

    public function ubahSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.current_password' => 'Kata sandi lama tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $pengguna = $request->user();
        $pengguna->update(['password' => $data['password']]);
        $pengguna->setRememberToken(Str::random(60));
        $pengguna->save();

        return redirect()->route('akun.sandi')->with('ok', 'Kata sandi diganti.');
    }
}
