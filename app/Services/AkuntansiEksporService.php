<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Unduhan PDF (satu laporan) dan Excel (kelima laporan dalam satu berkas) untuk jurnal dan laporan akuntansi. */
class AkuntansiEksporService
{
    private const FORMAT_ANGKA = '#,##0;[Red]-#,##0';

    public function __construct(private readonly JurnalService $jurnal, private readonly LaporanPdfService $pdf)
    {
    }

    public function pdf(string $laporan, CarbonInterface $awal, CarbonInterface $akhir, string $label, string $namaLembaga, string $alamat = ''): string
    {
        $data = [
            'laporan' => $laporan,
            'judul' => AkuntansiLaporan::NAMA[$laporan],
            'awal' => $awal,
            'akhir' => $akhir,
            'label' => $label,
            'namaLembaga' => $namaLembaga,
            'alamatLembaga' => $alamat,
            'daftarAkun' => $this->jurnal->daftarAkun(),
        ];

        $data += match ($laporan) {
            'jurnal' => ['entri' => $this->jurnal->jurnal($awal, $akhir)],
            'buku-besar' => ['buku' => $this->jurnal->bukuBesarSemua($awal, $akhir)],
            'neraca-saldo' => ['neraca' => $this->jurnal->neracaSaldo($awal, $akhir)],
            'posisi' => ['posisi' => $this->jurnal->posisiKeuangan($akhir)],
            'perubahan' => ['lap' => $this->jurnal->perubahanAsetNeto($awal, $akhir)],
        };

        return $this->pdf->render('akuntansi.pdf', $data);
    }

