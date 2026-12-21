<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AkunKas;
use App\Models\KategoriKas;
use App\Models\Kuitansi;
use App\Services\KuitansiPdfService;
use App\Services\KuitansiService;
use App\Support\PengaturanLembaga;
use App\Support\RekapKuitansi;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KuitansiController extends Controller
{
    public function __construct(private readonly KuitansiService $kuitansi)
    {
    }

    public function index(Request $request): View
    {
        $tahun = (int) ($request->query('tahun') ?: now()->year);
        $jenis = $request->query('jenis');

        // Pencarian arsip: nama penyetor, nomor, uraian, atau jumlah persis; dengan rentang tanggal.
        // Saat mencari, semua tahun ikut dicari supaya kuitansi lama tetap ketemu.
        $cari = Str::squish((string) $request->query('cari', ''));
        $dari = $this->tanggalSah($request->query('dari'));
        $sampai = $this->tanggalSah($request->query('sampai'));
        $mencari = $cari !== '' || $dari !== null || $sampai !== null;
        $angka = preg_replace('/[^0-9]/', '', $cari);

        $daftar = Kuitansi::query()
            ->when(! $mencari, fn ($q) => $q->where('tahun', $tahun))
            ->when(array_key_exists((string) $jenis, KuitansiService::JENIS), fn ($q) => $q->where('jenis', $jenis))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari, $angka) {
                $w->where('donatur', 'like', '%'.$cari.'%')
                    ->orWhere('nomor', 'like', '%'.$cari.'%')
                    ->orWhere('uraian', 'like', '%'.$cari.'%');
                if ($angka !== '' && strlen($angka) <= 13) {
                    $w->orWhere('jumlah', (int) $angka);
                }
            }))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('nomor_urut')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('kuitansi.index', [
            'daftar' => $daftar,
            'tahun' => $tahun,
            'jenis' => $jenis,
            'cari' => $cari,
            'dari' => $dari,
            'sampai' => $sampai,
            'mencari' => $mencari,
            'bisaKas' => \App\Support\TabAkses::boleh($request->user(), 'kas') && (bool) tenant()?->punyaModul('B1'),
            'bisaTerbitkan' => $this->bisaTerbitkan($request),
            'bisaAtur' => $this->bisaAtur($request),
            'kodeLembaga' => $this->kodeLembaga(),
            'bendahara' => PengaturanLembaga::get('bendahara_nama'),
            'ambangMaterai' => PengaturanLembaga::ambangMaterai(),
            'akunAktif' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    /** Rekap satu kategori per nama dan per bulan. */
    public function rekap(Request $request): View
    {
        $tahun = (int) ($request->query('tahun') ?: now()->year);
        $kategori = KategoriKas::query()->orderBy('nama')->get();
        // Tanpa pilihan, tampilkan kategori dari kuitansi terakhir.
        $dipilih = $kategori->firstWhere('id', (int) ($request->query('kategori')
            ?: Kuitansi::query()->whereNotNull('kategori_id')->latest('id')->value('kategori_id')));
        $target = $dipilih ? (int) PengaturanLembaga::get('rekap_target_'.$dipilih->id, '0') : 0;

        return view('kuitansi.rekap', [
            'tahun' => $tahun,
            'kategori' => $kategori,
            'dipilih' => $dipilih,
            'target' => $target,
            'rekap' => $dipilih ? RekapKuitansi::buat($dipilih->id, $tahun, $target) : null,
            'bisaAtur' => $this->bisaAtur($request),
        ]);
    }

    public function simpanTarget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::exists('kategori_kas', 'id')],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'target' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ]);

        PengaturanLembaga::set('rekap_target_'.(int) $data['kategori'], (string) (int) ($data['target'] ?? 0));

        return redirect()->route('kuitansi.rekap', ['kategori' => $data['kategori'], 'tahun' => $data['tahun']])->with('ok', 'Target disimpan.');
    }

    public function baru(Request $request): View
    {
        $jenis = array_key_exists($request->query('jenis'), KuitansiService::JENIS) ? $request->query('jenis') : 'infaq';

        return view('kuitansi.form', [
            'jenis' => $jenis,
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
            'ambangMaterai' => PengaturanLembaga::ambangMaterai(),
            'unit' => \App\Support\SubLembaga::aktif(),
            'kategori' => KategoriKas::query()->orderBy('nama')->get(),
            // Saran nama supaya orang yang sama tidak tercatat dengan ejaan berbeda.
            'namaDonatur' => Kuitansi::query()->whereNotNull('donatur')->distinct()->orderBy('donatur')->limit(500)->pluck('donatur'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(KuitansiService::JENIS))],
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'donatur' => ['nullable', 'string', 'max:120'],
            'anonim' => ['nullable', 'boolean'],
            'uraian' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', Rule::exists('unit', 'id')->where('aktif', true)],
            'kategori_id' => ['nullable', Rule::exists('kategori_kas', 'id')],
        ]);

        $kuitansi = $this->kuitansi->terbitkan([
            'tanggal' => Carbon::parse($data['tanggal']),
            'akun_id' => (int) $data['akun_id'],
            'jenis' => $data['jenis'],
            'donatur' => $data['donatur'] ?? null,
            'anonim' => (bool) ($data['anonim'] ?? false),
            'jumlah' => (int) $data['jumlah'],
            'uraian' => $data['uraian'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'kategori_id' => $data['kategori_id'] ?? null,
        ], $request->user()?->id, $this->kodeLembaga());

        return redirect()
            ->route('kuitansi.lihat', $kuitansi)
            ->with('ok', 'Kuitansi '.$kuitansi->nomor.' diterbitkan.');
    }

    public function lihat(Kuitansi $kuitansi): View
    {
        $pesanWa = 'Terima kasih atas '.strtolower(KuitansiService::JENIS[$kuitansi->jenis]['nama'])
            .' Anda sebesar '.Rupiah::format($kuitansi->jumlah).'. Kuitansi: '
            .route('kuitansi.unduh', ['token' => $kuitansi->token]);

        return view('kuitansi.lihat', [
            'k' => $kuitansi,
            'urlVerifikasi' => route('kuitansi.verifikasi', ['token' => $kuitansi->token]),
            'linkWa' => 'https://wa.me/?text='.rawurlencode($pesanWa),
            'bisaBatalkan' => $this->bisaAtur(request()) && $kuitansi->status === 'aktif',
        ]);
    }

    public function pdf(Kuitansi $kuitansi, KuitansiPdfService $pdf): Response
    {
        $tenant = tenant();

        return response($pdf->pdf($kuitansi, (string) $tenant?->nama, $tenant?->alamat), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace('/', '-', $kuitansi->nomor).'.pdf"',
        ]);
    }

    public function batalkan(Request $request, Kuitansi $kuitansi): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']]);

        $this->kuitansi->batalkan($kuitansi, $data['alasan'], $request->user()?->id);

        return redirect()->route('kuitansi.lihat', $kuitansi)->with('ok', 'Kuitansi dibatalkan. Nomor baru akan dipakai untuk penerbitan berikutnya.');
    }

    public function pengaturan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_kuitansi' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'bendahara_nama' => ['nullable', 'string', 'max:120'],
            'ambang_materai' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        PengaturanLembaga::set('kode_kuitansi', strtoupper($data['kode_kuitansi']));
        PengaturanLembaga::set('bendahara_nama', $data['bendahara_nama'] ?: null);
        PengaturanLembaga::set('ambang_materai', (string) $data['ambang_materai']);

        return back()->with('ok', 'Pengaturan kuitansi disimpan.');
    }

    private function tanggalSah(mixed $nilai): ?string
    {
        return is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1 && strtotime($nilai) !== false ? $nilai : null;
    }

    private function kodeLembaga(): string
    {
        return KuitansiService::kodeLembaga();
    }

    private function bisaTerbitkan(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']);
    }

    private function bisaAtur(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara']);
    }
}
