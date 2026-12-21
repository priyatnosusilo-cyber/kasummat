<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaKalender;
use App\Models\Tenant;
use App\Support\HariLibur;
use App\Support\KalenderKhgt;
use Carbon\Carbon;
use Tests\TenantTestCase;

class HariLiburTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-libur';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Libur', 'modul' => ['B1', 'D1', 'D2']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_daftar_pemerintah_dipakai_tanpa_cuti_bersama(): void
    {
        $libur = $this->libur('2027-01-01', '2027-12-31');

        $this->assertSame(['Tahun Baru 2027 Masehi'], $libur['2027-01-01']);
        $this->assertContains('Hari Suci Nyepi', $libur['2027-03-08']);
        $this->assertContains('Idulfitri 1448 H', $libur['2027-03-10']);
        $this->assertContains('Idulfitri 1448 H', $libur['2027-03-11']);
        $this->assertContains('Kelahiran Yesus Kristus (Natal)', $libur['2027-12-25']);

        // Cuti bersama tidak ikut: Imlek 5 Feb, Idulfitri 12 dan 15 Maret, Natal 24 Des.
        foreach (['2027-02-05', '2027-03-12', '2027-03-15', '2027-03-25', '2027-05-18', '2027-05-19', '2027-12-24'] as $cuti) {
            $this->assertArrayNotHasKey($cuti, $libur, $cuti.' adalah cuti bersama, bukan libur nasional');
        }
        $libur2026 = $this->libur('2026-01-01', '2026-12-31');
        foreach (['2026-02-16', '2026-03-18', '2026-03-20', '2026-03-23', '2026-05-15', '2026-05-28', '2026-12-24'] as $cuti) {
            $this->assertArrayNotHasKey($cuti, $libur2026, $cuti.' adalah cuti bersama, bukan libur nasional');
        }
    }

    public function test_tanggal_khgt_yang_berbeda_dengan_pemerintah_ditandai_keduanya(): void
    {
        $libur = $this->libur('2027-03-01', '2027-03-31');

        // Pemerintah: Idulfitri 10-11 Maret. Hitungan KHGT jatuh sehari lebih awal, 9 Maret.
        $this->assertContains('Idulfitri 1448 H', $libur['2027-03-10']);
        $this->assertContains('Idulfitri (KHGT)', $libur['2027-03-09']);
    }

    public function test_tahun_tanpa_daftar_memakai_libur_tetap_paskah_dan_hitungan_khgt(): void
    {
        $libur = $this->libur('2028-01-01', '2028-12-31');

        $this->assertContains('Tahun Baru Masehi', $libur['2028-01-01']);
        $this->assertContains('Proklamasi Kemerdekaan RI', $libur['2028-08-17']);
        $this->assertContains('Wafat Yesus Kristus', $libur['2028-04-14']);                 // Paskah 2028: 16 April
        $this->assertContains('Kebangkitan Yesus Kristus (Paskah)', $libur['2028-04-16']);
        $this->assertContains('Kenaikan Yesus Kristus', $libur['2028-05-25']);
        $this->assertNotEmpty(array_filter($libur, fn (array $n) => collect($n)->contains(fn ($x) => str_contains($x, '(KHGT)'))), 'Hari besar Islam KHGT tetap muncul.');
    }

    public function test_kalender_menandai_ahad_dan_hari_libur_merah(): void
    {
        $html = $this->get($this->url('kalender?bulan=2027-03'))->assertOk()->getContent();

        $this->assertStringContainsString('kal-hari kal-hari-merah', $html);   // kepala kolom Ahd
        $this->assertStringContainsString('class="kal-libur-nama">Hari Suci Nyepi', $html);
        $this->assertMatchesRegularExpression('/kal-merah[^>]*>\s*(?:<span class="kal-tgl">\s*)?<button[^>]*data-tanggal="Senin, 8 Maret 2027"/u', $html);
        $this->assertMatchesRegularExpression('/kal-merah/u', $html);

        // Ahad tanpa agenda tetap merah: hitung sel kal-merah >= jumlah Ahad (5 di Maret 2027 + Ahad awal April di grid).
        $this->assertGreaterThanOrEqual(5, substr_count($html, 'kal-merah'));
        $this->assertStringContainsString('tanpa cuti bersama', $html);
    }

    public function test_kolom_kalender_dimulai_dari_ahad(): void
    {
        $urutan = ['>Ahd</div>', '>Sen</div>', '>Sel</div>', '>Rab</div>', '>Kam</div>', '>Jum</div>', '>Sab</div>'];

        // 1 Desember 2026 hari Selasa: sel pertama Ahad 29 November, sel terakhir Sabtu 2 Januari.
        $html = $this->get($this->url('kalender?bulan=2026-12'))->assertOk()->assertSeeInOrder($urutan, false)->getContent();
        preg_match_all('/<span class="kal-tgl">(.*?)<\/span>/s', $html, $sel);
        $tgl = array_map(fn (string $isi) => trim(strip_tags($isi)), $sel[1]);
        $this->assertSame([35, '29', '2'], [count($tgl), $tgl[0], end($tgl)]);

        $this->post($this->url('keluar'));
        $this->get($this->url('jamaah'))->assertOk()->assertSeeInOrder($urutan, false);
    }

    public function test_nama_bulan_hijriah_di_sel_pertama_terakhir_dan_tanggal_satu_hijriah(): void
    {
        // Tampilan Desember 2026 berawal Ahad 29 Nov (Jumadilakhir) dan berakhir Sabtu 2 Jan (Rajab). 1 Rajab (10 Des) juga ditandai.
        $html = $this->get($this->url('kalender?bulan=2026-12'))->assertOk()->getContent();
        preg_match_all('/<span class="kal-h">(.*?)<span class="kal-p">/s', $html, $sel);

        $sebut = fn (string $nama) => count(array_filter($sel[1], fn (string $isi) => str_contains($isi, $nama)));
        $this->assertSame(1, $sebut('Jumadilakhir'), 'sel pertama (29 Nov) menyebut Jumadilakhir');
        $this->assertSame(2, $sebut('Rajab'), 'tanggal 1 Rajab (10 Des) dan sel terakhir (2 Jan) menyebut Rajab');
        $this->assertSame(0, $sebut('Jumadilawal'));

        // Halaman publik memakai aturan yang sama.
        $this->post($this->url('keluar'));
        $publik = $this->get($this->url('jamaah'))->assertOk()->getContent();
        $this->assertSame(3, substr_count($publik, 'class="kal-bln-h"'));
    }

    public function test_agenda_libur_manual_juga_merah_dan_popup_memuat_hari_libur(): void
    {
        $this->post($this->url('agenda'), ['tanggal' => '2027-03-17', 'judul' => 'Libur madrasah', 'jenis' => 'libur'])->assertSessionHasNoErrors();

        $html = $this->get($this->url('kalender?bulan=2027-03'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/kal-merah[^>]*>\s*(?:<span class="kal-tgl">\s*)?<button[^>]*data-tanggal="Rabu, 17 Maret 2027"/u', $html);
        $this->dalamTenant(fn () => $this->assertSame(1, AgendaKalender::query()->count()));
    }

    public function test_halaman_publik_menandai_merah_dan_mendaftar_hari_libur(): void
    {
        $this->post($this->url('keluar'));

        $html = $this->get($this->url('jamaah'))->assertOk()->getContent();

        $this->assertStringContainsString('kal-hari kal-hari-merah', $html);
        $this->assertStringContainsString('kal-merah', $html);
        $this->assertStringContainsString('Merah: Ahad dan hari libur nasional', $html);
    }

    /** @return array<string, list<string>> */
    private function libur(string $awal, string $akhir): array
    {
        return HariLibur::untuk(Carbon::parse($awal), Carbon::parse($akhir), new KalenderKhgt((string) config('kalender.khgt_tambahan', '')));
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::LEMBAGA));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
