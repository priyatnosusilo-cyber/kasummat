<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;

/** Laporan PDF yang berdiri sendiri (bisa diunduh dan dibagikan tanpa membuka aplikasi). */
class LaporanPdfService
{
    /** @param  array<string, mixed>  $data */
    public function render(string $view, array $data): string
    {
        $html = View::make($view, $data)->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
