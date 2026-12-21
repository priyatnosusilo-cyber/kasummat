<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AbsenGuru;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\KelasSantri;
use App\Support\PengaturanLembaga;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Data guru TPQ dan absen datang yang diisi pengurus. */
class GuruController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $this->tanggal($request->query('tanggal'));
        $absen = AbsenGuru::query()->whereDate('tanggal', $tanggal)->get()->keyBy('guru_id');
        $guru = Guru::query()->with('kelas')->withCount('absen')->orderBy('nama')->get();
        $bisaUbah = (bool) $request->user()?->hasAnyRole(['ketua', 'sekretaris']);
        $token = $bisaUbah ? PengaturanLembaga::get('absen_token') : null;

        return view('santri.guru', [
            'tanggal' => $tanggal,
            'guru' => $guru,
            // Yang nonaktif tetap tampil bila sudah punya catatan di hari itu.
            'hariIni' => $guru->filter(fn (Guru $g) => $g->aktif || $absen->has($g->id))->values(),
            'absen' => $absen,
            'kelas' => KelasSantri::query()->orderBy('urutan')->orderBy('nama')->get(),
            'bisaUbah' => $bisaUbah,
            'tautan' => $token ? route('absen.layar', ['token' => $token]) : null,
        ]);
    }

    public function rekap(Request $request): View
    {
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')
            : now()->startOfMonth();
        $absen = AbsenGuru::query()
            ->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->orderBy('tanggal')->get();
        $perGuru = $absen->groupBy('guru_id')->map(fn ($baris) => $baris->keyBy(fn (AbsenGuru $a) => $a->tanggal->toDateString()));

        return view('santri.guru-rekap', [
            'bulan' => $bulan,
            // Hanya hari yang ada catatannya, yaitu hari mengajar.
            'hari' => $absen->map(fn (AbsenGuru $a) => $a->tanggal->toDateString())->unique()->values(),
            'guru' => Guru::query()->orderBy('nama')->get()->filter(fn (Guru $g) => $g->aktif || $perGuru->has($g->id))->values(),
            'perGuru' => $perGuru,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $guru = Guru::create($this->validasi($request) + ['aktif' => true]);

        return back()->with('ok', 'Guru '.$guru->nama.' ditambahkan.');
    }

    public function perbarui(Request $request, Guru $guru): RedirectResponse
    {
        $guru->update($this->validasi($request) + ['aktif' => $request->boolean('aktif')]);

        return back()->with('ok', 'Data '.$guru->nama.' disimpan.');
    }

    public function hapus(Guru $guru): RedirectResponse
    {
        if ($guru->absen()->exists()) {
            return back()->withErrors(['guru' => $guru->nama.' sudah punya catatan absen. Hilangkan centang Aktif saja.']);
        }
        $guru->delete();

        return back()->with('ok', 'Guru dihapus.');
    }

    /** Menyimpan hanya baris yang diubah, supaya absen yang masuk dari HP bersama tidak tertimpa. */
    public function simpanAbsen(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => ['nullable', Rule::in(array_keys(AbsenGuru::STATUS))],
            'jam' => ['nullable', 'array'],
            'jam.*' => ['nullable', 'date_format:H:i'],
            'lama' => ['nullable', 'array'],
        ]);
        $tanggal = Carbon::parse($data['tanggal']);
        $diubah = 0;

        foreach (Guru::query()->whereIn('id', array_keys($data['status']))->get() as $guru) {
            $status = $data['status'][$guru->id] ?? null;
            $jam = $status === 'hadir' ? ($data['jam'][$guru->id] ?? null) : null;
            if (($status ?? '').'|'.($jam ?? '') === (string) ($data['lama'][$guru->id] ?? '|')) {
                continue;
            }

            $catatan = AbsenGuru::query()->where('guru_id', $guru->id)->whereDate('tanggal', $tanggal)->first();
            if (! $status) {
                $catatan?->delete();
            } else {
                // Hadir tanpa jam: pakai jam sekarang kalau mengisi hari ini.
                $jam ??= $status === 'hadir' && $tanggal->isToday() ? now()->format('H:i') : null;
                AbsenGuru::query()->updateOrCreate(
                    ['id' => $catatan?->id],
                    ['guru_id' => $guru->id, 'tanggal' => $tanggal->toDateString(), 'status' => $status, 'jam' => $jam, 'sumber' => 'staf', 'dibuat_oleh' => $request->user()?->id],
                );
            }
            $diubah++;
        }

        AuditLog::catat($request->user()?->id, 'absen', 'absen_guru', null, ['tanggal' => $tanggal->toDateString(), 'diubah' => $diubah]);

        return redirect()->route('santri.guru', ['tanggal' => $tanggal->toDateString()])->with('ok', 'Absen disimpan.');
    }

    /** Tautan baru mematikan tautan lama. */
    public function buatTautan(Request $request): RedirectResponse
    {
        PengaturanLembaga::set('absen_token', Str::random(40));
        AuditLog::catat($request->user()?->id, 'buat', 'tautan_absen', null, []);

        return back()->with('ok', 'Tautan absen dibuat. Tautan lama tidak berlaku lagi.');
    }

    public function matikanTautan(Request $request): RedirectResponse
    {
        PengaturanLembaga::set('absen_token', '');
        AuditLog::catat($request->user()?->id, 'matikan', 'tautan_absen', null, []);

        return back()->with('ok', 'Tautan absen dimatikan.');
    }

    /** @return array{nama: string, telp: ?string, kelas_id: ?int} */
    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'telp' => ['nullable', 'string', 'max:30'],
            'kelas_id' => ['nullable', Rule::exists('kelas_santri', 'id')],
        ]);

        return ['nama' => Str::squish($data['nama']), 'telp' => $data['telp'] ?? null, 'kelas_id' => ($data['kelas_id'] ?? null) ? (int) $data['kelas_id'] : null];
    }

    /** Tanggal yang dilihat; tidak boleh di masa depan. */
    private function tanggal(?string $nilai): Carbon
    {
        if ($nilai !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1) {
            $tanggal = Carbon::parse($nilai);

            return $tanggal->isFuture() ? today() : $tanggal;
        }

        return today();
    }
}
