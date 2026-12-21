<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SimpanBerkas;
use App\Models\ZakatFitrah;
use App\Services\KuitansiService;
use App\Support\PengaturanLembaga;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Buku zakat fitrah (B4). Saldo zakat terpisah dari kas umum dan tidak pernah dipindahkan ke sana.
 * Penerimaan membuat kuitansi zakat; setoran ke penyalur dicatat dengan tanggal, jumlah, dan bukti setor.
 */
class ZakatController extends Controller
{
    public function __construct(private readonly KuitansiService $kuitansi)
    {
    }

    public function index(Request $request): View
    {
        $daftar = ZakatFitrah::query()->with('kuitansi')->orderByDesc('tanggal')->orderByDesc('id')->get();

        return view('zakat.index', [
            'daftar' => $daftar,
            'saldo' => $this->saldo(),
            'penerimaan' => (int) ZakatFitrah::query()->where('jenis', 'penerimaan')->sum('nilai'),
            'setoran' => (int) ZakatFitrah::query()->where('jenis', 'setoran')->sum('nilai'),
            'penyalur' => tenant()?->penyalur ?? PengaturanLembaga::get('penyalur', 'KLL Sukorejo'),
            'nomorMandat' => tenant()?->nomor_mandat,
            'bisaCatat' => (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']),
            'bisaSetor' => (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara']),
        ]);
    }

    public function simpanPenerimaan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'muzakki' => ['required', 'string', 'max:120'],
            'jumlah_jiwa' => ['required', 'integer', 'min:1', 'max:999'],
            'nilai' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $kuitansi = $this->kuitansi->terbitkan([
            'tanggal' => Carbon::parse($data['tanggal']),
            'akun_id' => null,
            'jenis' => 'zakat',
            'donatur' => $data['muzakki'],
            'anonim' => false,
            'jumlah' => (int) $data['nilai'],
            'uraian' => $data['jumlah_jiwa'].' jiwa',
        ], $request->user()?->id, $this->kodeLembaga());

        $penerimaan = ZakatFitrah::create([
            'tanggal' => $data['tanggal'],
            'jenis' => 'penerimaan',
            'muzakki' => $data['muzakki'],
            'jumlah_jiwa' => $data['jumlah_jiwa'],
            'nilai' => $data['nilai'],
            'kuitansi_id' => $kuitansi->id,
            'catatan' => $data['catatan'] ?? null,
            'dibuat_oleh' => $request->user()?->id,
        ]);

        return redirect()->route('zakat.daftar')
            ->with('ok', 'Penerimaan zakat '.$data['muzakki'].' dicatat. Kuitansi '.$kuitansi->nomor.' diterbitkan.');
    }

    public function simpanSetoran(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'nilai' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'penyalur' => ['required', 'string', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $saldo = $this->saldo();
        if ((int) $data['nilai'] > $saldo) {
            throw ValidationException::withMessages([
                'nilai' => 'Setoran melebihi saldo zakat saat ini ('.Rupiah::format($saldo).').',
            ]);
        }

        ZakatFitrah::create([
            'tanggal' => $data['tanggal'],
            'jenis' => 'setoran',
            'nilai' => $data['nilai'],
            'penyalur' => $data['penyalur'],
            'bukti_setor' => ($bukti = $request->file('bukti')) ? SimpanBerkas::simpan($bukti, 'bukti-zakat') : null,
            'catatan' => $data['catatan'] ?? null,
            'dibuat_oleh' => $request->user()?->id,
        ]);

        return redirect()->route('zakat.daftar')->with('ok', 'Setoran zakat ke '.$data['penyalur'].' dicatat.');
    }

    public function bukti(ZakatFitrah $zakat): Response
    {
        abort_unless($zakat->bukti_setor && Storage::disk('local')->exists($zakat->bukti_setor), 404);

        return Storage::disk('local')->response($zakat->bukti_setor);
    }

    public function laporan(Request $request): View
    {
        $tahun = (int) ($request->query('tahun') ?: now()->year);

        $dalamTahun = ZakatFitrah::query()->whereYear('tanggal', $tahun)->orderBy('tanggal')->orderBy('id')->get();

        return view('zakat.laporan', [
            'tahun' => $tahun,
            'daftar' => $dalamTahun,
            'penerimaan' => (int) $dalamTahun->where('jenis', 'penerimaan')->sum('nilai'),
            'setoran' => (int) $dalamTahun->where('jenis', 'setoran')->sum('nilai'),
            'jiwa' => (int) $dalamTahun->where('jenis', 'penerimaan')->sum('jumlah_jiwa'),
            'saldo' => $this->saldo(),
            'namaLembaga' => tenant()?->nama,
            'nomorMandat' => tenant()?->nomor_mandat,
        ]);
    }

    private function saldo(): int
    {
        return (int) ZakatFitrah::query()->where('jenis', 'penerimaan')->sum('nilai')
            - (int) ZakatFitrah::query()->where('jenis', 'setoran')->sum('nilai');
    }

    private function kodeLembaga(): string
    {
        return strtoupper((string) PengaturanLembaga::get('kode_kuitansi', (string) tenant()?->getTenantKey()));
    }
}
