<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaKalender;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgendaKalenderController extends Controller
{
    /** Daftar agenda per bulan. Penambahan hanya lewat halaman Kalender; di sini hanya melihat dan menghapus. */
    public function index(Request $request): View
    {
        $bulan = $this->bulanDipilih($request->query('bulan'));

        return view('agenda.index', [
            'bulan' => $bulan,
            'sebelumnya' => $bulan->copy()->subMonth()->format('Y-m'),
            'berikutnya' => $bulan->copy()->addMonth()->format('Y-m'),
            'daftar' => AgendaKalender::query()
                ->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
                ->orderBy('tanggal')->orderBy('id')->get(),
            'jenis' => AgendaKalender::JENIS,
            'bisaUbah' => (bool) $request->user()?->hasAnyRole(['ketua', 'sekretaris']),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(AgendaKalender::JENIS))],
        ]);

        AgendaKalender::create($data);

        return redirect()
            ->route('kalender', ['bulan' => Carbon::parse($data['tanggal'])->format('Y-m')])
            ->with('ok', 'Agenda ditambahkan ke kalender.');
    }

    public function hapus(AgendaKalender $agenda): RedirectResponse
    {
        $bulan = $agenda->tanggal->format('Y-m');
        $agenda->delete();

        return redirect()->route('agenda.daftar', ['bulan' => $bulan])->with('ok', 'Agenda dihapus.');
    }

    /** Agenda per tanggal untuk tampilan kalender bulanan. @return array<string, array<int, array{judul: string, jenis: string, kunci: string}>> */
    public static function untukRentang(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        return AgendaKalender::query()
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('id')
            ->get()
            ->groupBy(fn (AgendaKalender $a) => $a->tanggal->toDateString())
            ->map(fn ($grup) => $grup->map(fn (AgendaKalender $a) => ['judul' => $a->judul, 'jenis' => AgendaKalender::JENIS[$a->jenis] ?? $a->jenis, 'kunci' => $a->jenis])->values()->all())
            ->all();
    }

    private function bulanDipilih(?string $nilai): CarbonInterface
    {
        if ($nilai !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1) {
            return Carbon::createFromFormat('Y-m', $nilai)->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
