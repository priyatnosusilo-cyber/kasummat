<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AkunKas;
use App\Services\KasService;
use App\Services\QurbanService;
use App\Support\DanaProyek;
use Illuminate\Contracts\View\View;

/**
 * Dashboard keuangan: total dana dari seluruh akun, kas umum, tabungan qurban, dan dana per proyek.
 * Zakat fitrah tidak ikut dihitung; buku zakat punya halamannya sendiri.
 */
class KeuanganController extends Controller
{
    public function index(KasService $kas, QurbanService $qurban): View
    {
        $lembaga = tenant();

        $akun = AkunKas::query()->orderBy('nama')->get()
            ->map(fn (AkunKas $a) => ['nama' => $a->nama, 'jenis' => $a->jenis, 'saldo' => $kas->saldoAkun($a, now())]);
        $angka = \App\Support\AngkaKeuangan::ringkas($kas, $qurban);
        $saldoAkun = (int) $akun->sum('saldo');

        // Titipan qurban sudah termasuk dalam saldo akun; kas umum = saldo akun dikurangi titipan.
        return view('keuangan.index', [
            'akun' => $akun,
            'saldoAkun' => $saldoAkun,
            'kasUmum' => $angka['kasUmum'],
            'titipan' => $angka['titipan'],
            'totalDana' => $saldoAkun,
            'proyek' => DanaProyek::daftar(),
            'pinjaman' => $angka['pinjaman'],
            'saldoUnit' => \App\Support\SubLembaga::saldo($kas->saldoKasUmum(now()), now(), 'Umum ('.$lembaga?->nama.')'),
            'punyaQurban' => (bool) $lembaga?->punyaModul('B3'),
            'danaBebas' => $angka['danaBebas'],
        ]);
    }
}
