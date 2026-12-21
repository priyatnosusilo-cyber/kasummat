<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AkuntansiEksporService;
use App\Services\AkuntansiLaporan;
use App\Services\JurnalService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Jurnal umum, buku besar, neraca saldo, laporan posisi keuangan, dan laporan penghasilan komprehensif
 * (ISAK 35). Semuanya dihitung dari buku kas; halaman ini hanya membaca, tidak mengubah catatan.
 */
class AkuntansiController extends Controller
{
    public const LAPORAN = AkuntansiLaporan::NAMA;

    public function __construct(private readonly JurnalService $jurnal)
    {
    }

    public function indeks(): RedirectResponse
    {
        return redirect()->route('akuntansi.jurnal');
    }

    public function jurnal(Request $request): View
    {
        $p = $this->periode($request);

        return view('akuntansi.jurnal', $p + ['entri' => $this->jurnal->jurnal($p['awal'], $p['akhir']), 'laporan' => 'jurnal']);
    }

    public function bukuBesar(Request $request): View
    {
        $p = $this->periode($request);
        $akun = $this->jurnal->daftarAkun();
        $kode = (string) $request->query('akun', '');

        if ($kode === 'semua') {
            $buku = $this->jurnal->bukuBesarSemua($p['awal'], $p['akhir']);
        } else {
            $kode = isset($akun[$kode]) ? $kode : (string) array_key_first($akun);
            $bb = $kode === '' ? null : $this->jurnal->bukuBesar($kode, $p['awal'], $p['akhir']);
            $buku = $bb === null ? [] : [$bb];
        }

        return view('akuntansi.buku-besar', $p + ['buku' => $buku, 'daftarAkun' => $akun, 'kode' => $kode, 'laporan' => 'buku-besar']);
    }

    public function neracaSaldo(Request $request): View
    {
        $p = $this->periode($request);

        return view('akuntansi.neraca-saldo', $p + ['neraca' => $this->jurnal->neracaSaldo($p['awal'], $p['akhir']), 'laporan' => 'neraca-saldo']);
    }

    public function posisi(Request $request): View
    {
        $p = $this->periode($request);

        return view('akuntansi.posisi', $p + ['posisi' => $this->jurnal->posisiKeuangan($p['akhir']), 'laporan' => 'posisi']);
    }

    public function perubahan(Request $request): View
    {
        $p = $this->periode($request);

        return view('akuntansi.perubahan', $p + ['lap' => $this->jurnal->perubahanAsetNeto($p['awal'], $p['akhir']), 'laporan' => 'perubahan']);
    }

    public function ekspor(Request $request, AkuntansiEksporService $ekspor, string $format, string $laporan): Response
    {
        abort_unless(isset(self::LAPORAN[$laporan]) || $laporan === 'semua', 404);
        $p = $this->periode($request);

        if ($format === 'xlsx') {
            return response($ekspor->excel($p['awal'], $p['akhir']), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="akuntansi-'.$p['berkas'].'.xlsx"',
            ]);
        }

        abort_if($laporan === 'semua', 404);

        return response($ekspor->pdf($laporan, $p['awal'], $p['akhir'], $p['label'], (string) tenant()?->nama, (string) tenant()?->alamat), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$laporan.'-'.$p['berkas'].'.pdf"',
        ]);
    }

    /**
     * Periode yang dilihat: bawaannya 1 Januari tahun ini sampai hari ini. Tanggal yang tidak sah diganti bawaan.
     *
     * @return array{awal: CarbonInterface, akhir: CarbonInterface, label: string, berkas: string}
     */
    private function periode(Request $request): array
    {
        $akhir = $this->tanggal($request->query('sampai')) ?? now()->startOfDay();
        $awal = $this->tanggal($request->query('dari')) ?? $akhir->copy()->startOfYear();

        if ($awal->gt($akhir)) {
            $awal = $akhir->copy()->startOfYear();
        }

        return [
            'awal' => $awal,
            'akhir' => $akhir,
            'label' => $awal->translatedFormat('j F Y').' – '.$akhir->translatedFormat('j F Y'),
            'berkas' => $awal->format('Ymd').'-'.$akhir->format('Ymd'),
        ];
    }

    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $nilai) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
