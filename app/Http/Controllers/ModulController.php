<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Modul;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ModulController extends Controller
{
    public function index(): View
    {
        $lembaga = tenant();

        return view('pengaturan.modul', [
            'katalog' => collect(config('modul'))
                ->only(Modul::dapatDiatur())
                ->map(fn (array $m, string $kode) => $m + ['kode' => $kode, 'aktif' => $lembaga->punyaModul($kode)]),
        ]);
    }

    /**
     * Mematikan modul hanya menyembunyikan menu dan rute; data tidak dihapus.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modul' => ['nullable', 'array'],
            'modul.*' => ['string', Rule::in(Modul::dapatDiatur())],
        ]);

        $pilihan = array_values(array_unique($data['modul'] ?? []));

        $galat = Modul::galatSyarat($pilihan);
        if ($galat !== []) {
            return back()->withErrors(['modul' => $galat]);
        }

        tenant()->update(['modul' => $pilihan]);

        return back()->with('ok', 'Pengaturan modul disimpan.');
    }
}
