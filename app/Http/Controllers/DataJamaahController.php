<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Jamaah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Daftar jamaah lembaga, dipakai untuk penabung qurban dan pilihan donatur. */
class DataJamaahController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        return view('data-jamaah.index', [
            'daftar' => Jamaah::query()
                ->when($cari !== '', fn ($q) => $q->where('nama', 'like', '%'.$cari.'%'))
                ->orderBy('nama')->get(),
            'cari' => $cari,
            'bisaUbah' => (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara', 'sekretaris']),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:60'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:120'],
        ]);

        Jamaah::create($data + ['aktif' => true]);

        return back()->with('ok', 'Jamaah '.$data['nama'].' ditambahkan.');
    }
}
