<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AbsenGuru;
use App\Models\Guru;
use App\Support\PengaturanLembaga;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Layar absen untuk HP bersama, dibuka lewat tautan rahasia tanpa login.
 * Hanya bisa menandai hadir hari ini; izin, sakit, dan koreksi lewat pengurus.
 */
class AbsenGuruController extends Controller
{
    public function layar(string $token): View
    {
        $this->periksa($token);

        return view('santri.absen-layar', [
            'token' => $token,
            'namaLembaga' => tenant()?->nama,
            'guru' => Guru::query()->where('aktif', true)->orderBy('nama')->get(),
            'absen' => AbsenGuru::query()->whereDate('tanggal', today())->get()->keyBy('guru_id'),
        ]);
    }

    public function hadir(string $token, int $guru): RedirectResponse
    {
        $this->periksa($token);
        $orang = Guru::query()->where('aktif', true)->findOrFail($guru);

        // Tekanan kedua tidak mengubah jam datang yang sudah tercatat.
        $catatan = AbsenGuru::query()->createOrFirst(
            ['guru_id' => $orang->id, 'tanggal' => today()->toDateString()],
            ['status' => 'hadir', 'jam' => now()->format('H:i'), 'sumber' => 'tautan'],
        );
        $pesan = $catatan->wasRecentlyCreated
            ? $orang->nama.' tercatat hadir pukul '.$catatan->jamPendek().'.'
            : $orang->nama.' sudah tercatat hari ini.';

        return redirect()->route('absen.layar', ['token' => $token])->with('ok', $pesan);
    }

    private function periksa(string $token): void
    {
        $berlaku = (string) PengaturanLembaga::get('absen_token', '');
        abort_unless($berlaku !== '' && hash_equals($berlaku, $token), 404);
    }
}
