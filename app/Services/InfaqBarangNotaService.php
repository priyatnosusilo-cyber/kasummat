<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InfaqBarang;
use App\Support\Rupiah;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;

/** PDF nota (bukti terima) infaq barang: donatur, barang, nama pengurus penerima, dan pengguna yang mencatat. */
class InfaqBarangNotaService
{
    public function pdf(InfaqBarang $infaq, string $namaLembaga, ?string $alamatLembaga): string
    {
        $html = View::make('infaq-barang.nota', [
            'i' => $infaq,
            'namaLembaga' => $namaLembaga,
            'alamatLembaga' => $alamatLembaga,
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }
}
