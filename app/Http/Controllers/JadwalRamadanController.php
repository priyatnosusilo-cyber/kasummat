<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JadwalIbadah;
use App\Models\PetugasIbadah;
use App\Support\HalamanPublik;
use App\Support\JadwalRamadan;
use App\Support\JenisIbadah;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Jadwal harian Ramadan: imam subuh, magrib, tarawih, serta kajian dan kultum. Satu tabel 30 hari. */
class JadwalRamadanController extends Controller
{
    public function index(Request $request): View
    {
        $p = $this->periode($request->query('tahun'));

        return view('jadwal-ibadah.ramadan', [
            'p' => $p,
            'jadwal' => $this->jadwal($p),
            'petugas' => PetugasIbadah::query()->orderBy('nama')->get(),
            'bisaUbah' => $this->bisaUbah($request),
        ]);
    }

    /** Halaman jamaah: jadwal lengkap, hanya nama dan tema. */
    public function publik(): View
    {
        abort_unless(HalamanPublik::tampil('ramadan'), 404);
        $p = JadwalRamadan::periode() ?? abort(404);

        return view('jamaah.ramadan', ['p' => $p, 'jadwal' => $this->jadwal($p), 'namaLembaga' => tenant()?->nama]);
    }

    /** Menyimpan hanya sel yang diubah, supaya formulir lama tidak menimpa isian orang lain. */
    public function simpan(Request $request): RedirectResponse
    {
        $p = $this->periode($request->input('tahun'));
        $data = $request->validate([
            'petugas' => ['nullable', 'array'],
            'petugas.*' => ['array'],
            'petugas.*.*' => ['nullable', Rule::exists('petugas_ibadah', 'id')],
            'lama' => ['required', 'array'],
        ]);

        $diubah = 0;
        foreach ((array) $data['lama'] as $tanggal => $perJenis) {
            if (! $this->dalamPeriode($p, (string) $tanggal)) {
                continue;
            }
            foreach ((array) $perJenis as $jenis => $lama) {
                if (! isset(JenisIbadah::RAMADAN[$jenis])) {
                    continue;
                }
                $petugasId = ($data['petugas'][$tanggal][$jenis] ?? null) ?: null;
                if ((string) $petugasId === (string) $lama) {
                    continue;
                }

                if ($petugasId === null) {
                    JadwalIbadah::query()->whereDate('tanggal', $tanggal)->where('jenis', $jenis)->delete();
                } else {
                    JadwalIbadah::query()->updateOrCreate(['tanggal' => $tanggal, 'jenis' => $jenis], ['petugas_id' => $petugasId]);
                }
                $diubah++;
            }
        }

        return redirect()->route('jadwal-ibadah.ramadan', ['tahun' => $p['th']])->with('ok', $diubah.' isian disimpan.');
    }

    /** Isi cepat: satu orang untuk rentang tanggal, atau beberapa orang bergiliran. Isian yang sudah ada dilewati kecuali diminta ditimpa. */
    public function isi(Request $request): RedirectResponse
    {
        $p = $this->periode($request->input('tahun'));
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(JenisIbadah::RAMADAN))],
            'dari' => ['required', 'date'],
            'sampai' => ['required', 'date', 'after_or_equal:dari'],
            'petugas' => ['required', 'array', 'min:1'],
            'petugas.*' => [Rule::exists('petugas_ibadah', 'id')],
            'timpa' => ['nullable', 'boolean'],
        ], ['petugas.required' => 'Pilih minimal satu petugas.']);

        $dari = Carbon::parse($data['dari'])->startOfDay();
        $sampai = Carbon::parse($data['sampai'])->startOfDay();
        if ($dari->lt($p['awal']) || $sampai->gt($p['akhir'])) {
            throw ValidationException::withMessages(['dari' => 'Tanggal harus di dalam Ramadan ('.$p['awal']->format('d/m/Y').' sampai '.$p['akhir']->format('d/m/Y').').']);
        }

        // Urutan giliran mengikuti urutan nama di daftar, bukan urutan klik.
        $urutan = PetugasIbadah::query()->whereIn('id', $data['petugas'])->orderBy('nama')->pluck('id')->all();
        $terisi = 0;
        for ($tanggal = $dari->copy(), $i = 0; $tanggal->lte($sampai); $tanggal->addDay(), $i++) {
            $ada = JadwalIbadah::query()->whereDate('tanggal', $tanggal->toDateString())->where('jenis', $data['jenis'])->first();
            if ($ada?->petugas_id !== null && ! $request->boolean('timpa')) {
                continue;
            }
            JadwalIbadah::query()->updateOrCreate(
                ['tanggal' => $tanggal->toDateString(), 'jenis' => $data['jenis']],
                ['petugas_id' => $urutan[$i % count($urutan)]],
            );
            $terisi++;
        }

        return redirect()->route('jadwal-ibadah.ramadan', ['tahun' => $p['th']])
            ->with('ok', JenisIbadah::label($data['jenis']).': '.$terisi.' hari terisi.');
    }

    /** @return array{th: int, awal: Carbon, akhir: Carbon, hari: int, pasti: bool} */
    private function periode(mixed $tahun): array
    {
        $th = is_string($tahun) && preg_match('/^1[34]\d{2}$/', $tahun) === 1 ? (int) $tahun : null;

        return JadwalRamadan::periode($th) ?? abort(404, 'Ramadan tahun ini tidak ada di tabel kalender.');
    }

    /** @return \Illuminate\Support\Collection<string, JadwalIbadah> kunci "tanggal|jenis" */
    private function jadwal(array $p): \Illuminate\Support\Collection
    {
        return JadwalIbadah::query()->with('petugas')
            ->whereBetween('tanggal', [$p['awal']->toDateString(), $p['akhir']->toDateString()])
            ->whereIn('jenis', array_keys(JenisIbadah::RAMADAN))
            ->get()->keyBy(fn (JadwalIbadah $j) => $j->tanggal->toDateString().'|'.$j->jenis);
    }

    private function dalamPeriode(array $p, string $tanggal): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1
            && $tanggal >= $p['awal']->toDateString() && $tanggal <= $p['akhir']->toDateString();
    }

    private function bisaUbah(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'petugas-jadwal']);
    }
}
