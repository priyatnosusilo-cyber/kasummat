<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\KalenderKhgt;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class KalenderKhgtTest extends TestCase
{
    /** @return array<string, mixed> */
    private function referensi(): array
    {
        // Hasil modul kalender-khgt.js asli (dijalankan di Node), disimpan sebagai pembanding.
        return json_decode((string) file_get_contents(__DIR__.'/../Fixtures/khgt-referensi.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_hasil_sama_dengan_modul_javascript_asli_untuk_setiap_hari(): void
    {
        $kalender = new KalenderKhgt();

        foreach ($this->referensi()['bawaan'] as $baris) {
            $k = $kalender->lengkap(Carbon::parse($baris['d']));

            $this->assertSame($baris['hari'], $k['hari'], $baris['d']);
            $this->assertSame($baris['pasaran'], $k['pasaran'], $baris['d']);
            $this->assertSame($baris['tgl'], $k['tglHijriah'], $baris['d']);
            $this->assertSame($baris['bl'], $k['blHijriah'], $baris['d']);
            $this->assertSame($baris['th'], $k['thHijriah'], $baris['d']);
            $this->assertSame($baris['pasti'], $k['pasti'], $baris['d']);
            $this->assertSame($baris['ramadan'], $k['ramadan'], $baris['d']);
        }
    }

    public function test_tambahan_susun_sama_dengan_modul_javascript_asli(): void
    {
        $kalender = new KalenderKhgt("# lanjutan 1454 H\n2032-04-11 = 1454 1\n2032-05-10 = 1454 2\n2032-06-09 = 1454 3\n");

        foreach ($this->referensi()['tambahan'] as $baris) {
            $k = $kalender->lengkap(Carbon::parse($baris['d']));

            $this->assertSame($baris['tgl'], $k['tglHijriah'], $baris['d']);
            $this->assertSame($baris['bl'], $k['blHijriah'], $baris['d']);
            $this->assertSame($baris['th'], $k['thHijriah'], $baris['d']);
            $this->assertSame($baris['pasti'], $k['pasti'], $baris['d']);
        }

        $this->assertSame($this->referensi()['batas'], (new KalenderKhgt())->batasTabel());
    }

    public function test_tanggal_penting_sesuai_tabel_resmi(): void
    {
        $kalender = new KalenderKhgt();

        $this->assertSame('23 Jumadilakhir 1448 H', $kalender->lengkap(Carbon::create(2026, 12, 2))['hijriah']);
        $this->assertSame('Rabu Pon', $kalender->lengkap(Carbon::create(2026, 12, 2))['hariPasaran']);
        $this->assertSame('1 Ramadan 1448 H', $kalender->lengkap(Carbon::create(2027, 2, 8))['hijriah']);
        $this->assertTrue($kalender->lengkap(Carbon::create(2027, 2, 8))['ramadan']);
        $this->assertSame('1 Syawal 1448 H', $kalender->lengkap(Carbon::create(2027, 3, 9))['hijriah']);
    }

    public function test_patokan_pasaran_17_agustus_1945_adalah_jumat_legi(): void
    {
        $this->assertSame('Jumat Legi', (new KalenderKhgt())->lengkap(Carbon::create(1945, 8, 17))['hariPasaran']);
    }

    public function test_di_luar_tabel_ditandai_taksiran(): void
    {
        $k = (new KalenderKhgt())->lengkap(Carbon::create(2033, 1, 1));

        $this->assertFalse($k['pasti']);
        $this->assertNotNull($k['hijriah']);
    }

    public function test_sebelum_tabel_tidak_punya_tanggal_hijriah(): void
    {
        $k = (new KalenderKhgt())->lengkap(Carbon::create(2026, 1, 1));

        $this->assertNull($k['hijriah']);
    }

    public function test_awal_bulan_hijriah_dari_tabel(): void
    {
        $kalender = new KalenderKhgt();

        $this->assertSame('2027-02-08', $kalender->awalBulanHijriah(1448, 9)?->format('Y-m-d'));
        $this->assertSame('2027-03-09', $kalender->awalBulanHijriah(1448, 10)?->format('Y-m-d'));
        $this->assertNull($kalender->awalBulanHijriah(1400, 1));
    }

    public function test_batas_tabel_11_april_2032(): void
    {
        $this->assertSame('11 April 2032', (new KalenderKhgt())->batasTabel());
    }
}
