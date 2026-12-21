<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JadwalIbadah;
use App\Models\PetugasIbadah;
use App\Services\JadwalIbadahService;
use App\Support\JenisIbadah;
use App\Support\KalenderKhgt;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalIbadahController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = $this->bulanDipilih($request->query('bulan'));
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();

        // Satu baris per pekan (Senin sampai Ahad) yang memuat tanggal 1 atau Senin di bulan ini.
        $mulai = $awal->copy()->startOfWeek(Carbon::MONDAY);
        $kalender = new KalenderKhgt();

        $jadwal = JadwalIbadah::query()
            ->with(['petugas', 'pengganti'])
            ->whereBetween('tanggal', [$mulai->toDateString(), $akhir->copy()->addDays(7)->toDateString()])
            ->get()
            ->keyBy(fn (JadwalIbadah $j) => $j->tanggal->toDateString().'|'.$j->jenis);

        $baris = [];
        for ($senin = $mulai->copy(); $senin->lte($akhir); $senin = $senin->copy()->addWeek()) {
            $jumat = $senin->copy()->addDays(4);
            $sel = [];
            foreach (array_keys(JenisIbadah::DAFTAR) as $jenis) {
                $tanggal = JenisIbadah::tanggalTugas($jenis, $senin);
                $sel[$jenis] = $jadwal[$tanggal->toDateString().'|'.$jenis] ?? false;
            }

            $baris[] = [
                'senin' => $senin->copy(),
                'jumat' => $jumat,
                'pasaranSenin' => $kalender->pasaran($senin),
                'pasaranJumat' => $kalender->pasaran($jumat),
                'sel' => $sel,
            ];
        }

        return view('jadwal-ibadah.index', [
            'bulan' => $bulan,
            'baris' => $baris,
            'sebelumnya' => $bulan->copy()->subMonth()->format('Y-m'),
            'berikutnya' => $bulan->copy()->addMonth()->format('Y-m'),
            'petugas' => PetugasIbadah::query()->orderBy('nama')->get(),
            'bisaUbah' => $this->bisaUbah($request),
        ]);
    }

    public function buat(Request $request, JadwalIbadahService $layanan): RedirectResponse
    {
        $bulan = $this->bulanDipilih($request->input('bulan'));
        $dibuat = $layanan->buatBulan($bulan);

        $pesan = $dibuat > 0
            ? $dibuat.' jadwal dibuat untuk '.$bulan->translatedFormat('F Y').'.'
            : 'Tidak ada jadwal baru. Tambahkan petugas aktif atau semua tanggal sudah terisi.';

        return redirect()->route('jadwal-ibadah', ['bulan' => $bulan->format('Y-m')])->with('ok', $pesan);
    }

    public function ubahForm(JadwalIbadah $jadwal): View
    {
        return view('jadwal-ibadah.ubah', [
            'jadwal' => $jadwal,
            'petugas' => PetugasIbadah::query()->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function ubah(Request $request, JadwalIbadah $jadwal): RedirectResponse
    {
        $data = $request->validate([
            'petugas_id' => ['nullable', Rule::exists('petugas_ibadah', 'id')],
            'pengganti_id' => ['nullable', Rule::exists('petugas_ibadah', 'id')],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $jadwal->update($data);

        return redirect()
            ->route('jadwal-ibadah', ['bulan' => $jadwal->tanggal->format('Y-m')])
            ->with('ok', 'Jadwal '.JenisIbadah::label($jadwal->jenis).' disimpan.');
    }

    public function simpanPetugas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:60'],
        ]);

        PetugasIbadah::create($data + ['aktif' => true]);

        return back()->with('ok', 'Petugas ditambahkan.');
    }

    public function ubahStatusPetugas(PetugasIbadah $petugas): RedirectResponse
    {
        // Petugas yang dinonaktifkan tidak dihapus, jadi jadwal lama tetap utuh.
        $petugas->update(['aktif' => ! $petugas->aktif]);

        return back()->with('ok', $petugas->nama.($petugas->aktif ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function bisaUbah(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'petugas-jadwal']);
    }

    private function bulanDipilih(?string $nilai): CarbonInterface
    {
        if ($nilai !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1) {
            return Carbon::createFromFormat('Y-m', $nilai)->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
