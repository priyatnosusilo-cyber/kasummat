<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kuitansi;
use App\Support\PengaturanLembaga;
use App\Support\Rupiah;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;
use SimpleSoftwareIO\QrCode\Generator;

/** PDF kuitansi: kop lembaga, nomor, jumlah, terbilang, tanda tangan bendahara, materai, dan QR verifikasi. */
class KuitansiPdfService
{
    public function pdf(Kuitansi $kuitansi, string $namaLembaga, ?string $alamatLembaga): string
    {
        $urlVerifikasi = route('kuitansi.verifikasi', ['token' => $kuitansi->token]);

        $qr = 'data:image/svg+xml;base64,'.base64_encode(
            (string) app(Generator::class)->format('svg')->size(110)->margin(0)->generate($urlVerifikasi)
        );

        $html = View::make('kuitansi.pdf', [
            'k' => $kuitansi,
            'namaLembaga' => $namaLembaga,
            'alamatLembaga' => $alamatLembaga,
            'bendahara' => PengaturanLembaga::get('bendahara_nama'),
            'qr' => $qr,
            'rupiah' => fn (int $n) => Rupiah::format($n),
            'tarifMaterai' => PengaturanLembaga::TARIF_MATERAI,
            'jenisNama' => KuitansiService::JENIS[$kuitansi->jenis]['nama'] ?? $kuitansi->jenis,
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }
}
