<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\StatistikPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Halaman utama KasUmmat (tanpa lembaga dipilih): perkenalan, angka ringkas, kontak, dan pintu masuk. */
class PusatController extends Controller
{
    public function index(StatistikPublik $statistik): View
    {
        return view('pusat', [
            'stat' => $statistik->ambil(),
            'pendaftaranTerbuka' => (bool) config('pendaftaran.terbuka'),
        ]);
    }

    /** Dari kode lembaga ke halaman masuk lembaga itu. Pesan galat sengaja sama untuk semua kegagalan. */
    public function masuk(Request $request): RedirectResponse
    {
        $kode = Str::lower(trim((string) $request->query('kode', '')));

        $ada = $kode !== ''
            && preg_match('/^[a-z0-9-]{1,60}$/', $kode) === 1
            && Tenant::query()->whereKey($kode)->whereNull('dihapus_pada')->exists();

        if (! $ada) {
            return redirect()->to(route('pusat').'#masuk')
                ->withErrors(['kode' => 'Kode lembaga tidak ditemukan. Mintalah tautan yang tepat kepada pengurus.'])
                ->withInput();
        }

        return redirect()->route('masuk', ['tenant' => $kode]);
    }
}
