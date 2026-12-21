<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Kuitansi;
use App\Services\KuitansiPdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Halaman dan PDF kuitansi untuk jamaah, dibuka dengan token acak dari QR atau tautan WhatsApp.
 * Tidak perlu login. Nama donatur tidak ditampilkan di halaman verifikasi.
 */
class VerifikasiKuitansiController extends Controller
{
    public function __invoke(string $token): View
    {
        $kuitansi = $this->cari($token);

        return view('kuitansi.verifikasi', [
            'k' => $kuitansi,
            'namaLembaga' => tenant()?->nama,
            'urlUnduh' => route('kuitansi.unduh', ['token' => $token]),
        ]);
    }

    public function pdf(string $token, KuitansiPdfService $pdf): Response
    {
        $kuitansi = $this->cari($token);
        $lembaga = tenant();

        return response($pdf->pdf($kuitansi, (string) $lembaga?->nama, $lembaga?->alamat), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace('/', '-', $kuitansi->nomor).'.pdf"',
        ]);
    }

    private function cari(string $token): Kuitansi
    {
        $kuitansi = Kuitansi::query()->where('token', $token)->first();

        abort_if($kuitansi === null, 404);

        return $kuitansi;
    }
}
