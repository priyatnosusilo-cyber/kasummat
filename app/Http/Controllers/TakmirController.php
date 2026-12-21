<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JabatanTakmir;
use App\Models\PengurusTakmir;
use App\Models\PeriodeTakmir;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TakmirController extends Controller
{
    public function index(Request $request): View
    {
        $periode = PeriodeTakmir::query()->orderByDesc('mulai')->get();
        $aktif = $periode->first(fn (PeriodeTakmir $p) => $p->selesai === null || $p->selesai->isFuture() || $p->selesai->isToday());

        $pengurus = $aktif
            ? PengurusTakmir::query()->where('periode_id', $aktif->id)->orderBy('mulai')->orderBy('id')->get()
            : collect();

        return view('takmir.index', [
            'periode' => $periode,
            'aktif' => $aktif,
            'pengurusAktif' => $pengurus->whereNull('selesai')->values(),
            'riwayat' => $pengurus->whereNotNull('selesai')->values(),
            'jabatan' => JabatanTakmir::query()->orderBy('urutan')->orderBy('nama')->get(),
            'bisaUbah' => (bool) $request->user()?->hasAnyRole(['ketua', 'sekretaris']),
        ]);
    }

    public function simpanPeriode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'mulai' => ['required', 'date'],
            'selesai' => ['nullable', 'date', 'after:mulai'],
            'sk_nomor' => ['nullable', 'string', 'max:80'],
            'sk_tanggal' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        PeriodeTakmir::create($data);

        return back()->with('ok', 'Periode kepengurusan disimpan.');
    }

    public function simpanPengurus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode_id' => ['required', 'exists:periode_takmir,id'],
            'jabatan_id' => ['required', Rule::exists('jabatan_takmir', 'id')->where('aktif', true)],
            'nama' => ['required', 'string', 'max:120'],
            'mulai' => ['required', 'date'],
        ]);

        $jabatan = JabatanTakmir::query()->whereKey($data['jabatan_id'])->value('nama');

        PengurusTakmir::create([
            'periode_id' => $data['periode_id'],
            'jabatan' => $jabatan,
            'nama' => $data['nama'],
            'mulai' => $data['mulai'],
        ]);

        return back()->with('ok', 'Pengurus ditambahkan.');
    }

    /**
     * Pergantian: pengurus lama diberi tanggal selesai (masuk riwayat), pengganti dicatat sebagai baris baru.
     */
    public function gantiPengurus(Request $request, PengurusTakmir $pengurus): RedirectResponse
    {
        $data = $request->validate([
            'selesai' => ['required', 'date', 'after_or_equal:'.$pengurus->mulai->toDateString()],
            'catatan' => ['nullable', 'string'],
        ]);

        $pengurus->update([
            'selesai' => $data['selesai'],
            'catatan' => trim(($pengurus->catatan ?? '')."\n".($data['catatan'] ?? '')) ?: null,
        ]);

        return back()->with('ok', $pengurus->nama.' dicatat selesai menjabat. Tambahkan penggantinya.');
    }

    public function simpanJabatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', 'unique:jabatan_takmir,nama'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        JabatanTakmir::create(['nama' => $data['nama'], 'urutan' => $data['urutan'] ?? 100, 'aktif' => true]);

        return back()->with('ok', 'Jabatan '.$data['nama'].' ditambahkan.');
    }

    public function ubahJabatan(Request $request, JabatanTakmir $jabatan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', Rule::unique('jabatan_takmir', 'nama')->ignore($jabatan->id)],
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        // Nama jabatan di data pengurus (termasuk riwayat) ikut diganti.
        if ($data['nama'] !== $jabatan->nama) {
            PengurusTakmir::query()->where('jabatan', $jabatan->nama)->update(['jabatan' => $data['nama']]);
        }

        $jabatan->update(['nama' => $data['nama'], 'urutan' => $data['urutan'], 'aktif' => (bool) ($data['aktif'] ?? false)]);

        return back()->with('ok', 'Jabatan diperbarui.');
    }

    public function hapusJabatan(JabatanTakmir $jabatan): RedirectResponse
    {
        if (PengurusTakmir::query()->where('jabatan', $jabatan->nama)->exists()) {
            return back()->withErrors(['jabatan' => 'Jabatan '.$jabatan->nama.' sudah dipakai pengurus. Nonaktifkan saja.']);
        }

        $jabatan->delete();

        return back()->with('ok', 'Jabatan dihapus.');
    }
}
