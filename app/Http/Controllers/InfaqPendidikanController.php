<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AkunKas;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Services\InfaqPendidikanService;
use App\Support\PengaturanLembaga;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rekap infaq pendidikan wali santri (tahun ajaran Juli sampai Juni), bagian dari Data santri. */
class InfaqPendidikanController extends Controller
{
    public function __construct(private readonly InfaqPendidikanService $layanan)
    {
    }

    public function index(Request $request): View
    {
        $sekarang = now();
        $ta = (int) $request->query('ta', InfaqPendidikanService::tahunAjaranUntuk($sekarang));
        $ta = ($ta >= 2000 && $ta <= 2100) ? $ta : InfaqPendidikanService::tahunAjaranUntuk($sekarang);
        $kelasId = is_numeric($request->query('kelas')) ? (int) $request->query('kelas') : null;
        $cari = trim((string) $request->query('cari', ''));

        $rekap = $this->layanan->rekap($ta, $kelasId, $cari, $sekarang);
        $pengguna = $request->user();

        return view('santri.infaq', [
            'rekap' => $rekap,
            'ta' => $ta,
            'daftarTa' => range(InfaqPendidikanService::tahunAjaranUntuk($sekarang) + 1, max(2024, InfaqPendidikanService::tahunAjaranUntuk($sekarang) - 4)),
            'kelas' => KelasSantri::query()->orderBy('urutan')->orderBy('nama')->get(),
            'kelasId' => $kelasId,
            'cari' => $cari,
            'bulanIni' => $sekarang->format('Y-m'),
            'bisaCatat' => (bool) tenant()?->punyaModul('B2') && (bool) $pengguna?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']),
            'bisaAtur' => (bool) $pengguna?->hasAnyRole(['ketua', 'sekretaris']),
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function catat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'santri_id' => ['required', Rule::exists('santri', 'id')],
            'bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $santri = Santri::query()->findOrFail((int) $data['santri_id']);
        $kode = strtoupper((string) PengaturanLembaga::get('kode_kuitansi', (string) tenant()?->getTenantKey()));

        $infaq = $this->layanan->catat($santri, [
            'bulan' => $data['bulan'],
            'tanggal' => Carbon::parse($data['tanggal'])->toDateString(),
            'akun_id' => (int) $data['akun_id'],
            'jumlah' => (int) $data['jumlah'],
            'catatan' => ($data['catatan'] ?? '') !== '' ? $data['catatan'] : null,
        ], $request->user()?->id, $kode);

        return redirect()
            ->route('santri.infaq', ['ta' => InfaqPendidikanService::tahunAjaranUntuk(Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01'))])
            ->with('ok', 'Infaq '.$santri->nama.' dicatat. Kuitansi '.$infaq->kuitansi->nomor.' diterbitkan.');
    }

    public function bebas(Santri $santri): RedirectResponse
    {
        $santri->update(['bebas_infaq' => ! $santri->bebas_infaq]);

        return back()->with('ok', $santri->bebas_infaq ? $santri->nama.' dibebaskan dari infaq pendidikan.' : 'Pembebasan '.$santri->nama.' dicabut.');
    }

    public function tarif(Request $request, KelasSantri $kelas): RedirectResponse
    {
        $data = $request->validate(['tarif_infaq' => ['nullable', 'integer', 'min:0', 'max:100000000']]);
        $tarif = ($data['tarif_infaq'] ?? null) === null ? null : (int) $data['tarif_infaq'];
        $kelas->update(['tarif_infaq' => $tarif === 0 ? null : $tarif]);

        return back()->with('ok', $kelas->tarif_infaq ? 'Tarif '.$kelas->nama.' disimpan.' : 'Tarif '.$kelas->nama.' dikosongkan (tanpa patokan).');
    }
}