    public function excel(CarbonInterface $awal, CarbonInterface $akhir): string
    {
        $buku = new Spreadsheet();
        $nama = $this->jurnal->daftarAkun();

        // 1. Jurnal umum
        $l = $this->lembar($buku, 0, 'Jurnal umum', ['Tanggal', 'Nomor', 'Sumber', 'Uraian', 'Kode akun', 'Nama akun', 'Debit', 'Kredit']);
        $r = 2;
        foreach ($this->jurnal->jurnal($awal, $akhir) as $e) {
            foreach ($e['baris'] as $b) {
                $l->fromArray([$e['tanggal']->format('Y-m-d'), $e['nomor'], $e['sumber'], $e['uraian'], $b['kode'], $nama[$b['kode']]['nama'] ?? $b['kode'], $b['debit'], $b['kredit']], null, 'A'.$r);
                $r++;
            }
        }
        $this->angka($l, 'G2:H'.max(2, $r));

        // 2. Buku besar (semua akun, satu daftar panjang)
        $l = $this->lembar($buku, 1, 'Buku besar', ['Kode akun', 'Nama akun', 'Tanggal', 'Nomor', 'Uraian', 'Debit', 'Kredit', 'Saldo']);
        $r = 2;
        foreach ($this->jurnal->bukuBesarSemua($awal, $akhir) as $bb) {
            $l->fromArray([$bb['akun']['kode'], $bb['akun']['nama'], '', '', 'Saldo awal', '', '', $bb['saldo_awal']], null, 'A'.$r++);
            foreach ($bb['baris'] as $x) {
                $l->fromArray([$bb['akun']['kode'], $bb['akun']['nama'], $x['tanggal']->format('Y-m-d'), $x['nomor'], $x['uraian'], $x['debit'], $x['kredit'], $x['saldo']], null, 'A'.$r++);
            }
        }
        $this->angka($l, 'F2:H'.max(2, $r));

        // 3. Neraca saldo
        $ns = $this->jurnal->neracaSaldo($awal, $akhir);
        $l = $this->lembar($buku, 2, 'Neraca saldo', ['Kode', 'Akun', 'Saldo awal debit', 'Saldo awal kredit', 'Mutasi debit', 'Mutasi kredit', 'Saldo akhir debit', 'Saldo akhir kredit']);
        $r = 2;
        foreach ($ns['baris'] as $x) {
            $l->fromArray([$x['kode'], $x['nama'], $x['awal_debit'], $x['awal_kredit'], $x['mutasi_debit'], $x['mutasi_kredit'], $x['akhir_debit'], $x['akhir_kredit']], null, 'A'.$r++);
        }
        $t = $ns['total'];
        $l->fromArray(['', 'Jumlah', $t['awal_debit'], $t['awal_kredit'], $t['mutasi_debit'], $t['mutasi_kredit'], $t['akhir_debit'], $t['akhir_kredit']], null, 'A'.$r);
        $l->getStyle('A'.$r.':H'.$r)->getFont()->setBold(true);
        $this->angka($l, 'C2:H'.$r);

        // 4. Laporan posisi keuangan
        $p = $this->jurnal->posisiKeuangan($akhir);
        $l = $this->lembar($buku, 3, 'Posisi keuangan', ['Per '.$akhir->format('Y-m-d'), 'Rp']);
        $r = 2;
        $baris = function (string $teks, ?int $nilai, bool $tebal = false) use ($l, &$r): void {
            $l->setCellValue('A'.$r, $teks);
            if ($nilai !== null) {
                $l->setCellValue('B'.$r, $nilai);
            }
            if ($tebal) {
                $l->getStyle('A'.$r.':B'.$r)->getFont()->setBold(true);
            }
            $r++;
        };
        $baris('Aset', null, true);
        foreach ($p['aset'] as $x) {
            $baris('  '.$x['nama'], $x['nilai']);
        }
        $baris('Total aset', $p['total_aset'], true);
        $baris('Liabilitas', null, true);
        foreach ($p['liabilitas'] as $x) {
            $baris('  '.$x['nama'], $x['nilai']);
        }
        $baris('Total liabilitas', $p['total_liabilitas'], true);
        $baris('Aset neto', null, true);
        $baris('  Tanpa pembatasan', $p['tanpa']);
        $baris('  Dengan pembatasan (dana proyek)', $p['dengan']);
        $baris('Total aset neto', $p['total_aset_neto'], true);
        $baris('Total liabilitas dan aset neto', $p['total_liabilitas_aset_neto'], true);
        $this->angka($l, 'B2:B'.$r);

        // 5. Penghasilan komprehensif dan perubahan aset neto
        $a = $this->jurnal->perubahanAsetNeto($awal, $akhir);
        $l = $this->lembar($buku, 4, 'Perubahan aset neto', [$awal->format('Y-m-d').' s.d. '.$akhir->format('Y-m-d'), 'Tanpa pembatasan', 'Dengan pembatasan', 'Jumlah']);
        $r = 2;
        $tiga = function (string $teks, ?int $x, ?int $y, bool $tebal = false) use ($l, &$r): void {
            $l->setCellValue('A'.$r, $teks);
            if ($x !== null) {
                $l->fromArray([$x, $y, $x + $y], null, 'B'.$r);
            }
            if ($tebal) {
                $l->getStyle('A'.$r.':D'.$r)->getFont()->setBold(true);
            }
            $r++;
        };
        $tiga('Penghasilan', null, null, true);
        foreach ($a['penghasilan'] as $x) {
            $tiga('  '.$x['nama'], $x['tanpa'], $x['dengan']);
        }
        $tiga('  Aset neto yang berakhir pembatasannya', $a['pembebasan']['tanpa'], $a['pembebasan']['dengan']);
        $tiga('Total penghasilan', $a['total_penghasilan']['tanpa'], $a['total_penghasilan']['dengan'], true);
        $tiga('Beban', null, null, true);
        foreach ($a['beban'] as $x) {
            $tiga('  '.$x['nama'], $x['tanpa'], 0);
        }
        $tiga('Total beban', $a['total_beban'], 0, true);
        $tiga('Surplus (defisit) periode ini', $a['surplus']['tanpa'], $a['surplus']['dengan'], true);
        $tiga('Aset neto awal periode', $a['aset_neto_awal']['tanpa'], $a['aset_neto_awal']['dengan']);
        $tiga('Aset neto akhir periode', $a['aset_neto_akhir']['tanpa'], $a['aset_neto_akhir']['dengan'], true);
        $this->angka($l, 'B2:D'.$r);

        $buku->setActiveSheetIndex(0);
        ob_start();
        (new Xlsx($buku))->save('php://output');

        return (string) ob_get_clean();
    }

    /** @param  list<string>  $judul */
    private function lembar(Spreadsheet $buku, int $indeks, string $nama, array $judul): Worksheet
    {
        $l = $indeks === 0 ? $buku->getActiveSheet() : $buku->createSheet($indeks);
        $l->setTitle($nama);
        $l->fromArray($judul, null, 'A1');
        $akhir = chr(ord('A') + count($judul) - 1);
        $l->getStyle('A1:'.$akhir.'1')->getFont()->setBold(true);
        foreach (range('A', $akhir) as $kolom) {
            $l->getColumnDimension($kolom)->setAutoSize(true);
        }

        return $l;
    }

    private function angka(Worksheet $l, string $rentang): void
    {
        $l->getStyle($rentang)->getNumberFormat()->setFormatCode(self::FORMAT_ANGKA);
    }
}
