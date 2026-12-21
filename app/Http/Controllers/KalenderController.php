<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaKalender;
use App\Support\AngkaArab;
use App\Support\HariLibur;
use App\Support\KalenderKhgt;
use App\Support\TabAkses;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class KalenderController extends Controller
{
    public function index(Request $request): View
    {
        $khgt = new KalenderKhgt((string) config('kalender.khgt_tambahan', ''));
        $bulan = $this->bulanDipilih($request->query('bulan'));
        $hariIni = now()->startOfDay();

        // Filter Hijriah: "1448-9" membuka bulan Masehi tempat awal bulan Hijriah itu jatuh.
        $hijriDipilih = null;
        $hijri = $request->query('hijri');
        if (is_string($hijri) && preg_match('/^(\d{4})-(\d{1,2})$/', $hijri, $cocok) === 1) {
            $awal = $khgt->awalBulanHijriah((int) $cocok[1], (int) $cocok[2]);
            if ($awal !== null) {
                $bulan = $awal->copy()->startOfMonth();
                $hijriDipilih = (int) $cocok[1].'-'.(int) $cocok[2];
            }
        }

        // Sel mulai Ahad (hari pertama, al-ahad = satu) dan berakhir Sabtu, termasuk tanggal dari bulan sebelum/sesudahnya.
        $sel = [];
        $tanggal = $bulan->copy()->startOfWeek(Carbon::SUNDAY);
        $akhir = $bulan->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
        while ($tanggal->lte($akhir)) {
            $sel[] = [
                'tanggal' => $tanggal->copy(),
                'luar' => $tanggal->month !== $bulan->month,
                'ini' => $tanggal->isSameDay($hariIni),
                'k' => $khgt->lengkap($tanggal),
            ];
            $tanggal->addDay();
        }

        // Agenda kalender umum (D2) per tanggal, bila modul D2 aktif.
        $agendaPerTanggal = (tenant()?->punyaModul('D2') && $sel !== [])
            ? AgendaKalenderController::untukRentang($sel[0]['tanggal'], $sel[count($sel) - 1]['tanggal'])
            : [];

        // Hari libur nasional (tanpa cuti bersama) dan hari besar Islam KHGT; tanggal yang berbeda ditandai semuanya.
        $liburPerTanggal = $sel !== [] ? HariLibur::untuk($sel[0]['tanggal'], $sel[count($sel) - 1]['tanggal'], $khgt) : [];

        // Keterangan bulan Hijriah yang dicakup bulan Masehi ini (dari tanggal 1 dan akhir bulan).
        $hijriahAwal = $khgt->lengkap($bulan->copy()->startOfMonth())['namaBlHijriah'];
        $hijriahAkhir = $khgt->lengkap($bulan->copy()->endOfMonth())['namaBlHijriah'];
        $thnHijriah = $khgt->lengkap($bulan->copy()->addDays(14))['thHijriah'];

        return view('kalender', [
            'bulan' => $bulan,
            'sel' => $sel,
            'sebelumnya' => $bulan->copy()->subMonth()->format('Y-m'),
            'berikutnya' => $bulan->copy()->addMonth()->format('Y-m'),
            'bulanIni' => $hariIni->format('Y-m'),
            'hijriahRentang' => $hijriahAwal === null
                ? null
                : ($hijriahAwal === $hijriahAkhir ? $hijriahAwal : $hijriahAwal.' – '.$hijriahAkhir).' '.AngkaArab::ubah($thnHijriah),
            'sistemKemenag' => tenant()?->sistem_hijriah === 'kemenag',
            'adaTaksiran' => collect($sel)->contains(fn (array $s) => $s['k']['hijriah'] !== null && ! $s['k']['pasti']),
            'batasTabel' => $khgt->batasTabel(),
            'agendaPerTanggal' => $agendaPerTanggal,
            'liburPerTanggal' => $liburPerTanggal,
            'bisaTambahAgenda' => $this->bisaTambahAgenda($request),
            'jenisAgenda' => AgendaKalender::JENIS,
            'tanggalTambah' => $this->tanggalTambah($request->query('tambah'), $bulan, $hariIni),
            'hijriDipilih' => $hijriDipilih,
            'pilihanHijriah' => collect($khgt->daftarBulan())
                ->map(fn (array $b) => [
                    'nilai' => $b['th'].'-'.$b['bl'],
                    'label' => KalenderKhgt::BULAN_H[$b['bl'] - 1].' '.$b['th'].' H',
                ])
                ->all(),
        ]);
    }

    public function tentang(): View
    {
        $khgt = new KalenderKhgt((string) config('kalender.khgt_tambahan', ''));

        return view('kalender-khgt', ['batasTabel' => $khgt->batasTabel()]);
    }

    /** Sama dengan aturan rute agenda: modul D2, tab agenda, dan peran ketua atau sekretaris. */
    private function bisaTambahAgenda(Request $request): bool
    {
        $pengguna = $request->user();

        return (bool) tenant()?->punyaModul('D2')
            && (bool) $pengguna?->hasAnyRole(['ketua', 'sekretaris'])
            && TabAkses::boleh($pengguna, 'agenda');
    }

    /**
     * Tanggal awal pada formulir tambah agenda: "?tambah=YYYY-MM-DD" bila valid (dari klik tanggal),
     * selain itu hari ini bila bulan yang dilihat adalah bulan ini, atau tanggal 1 bulan yang dilihat.
     */
    private function tanggalTambah(mixed $nilai, Carbon $bulan, Carbon $hariIni): string
    {
        if (is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1 && Carbon::hasFormat($nilai, 'Y-m-d')) {
            return $nilai;
        }

        return $bulan->format('Y-m') === $hariIni->format('Y-m') ? $hariIni->toDateString() : $bulan->toDateString();
    }

    /** Terima "YYYY-MM" dari query; selain itu pakai bulan ini. */
    private function bulanDipilih(?string $nilai): Carbon
    {
        if ($nilai !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1) {
            return Carbon::createFromFormat('Y-m', $nilai)->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
