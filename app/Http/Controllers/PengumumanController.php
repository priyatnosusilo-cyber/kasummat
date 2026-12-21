<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PengumumanController extends Controller
{
    public function index(): View
    {
        return view('pengumuman.index', [
            'daftar' => Pengumuman::query()->orderByDesc('id')->get(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
            'tampil_mulai' => ['nullable', 'date'],
            'tampil_sampai' => ['nullable', 'date', 'after_or_equal:tampil_mulai'],
        ]);

        Pengumuman::create($data + ['aktif' => true, 'dibuat_oleh' => $request->user()?->id]);

        return back()->with('ok', 'Pengumuman disimpan.');
    }

    public function ubahStatus(Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->update(['aktif' => ! $pengumuman->aktif]);

        return back()->with('ok', $pengumuman->aktif ? 'Pengumuman ditampilkan lagi.' : 'Pengumuman disembunyikan.');
    }
}
