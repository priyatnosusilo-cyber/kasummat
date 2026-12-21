<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\TransaksiKas;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Ekspor buku kas ke Excel dan PDF, untuk satu bulan atau rentang tanggal (mis. satu minggu). Isinya sama dengan layar buku kas. */
class KasEksporService
{
    public function __construct(private readonly KasService $kas)
    {
    }

    /** @return array{transaksi: \Illuminate\Support\Collection<int, TransaksiKas>, rekap: array<string, mixed>, akun: \Illuminate\Support\Collection<int, AkunKas>, saldoAkun: array<int, int>} */
    public function dataRentang(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $transaksi = TransaksiKas::query()
            ->with(['akun', 'kategori', 'unit'])
            ->whereBetween('tanggal', [$awal->copy()->startOfDay()->toDateString(), $akhir->copy()->startOfDay()->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $akun = AkunKas::query()->orderBy('nama')->get();

        return [
            'transaksi' => $transaksi,
            'rekap' => $this->kas->rekapRentang($awal, $akhir),
            'akun' => $akun,
            'saldoAkun' => $akun->mapWithKeys(fn (AkunKas $a) => [$a->id => $this->kas->saldoAkun($a, $akhir)])->all(),
            'saldoUnit' => \App\Support\SubLembaga::saldo($this->kas->saldoKasUmum($akhir), $akhir, 'Umum'),
            'arusPinjaman' => \App\Support\ArusPinjaman::daftar($awal, $akhir),
            'pindah' => \App\Models\PindahPos::query()->with(['dari', 'ke', 'dariProyek', 'keProyek'])
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->orderBy('tanggal')->orderBy('id')->get(),
            'mutasi' => \App\Models\MutasiAkun::query()->with(['dari', 'ke'])
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->orderBy('tanggal')->orderBy('id')->get(),
            'sisaPinjaman' => \App\Support\ArusPinjaman::sisa(),
        ];
    }

    /** Versi satu bulan. Dipakai juga oleh ekspor semua data. */
    public function data(CarbonInterface $bulan): array
    {
        return $this->dataRentang($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());
    }

    public function excel(CarbonInterface $bulan): string
    {
        return $this->excelRentang($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());
    }

    public function excelRentang(CarbonInterface $awal, CarbonInterface $akhir): string
    {
        $data = $this->dataRentang($awal, $akhir);
        $buku = new Spreadsheet();

        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Transaksi');
        $pakaiUnit = $data['saldoUnit'] !== [];
        $lembar->fromArray(array_merge(['Tanggal', 'Akun', 'Kategori', 'Uraian', 'Masuk (Rp)', 'Keluar (Rp)'], $pakaiUnit ? ['Pos sub lembaga'] : []), null, 'A1');

        $baris = 2;
        foreach ($data['transaksi'] as $t) {
            $lembar->fromArray([
                $t->tanggal->format('d/m/Y'),
                $t->akun->nama,
                $t->kategori?->nama ?? '',
                $t->uraian,
                $t->jenis === 'masuk' ? $t->jumlah : null,
                $t->jenis === 'keluar' ? $t->jumlah : null,
            ], null, 'A'.$baris);
            if ($pakaiUnit) {
                $lembar->setCellValue('G'.$baris, $t->unit?->nama ?? 'Umum');
            }
            $baris++;
        }

        foreach (range('A', $pakaiUnit ? 'G' : 'F') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        $rekap = $buku->createSheet();
        $rekap->setTitle('Rekap');
        $rekap->fromArray(['Keterangan', 'Jumlah (Rp)'], null, 'A1');
        $rekap->fromArray(['Saldo awal', $data['rekap']['saldo_awal']], null, 'A2');
        $rekap->fromArray(['Penerimaan', $data['rekap']['masuk']], null, 'A3');
        $rekap->fromArray(['Penggunaan', $data['rekap']['keluar']], null, 'A4');
        $barisAkhir = 5;
        if ($data['rekap']['pinjaman'] !== 0) {
            $rekap->fromArray(['Pinjaman dan talangan (bersih)', $data['rekap']['pinjaman']], null, 'A5');
            $barisAkhir = 6;
        }
        $rekap->fromArray(['Saldo akhir', $data['rekap']['saldo_akhir']], null, 'A'.$barisAkhir);

        $rekap->fromArray(['Kategori', 'Jenis', 'Kelompok', 'Jumlah (Rp)'], null, 'A'.($barisAkhir + 2));
        $r = $barisAkhir + 3;
        foreach ($data['rekap']['per_kategori'] as $k) {
            $rekap->fromArray([$k['kategori'], $k['jenis'] === 'masuk' ? 'Masuk' : 'Keluar', $k['kelompok'] ?? '', $k['total']], null, 'A'.$r);
            $r++;
        }

        $rekap->fromArray(['Akun', 'Jenis', 'Saldo akhir (Rp)'], null, 'A'.($r + 1));
        $r += 2;
        foreach ($data['akun'] as $a) {
            $rekap->fromArray([$a->nama, $a->jenis === 'bank' ? 'Bank' : 'Kas tunai', $data['saldoAkun'][$a->id]], null, 'A'.$r);
            $r++;
        }

        if ($data['saldoUnit'] !== []) {
            $rekap->fromArray(['Pos sub lembaga', 'Saldo akhir (Rp)'], null, 'A'.($r + 1));
            $r += 2;
            foreach ($data['saldoUnit'] as $b) {
                $rekap->fromArray([$b['nama'], $b['saldo']], null, 'A'.$r, true);
                $r++;
            }
        }

        if ($data['arusPinjaman']->isNotEmpty()) {
            $rekap->fromArray(['Pinjaman: tanggal', 'Keterangan', 'Nama', 'Jumlah (Rp)', 'Catatan'], null, 'A'.($r + 1));
            $r += 2;
            foreach ($data['arusPinjaman'] as $p) {
                $rekap->fromArray([$p['tanggal']->format('d/m/Y'), $p['jenis'], $p['nama'], $p['nilai'], $p['catatan']], null, 'A'.$r);
                $r++;
            }
        }

        if ($data['pindah']->isNotEmpty()) {
            $rekap->fromArray(['Pindah dana: tanggal', 'Dari', 'Ke', 'Jumlah (Rp)', 'Alasan'], null, 'A'.($r + 1));
            $r += 2;
            foreach ($data['pindah'] as $p) {
                $rekap->fromArray([$p->tanggal->format('d/m/Y'), $p->namaDari(), $p->namaKe(), $p->jumlah, $p->alasan], null, 'A'.$r);
                $r++;
            }
        }

        if ($data['mutasi']->isNotEmpty()) {
            $rekap->fromArray(['Pindah antar akun: tanggal', 'Dari akun', 'Ke akun', 'Jumlah (Rp)', 'Catatan'], null, 'A'.($r + 1));
            $r += 2;
            foreach ($data['mutasi'] as $m) {
                $rekap->fromArray([$m->tanggal->format('d/m/Y'), $m->dari->nama, $m->ke->nama, $m->jumlah, $m->catatan], null, 'A'.$r);
                $r++;
            }
        }

        if ($data['sisaPinjaman']['utang'] > 0) {
            $rekap->fromArray(['Sisa utang talangan (sudah termasuk di saldo, wajib dikembalikan)', $data['sisaPinjaman']['utang']], null, 'A'.($r + 1));
            $r += 2;
        }

        foreach (range('A', 'D') as $kolom) {
            $rekap->getColumnDimension($kolom)->setAutoSize(true);
        }

        $buku->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($buku))->save('php://output');

        return (string) ob_get_clean();
    }

    public function pdf(CarbonInterface $bulan, string $namaLembaga): string
    {
        return $this->pdfRentang(
            $bulan->copy()->startOfMonth(),
            $bulan->copy()->endOfMonth(),
            $bulan->translatedFormat('F Y'),
            $namaLembaga,
        );
    }

    /** @param string $periode Teks judul periode, mis. "Oktober 2026" atau "30 Nov – 6 Des 2026". */
    public function pdfRentang(CarbonInterface $awal, CarbonInterface $akhir, string $periode, string $namaLembaga): string
    {
        $data = $this->dataRentang($awal, $akhir);

        $html = View::make('kas.ekspor.pdf', [
            'periode' => $periode,
            'namaLembaga' => $namaLembaga,
            'transaksi' => $data['transaksi'],
            'rekap' => $data['rekap'],
            'akun' => $data['akun'],
            'saldoAkun' => $data['saldoAkun'],
            'saldoUnit' => $data['saldoUnit'],
            'pindah' => $data['pindah'],
            'arusPinjaman' => $data['arusPinjaman'],
            'mutasi' => $data['mutasi'],
            'sisaPinjaman' => $data['sisaPinjaman'],
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
