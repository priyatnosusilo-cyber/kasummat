<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Kuitansi;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Support\Rupiah;
use Tests\TenantTestCase;

/** Semua PDF bisa diunduh dan isinya tidak memuat istilah yang membingungkan. */
class LaporanPdfTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-laporan-pdf';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutExceptionHandling();
        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji PDF', 'modul' => ['B1', 'B2', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123']);
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '1000000']);
    }

    public function test_semua_pdf_terunduh_sebagai_pdf(): void
    {
        $akun = $this->dalamTenant(fn () => AkunKas::query()->value('id'));
        $this->post($this->url('kas/transaksi'), ['tanggal' => now()->toDateString(), 'akun_id' => (string) $akun, 'jenis' => 'masuk', 'jumlah' => '500000', 'uraian' => 'Infaq']);
        $this->post($this->url('proyek'), ['nama' => 'Serambi', 'tipe' => 'umum', 'anggaran' => '1000000', 'status' => 'berjalan']);
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => '3500000']);
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url("qurban/{$penabung}/setor"), ['tanggal' => now()->toDateString(), 'akun_id' => (string) $akun, 'nilai' => '100000']);
        $this->post($this->url('kuitansi'), ['jenis' => 'infaq', 'tanggal' => now()->toDateString(), 'akun_id' => (string) $akun, 'jumlah' => '150000', 'donatur' => 'Hamba Allah', 'uraian' => 'Infaq pembangunan']);
        $kuitansi = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));

        foreach ([
            'qurban/laporan.pdf', "proyek/{$proyek}/laporan.pdf", "kuitansi/{$kuitansi}/pdf",
            'kas/ekspor/pdf?bulan='.now()->format('Y-m'), 'kas/ekspor/pdf?mode=minggu&minggu='.now()->toDateString(),
        ] as $jalur) {
            $respons = $this->get($this->url($jalur))->assertOk();
            $this->assertStringStartsWith('%PDF', $respons->getContent(), $jalur);
        }
    }

    public function test_laporan_qurban_tidak_menyebut_kas_umum(): void
    {
        $html = view('laporan.qurban', [
            'namaLembaga' => 'Masjid Uji', 'dicetak' => '01 Januari 2027 08:00',
            'daftar' => collect(), 'totalTitipan' => 300000, 'riwayat' => collect(), 'jenis' => [],
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ])->render();

        $this->assertStringNotContainsStringIgnoringCase('kas umum', $html);
        $this->assertStringContainsString('Rp 300.000', $html);
    }

    public function test_logo_lembaga_dan_tagline_tampil_di_kop_dan_kaki_pdf(): void
    {
        $this->post($this->url('lembaga/logo'), ['logo' => \Illuminate\Http\UploadedFile::fake()->image('logo.png', 120, 120)])->assertSessionHasNoErrors();

        $html = $this->dalamTenant(fn () => view('laporan._kop', ['namaLembaga' => 'Masjid Uji PDF'])->render()
            .view('laporan._kaki')->render());

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Masjid Uji PDF', $html);
        $this->assertStringContainsString('Didukung oleh KasUmmat', $html);
        $this->assertStringContainsString('Menjaga Amanah, Menguatkan Kepercayaan.', $html);

        // Dengan logo, semua PDF tetap berhasil dibuat.
        $akun = $this->dalamTenant(fn () => AkunKas::query()->value('id'));
        $this->post($this->url('kuitansi'), ['jenis' => 'infaq', 'tanggal' => now()->toDateString(), 'akun_id' => (string) $akun, 'jumlah' => '50000', 'donatur' => 'A', 'uraian' => 'Infaq']);
        $kuitansi = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));
        foreach (['qurban/laporan.pdf', "kuitansi/{$kuitansi}/pdf", 'kas/ekspor/pdf'] as $jalur) {
            $isi = $this->get($this->url($jalur))->assertOk()->getContent();
            $this->assertStringStartsWith('%PDF', $isi, $jalur);
            $this->assertStringContainsString('/Subtype /Image', $isi, "Logo tidak tertanam di {$jalur}");
        }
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
