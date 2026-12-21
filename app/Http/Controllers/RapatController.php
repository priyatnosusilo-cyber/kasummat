<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Rapat;
use App\Models\TindakLanjut;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ringkasan rapat (C2). Dilihat semua pengurus; diisi ketua dan sekretaris. */
class RapatController extends Controller
{
    public function index(): View
    {
        return view('rapat.index', [
            'daftar' => Rapat::query()->withCount(['tindakLanjut as terbuka' => fn ($q) => $q->where('status', '!=', 'selesai')])
                ->orderByDesc('tanggal')->get(),
        ]);
    }

    public function baru(): View
    {
        return view('rapat.form', ['rapat' => new Rapat(['tanggal' => now()->toDateString()])]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $rapat = Rapat::create($this->validasi($request));

        return redirect()->route('rapat.lihat', $rapat)->with('ok', 'Ringkasan rapat disimpan. Tambahkan tindak lanjut di bawah.');
    }

    public function lihat(Rapat $rapat): View
    {
        return view('rapat.lihat', [
            'rapat' => $rapat->load('tindakLanjut'),
            'bisaUbah' => (bool) request()->user()?->hasAnyRole(['ketua', 'sekretaris']),
            'status' => TindakLanjut::STATUS,
        ]);
    }

    public function tindakLanjutSimpan(Request $request, Rapat $rapat): RedirectResponse
    {
        $data = $request->validate([
            'uraian' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'tenggat' => ['nullable', 'date'],
        ]);

        $rapat->tindakLanjut()->create($data + ['status' => 'belum']);

        return back()->with('ok', 'Tindak lanjut ditambahkan.');
    }

    public function tindakLanjutStatus(Request $request, TindakLanjut $tindakLanjut): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(TindakLanjut::STATUS))]]);

        $tindakLanjut->update($data);

        return back()->with('ok', 'Status tindak lanjut diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:150'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'peserta' => ['nullable', 'string', 'max:2000'],
            'keputusan' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
