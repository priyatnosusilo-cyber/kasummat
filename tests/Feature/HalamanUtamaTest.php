<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Jamaah;
use App\Models\Tenant;
use App\Services\StatistikPublik;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

class HalamanUtamaTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(StatistikPublik::KUNCI);
    }

    private function lembaga(int $n, array $timpa = []): Tenant
    {
        return $this->daftarLembaga('uji-'.$n, 'masjid', array_merge([
            'nama' => 'Masjid Rahasia '.$n,
            'email' => 'pengurus'.$n.'@contoh.test',
        ], $timpa));
    }

    private function isiData(Tenant $t, int $guru, int $jamaah, int $kuitansi): void
    {
        $t->run(function () use ($guru, $jamaah, $kuitansi): void {
            for ($i = 0; $i < $guru; $i++) {
                Guru::create(['nama' => 'Guru '.$i, 'aktif' => true]);
            }
            Guru::create(['nama' => 'Guru Nonaktif', 'aktif' => false]);
            for ($i = 0; $i < $jamaah; $i++) {
                Jamaah::create(['nama' => 'Jamaah '.$i]);
            }
            for ($i = 1; $i <= $kuitansi + 1; $i++) {
                DB::table('kuitansi')->insert([
                    'jenis' => 'infaq', 'nomor' => 'T/'.$i, 'tahun' => 2026, 'nomor_urut' => $i, 'tanggal' => '2026-12-01',
                    'jumlah' => 10000, 'terbilang' => 'sepuluh ribu rupiah', 'token' => 'tok'.$i,
                    'status' => $i === $kuitansi + 1 ? 'void' : 'aktif', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function test_halaman_utama_memuat_kontak_tagline_dan_tanpa_tpq(): void
    {
        $this->get('http://localhost/')
            ->assertOk()
            ->assertSee('Menjaga Amanah,', false)
            ->assertSee('Menguatkan Kepercayaan.', false)
            ->assertSee('https://wa.me/6287700121562', false)
            ->assertSee('0877 0012 1562', false)
            ->assertSee('mailto:priyatnosusilomm@gmail.com', false)
            ->assertSee('Jawa Tengah')
            ->assertSee('Pengalaman para pengurus')
            ->assertDontSee('TPQ')
            ->assertDontSee('Kesaksian')
            ->assertSee('Daftarkan lembaga');
    }

    public function test_di_bawah_ambang_angka_adalah_target_bertanda_bintang(): void
    {
        $this->lembaga(1);
        $this->lembaga(2);

        $r = $this->get('http://localhost/')->assertOk();

        $r->assertSee('3.560', false)
            ->assertSee('1.240', false)
            ->assertSee('Target satu tahun ke depan', false)
            ->assertSee('minimal 5 lembaga', false)
            ->assertSee('<sup aria-hidden="true">*</sup>', false);
    }

    public function test_setelah_lima_lembaga_angka_sebenarnya_tampil_tanpa_bintang_dan_tanpa_nama(): void
    {
        $t1 = $this->lembaga(1);
        $t2 = $this->lembaga(2);
        foreach ([3, 4, 5] as $n) {
            $this->lembaga($n);
        }
        $this->isiData($t1, 3, 10, 7);
        $this->isiData($t2, 2, 5, 1);
        // Lembaga yang sedang dalam masa penghapusan tidak dihitung.
        $dihapus = $this->lembaga(6);
        $this->isiData($dihapus, 9, 99, 99);
        $dihapus->update(['dihapus_pada' => now()->addDays(30)]);

        $r = $this->get('http://localhost/')->assertOk();

        $stat = app(StatistikPublik::class)->ambil();
        $this->assertFalse($stat['target']);
        $this->assertSame(5, $stat['lembaga']);
        $this->assertSame(5, $stat['guru']);
        $this->assertSame(15, $stat['jamaah']);
        $this->assertSame(8, $stat['kuitansi']);

        $r->assertDontSee('Target satu tahun ke depan', false)
            ->assertDontSee('<sup aria-hidden="true">*</sup>', false)
            ->assertDontSee('3.560', false)
            ->assertSee('data-hitung="15"', false)
            ->assertSee('data-hitung="8"', false)
            ->assertDontSee('Masjid Rahasia')
            ->assertDontSee('Jamaah 1')
            ->assertDontSee('pengurus1@contoh.test');
    }

    public function test_angka_disimpan_satu_jam(): void
    {
        $this->lembaga(1);
        $this->assertTrue(app(StatistikPublik::class)->ambil()['target']);

        foreach ([2, 3, 4, 5] as $n) {
            $this->lembaga($n);
        }
        $this->assertTrue(app(StatistikPublik::class)->ambil()['target'], 'masih memakai simpanan');

        app(StatistikPublik::class)->lupakan();
        $this->assertFalse(app(StatistikPublik::class)->ambil()['target']);
    }

    public function test_pendaftaran_ditutup_menghilangkan_tombol_daftar(): void
    {
        config(['pendaftaran.terbuka' => false]);

        $this->get('http://localhost/')
            ->assertOk()
            ->assertDontSee('Daftarkan lembaga')
            ->assertSee('Hubungi kami');
    }

    public function test_masuk_dengan_kode_lembaga_mengarah_ke_halaman_masuknya(): void
    {
        $this->lembaga(1);

        $this->get('http://localhost/masuk-lembaga?kode=UJI-1')
            ->assertRedirect(route('masuk', ['tenant' => 'uji-1']));
    }

    public function test_masuk_dengan_kode_salah_kembali_dengan_pesan_yang_sama(): void
    {
        $this->lembaga(1);

        foreach (['tidak-ada', '', '../etc', 'uji-1; drop'] as $kode) {
            $this->get('http://localhost/masuk-lembaga?kode='.urlencode($kode))
                ->assertRedirect(route('pusat').'#masuk')
                ->assertSessionHasErrors('kode');
        }
    }

    public function test_lembaga_yang_dihapus_tidak_bisa_dimasuki_lewat_kode(): void
    {
        $t = $this->lembaga(1);
        $t->update(['dihapus_pada' => now()->addDays(30)]);

        $this->get('http://localhost/masuk-lembaga?kode=uji-1')->assertSessionHasErrors('kode');
    }

    public function test_ikon_pintasan_dan_pratinjau_tautan_memakai_logo_baru(): void
    {
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertStringStartsWith("\x00\x00\x01\x00", $ico, 'favicon.ico harus ikon sungguhan, bukan berkas kosong');
        $this->assertGreaterThan(1000, strlen($ico));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('KasUmmat', $manifest['name']);
        foreach ($manifest['icons'] as $ikon) {
            $this->assertFileExists(public_path(ltrim($ikon['src'], '/')));
        }
        foreach (['apple-touch-icon.png' => 180, 'icon-192.png' => 192, 'icon-512.png' => 512] as $berkas => $sisi) {
            $this->assertSame([$sisi, $sisi], array_slice(getimagesize(public_path($berkas)), 0, 2), $berkas);
        }
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('img/og-kasummat.png')), 0, 2));
        $this->assertFileDoesNotExist(public_path('icon.svg'), 'ikon lama harus sudah dihapus');

        $this->get('http://localhost/')->assertOk()
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('rel="manifest"', false)
            ->assertSee('property="og:image" content="', false)
            ->assertSee('img/og-kasummat.png', false);
        $this->get('http://localhost/kebijakan-privasi')->assertOk()->assertSee('rel="apple-touch-icon"', false)->assertSee('og:title', false);
    }

    public function test_kebijakan_privasi_memuat_kontak(): void
    {
        $this->get('http://localhost/kebijakan-privasi')->assertOk()->assertSee('priyatnosusilomm@gmail.com', false);
    }
}
