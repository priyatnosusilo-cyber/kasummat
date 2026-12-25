<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TitipanQurban;
use App\Models\User;
use App\Services\KasService;
use App\Services\TandaTerimaQurbanService;
use Tests\TenantTestCase;

class QurbanTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-qurban';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Qurban', 'modul' => ['B1', 'B2', 'D1', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 5000000])->assertRedirect();
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => 3500000])->assertRedirect();
    }

    public function test_setoran_qurban_adalah_titipan_dan_tidak_menambah_kas_umum(): void
    {
        $kasSebelum = $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), [
            'tanggal' => '2026-10-10',
            'akun_id' => $this->akunId(),
            'nilai' => 500000,
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () use ($kasSebelum) {
            $p = PenabungQurban::query()->first();
            $this->assertSame(500000, (new \App\Services\QurbanService(app(KasService::class)))->saldoPenabung($p));
            $this->assertSame($kasSebelum, app(KasService::class)->saldoKasUmum(now()), 'Setoran qurban tidak menambah kas umum.');
        });
    }

    public function test_tanda_terima_setoran_berupa_pdf_dan_tidak_membuat_transaksi_kas(): void
    {
        $setor = $this->url('qurban/'.$this->penabungId().'/setor');
        $this->post($setor, ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($setor, ['tanggal' => '2026-09-01', 'akun_id' => $this->akunId(), 'nilai' => 250000]);

        [$pertama, $kedua] = $this->dalamTenant(fn () => TitipanQurban::query()->orderBy('id')->pluck('id')->all());
        $jumlahTransaksi = $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->count());

        // Nomor mengikuti urutan pencatatan, jadi setoran bertanggal mundur tidak menggeser yang sudah terbit.
        $this->dalamTenant(function () use ($pertama, $kedua) {
            $daftar = app(TandaTerimaQurbanService::class)->daftar('UJI-QURBAN')->keyBy(fn (array $b) => $b['t']->id);
            $this->assertSame('QRB/UJI-QURBAN/2026/000001', $daftar[$pertama]['nomor']);
            $this->assertSame('QRB/UJI-QURBAN/2026/000002', $daftar[$kedua]['nomor']);
            $this->assertSame(500000, $daftar[$pertama]['saldo']);
            $this->assertSame(750000, $daftar[$kedua]['saldo']);
            $this->assertSame(2, $daftar[$kedua]['ke']);
            $this->assertSame(3500000 - 750000, $daftar[$kedua]['sisa']);
        });

        // Arsip tanda terima pindah ke tab sendiri.
        $this->get($this->url('qurban'))->assertOk()->assertDontSee('Riwayat setoran')->assertSee('Tanda terima');
        $this->get($this->url('qurban/tanda-terima'))->assertOk()->assertSee('QRB/UJI-QURBAN/2026/000002');

        // Bawaannya dibuka di browser supaya bisa langsung dicetak; ?unduh=1 untuk menyimpan.
        $pdf = $this->get($this->url("qurban/titipan/{$pertama}/tanda-terima.pdf"))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringStartsWith('inline;', (string) $pdf->headers->get('Content-Disposition'));
        $this->assertStringContainsString('tanda-terima-QRB-UJI-QURBAN-2026-000001.pdf', (string) $pdf->headers->get('Content-Disposition'));
        $unduh = $this->get($this->url("qurban/titipan/{$pertama}/tanda-terima.pdf?unduh=1"))->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $unduh->headers->get('Content-Disposition'));

        $this->assertSame($jumlahTransaksi, $this->dalamTenant(fn () => \App\Models\TransaksiKas::query()->count()));
    }

    public function test_tanda_terima_hanya_untuk_setoran(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($this->url('qurban/'.$this->penabungId().'/kembali'), ['tanggal' => '2026-10-11', 'akun_id' => $this->akunId(), 'nilai' => 100000]);
        $id = $this->dalamTenant(fn () => TitipanQurban::query()->where('jenis', 'kembali')->value('id'));

        $this->get($this->url("qurban/titipan/{$id}/tanda-terima.pdf"))->assertNotFound();
    }

    public function test_daftar_penabung_bisa_dicari_disaring_dan_diurutkan(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Bu Zahra', 'target' => 1000000])->assertRedirect();
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Umar', 'target' => 1000000])->assertRedirect();
        $umar = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Pak Umar')->value('id'));
        $this->post($this->url('qurban/'.$umar.'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000000])->assertSessionHasNoErrors();
        // Satu permintaan kosong supaya pesan sukses dari langkah di atas tidak ikut terbaca assertDontSee.
        $this->get($this->url('qurban'))->assertOk();

        // Ketik nama: hanya yang cocok yang tampil.
        $this->get($this->url('qurban?cari=zahra'))->assertOk()
            ->assertSee('Bu Zahra')->assertDontSee('Pak Umar')->assertSee('1 dari 3 orang');

        // Target terpenuhi, belum penuh, dan belum menyetor sama sekali.
        $this->get($this->url('qurban?saring=lunas&cari=umar'))->assertOk()->assertSee('Pak Umar')->assertSee('1 dari 3 orang');
        $this->get($this->url('qurban?saring=lunas&cari=zahra'))->assertOk()->assertSee('0 dari 3 orang');
        $this->get($this->url('qurban?saring=belum&cari=zahra'))->assertOk()->assertSee('1 dari 3 orang');
        $this->get($this->url('qurban?saring=kosong&cari=umar'))->assertOk()->assertSee('0 dari 3 orang');

        // Urutan nama.
        $az = $this->get($this->url('qurban?urut=a-z'))->getContent();
        $za = $this->get($this->url('qurban?urut=z-a'))->getContent();
        $this->assertLessThan(strpos($az, 'Pak Umar'), strpos($az, 'Bu Zahra'), 'A-Z: Bu Zahra di atas Pak Umar.');
        $this->assertLessThan(strpos($za, 'Bu Zahra'), strpos($za, 'Pak Umar'), 'Z-A: Pak Umar di atas Bu Zahra.');
    }

    public function test_penabung_tanpa_titipan_bisa_dihapus_dan_yang_sudah_menyetor_tidak(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Salah Ketik', 'target' => 0])->assertRedirect();
        $salah = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Salah Ketik')->value('id'));

        $this->get($this->url('qurban'))->assertOk()->assertSee('Hapus penabung');

        $this->delete($this->url('qurban/penabung/'.$salah))->assertSessionHasNoErrors();
        $this->assertNull($this->dalamTenant(fn () => PenabungQurban::query()->find($salah)));

        // Sudah pernah menyetor: tidak boleh dihapus walau saldonya sudah nol karena dikembalikan.
        $hasan = $this->penabungId();
        $this->post($this->url('qurban/'.$hasan.'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 200000]);
        $this->post($this->url('qurban/'.$hasan.'/kembali'), ['tanggal' => '2026-10-12', 'akun_id' => $this->akunId(), 'nilai' => 200000]);

        $this->delete($this->url('qurban/penabung/'.$hasan))->assertSessionHasErrors('penabung');
        $this->assertNotNull($this->dalamTenant(fn () => PenabungQurban::query()->find($hasan)));
    }

    public function test_petugas_kas_tidak_bisa_menghapus_penabung(): void
    {
        $id = $this->penabungId();
        $this->post($this->url('keluar'));
        $this->dalamTenant(function () {
            \App\Models\User::create(['name' => 'Petugas', 'email' => 'petugas@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas');
        });
        $this->post($this->url('masuk'), ['email' => 'petugas@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->delete($this->url('qurban/penabung/'.$id))->assertForbidden();
        $this->assertNotNull($this->dalamTenant(fn () => PenabungQurban::query()->find($id)));
    }

    public function test_pengembalian_tidak_boleh_melebihi_saldo_titipan(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 300000]);

        $this->post($this->url('qurban/'.$this->penabungId().'/kembali'), [
            'tanggal' => '2026-10-11',
            'akun_id' => $this->akunId(),
            'nilai' => 400000,
        ])->assertSessionHasErrors('nilai');
    }

    public function test_dana_titipan_dipakai_hewan_dicatat_di_proyek_kurban_tanpa_mengubah_kas_umum(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Kurban 1448 H', 'tipe' => 'kurban', 'anggaran' => 3500000])->assertRedirect();
        $proyekId = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000000]);
        $kasSebelum = $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));

        $this->post($this->url('qurban/'.$this->penabungId().'/pakai'), [
            'tanggal' => '2026-11-05',
            'akun_id' => $this->akunId(),
            'nilai' => 800000,
            'proyek_id' => $proyekId,
        ])->assertSessionHasNoErrors();

        $this->dalamTenant(function () use ($kasSebelum, $proyekId) {
            $this->assertSame($kasSebelum, app(KasService::class)->saldoKasUmum(now()), 'Pemakaian titipan tidak mengurangi kas umum.');
            $this->assertSame(200000, (new \App\Services\QurbanService(app(KasService::class)))->saldoPenabung(PenabungQurban::query()->first()));
            $this->assertSame(800000, (int) TitipanQurban::query()->where('jenis', 'pakai')->sum('nilai'));
            $this->assertSame(800000, (int) \App\Models\TransaksiKas::query()->where('proyek_id', $proyekId)->where('jenis', 'keluar')->sum('jumlah'));
        });
    }

    public function test_pemakaian_hanya_ke_proyek_kurban(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi', 'tipe' => 'umum', 'anggaran' => 0]);
        $proyekUmum = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);

        $this->post($this->url('qurban/'.$this->penabungId().'/pakai'), [
            'tanggal' => '2026-11-05',
            'akun_id' => $this->akunId(),
            'nilai' => 100000,
            'proyek_id' => $proyekUmum,
        ])->assertSessionHasErrors('proyek_id');
    }

    public function test_petugas_kas_tidak_bisa_mencatat_titipan(): void
    {
        $this->dalamTenant(fn () => User::create(['name' => 'Petugas', 'email' => 'pq@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas'));
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pq@contoh.test', 'password' => 'rahasia123']);

        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 1000])
            ->assertForbidden();
    }

    public function test_modul_qurban_mati_menyembunyikan_halaman(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1', 'B4']])->assertSessionHasNoErrors();

        $this->get($this->url('qurban'))->assertNotFound();
    }

    public function test_data_jamaah_bisa_ditambah_dan_dicari(): void
    {
        $this->post($this->url('data-jamaah'), ['nama' => 'Ibu Sri Wahyuni', 'kontak' => '081234567890'])->assertRedirect();

        $this->get($this->url('data-jamaah?cari=Sri'))->assertOk()->assertSee('Ibu Sri Wahyuni', false);
        $this->get($this->url('data-jamaah?cari=Tidak'))->assertDontSee('Ibu Sri Wahyuni', false);
    }

    public function test_halaman_qurban_menampilkan_penabung_dan_titipan(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 250000]);

        $this->get($this->url('qurban'))
            ->assertOk()
            ->assertSee('Pak Hasan', false)
            ->assertSee('Rp 250.000', false)
            ->assertSee('Titipan qurban', false);
    }

    public function test_tab_tanda_terima_bisa_dicari_disaring_dan_diurutkan(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Bu Zahra', 'target' => 1000000])->assertRedirect();
        $zahra = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Bu Zahra')->value('id'));
        $hasan = $this->penabungId();

        $this->post($this->url("qurban/{$hasan}/setor"), ['tanggal' => '2025-11-05', 'akun_id' => $this->akunId(), 'nilai' => 300000])->assertSessionHasNoErrors();
        $this->post($this->url("qurban/{$zahra}/setor"), ['tanggal' => '2026-10-02', 'akun_id' => $this->akunId(), 'nilai' => 450000])->assertSessionHasNoErrors();
        $this->post($this->url("qurban/{$hasan}/setor"), ['tanggal' => '2026-10-20', 'akun_id' => $this->akunId(), 'nilai' => 125000])->assertSessionHasNoErrors();

        // Bawaan: terbaru dulu.
        $this->get($this->url('qurban/tanda-terima'))->assertOk()
            ->assertSeeInOrder(['Rp 125.000', 'Rp 450.000', 'Rp 300.000']);

        // Cari nama, nomor, dan nilai.
        $this->get($this->url('qurban/tanda-terima?cari=zahra'))->assertOk()
            ->assertSee('Rp 450.000')->assertDontSee('Rp 125.000')->assertDontSee('Rp 300.000');
        $this->get($this->url('qurban/tanda-terima?cari='.urlencode('QRB/UJI-QURBAN/2025')))->assertOk()
            ->assertSee('Rp 300.000')->assertDontSee('Rp 450.000');
        $this->get($this->url('qurban/tanda-terima?cari=125.000'))->assertOk()
            ->assertSee('Rp 125.000')->assertDontSee('Rp 450.000');

        // Saring tahun dan rentang tanggal.
        $this->get($this->url('qurban/tanda-terima?tahun=2025'))->assertOk()
            ->assertSee('Rp 300.000')->assertDontSee('Rp 450.000');
        $this->get($this->url('qurban/tanda-terima?dari=2026-10-01&sampai=2026-10-10'))->assertOk()
            ->assertSee('Rp 450.000')->assertDontSee('Rp 125.000')->assertDontSee('Rp 300.000');

        // Urutan nilai dan nama.
        $this->get($this->url('qurban/tanda-terima?urut=besar'))->assertOk()
            ->assertSeeInOrder(['Rp 450.000', 'Rp 300.000', 'Rp 125.000']);
        $this->get($this->url('qurban/tanda-terima?urut=z-a'))->assertOk()
            ->assertSeeInOrder(['Pak Hasan', 'Bu Zahra']);
        $this->get($this->url('qurban/tanda-terima?urut=lama'))->assertOk()
            ->assertSeeInOrder(['Rp 300.000', 'Rp 450.000', 'Rp 125.000']);
    }

    public function test_cetak_gabungan_mengikuti_saringan(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-11', 'akun_id' => $this->akunId(), 'nilai' => 200000]);

        $pdf = $this->get($this->url('qurban/tanda-terima/cetak.pdf?tahun=2026'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get($this->url('qurban/tanda-terima')); // buang pesan kilat
        $this->from($this->url('qurban/tanda-terima'))->get($this->url('qurban/tanda-terima/cetak.pdf?cari=tidak-ada-orangnya'))
            ->assertRedirect($this->url('qurban/tanda-terima'))
            ->assertSessionHasErrors('cetak');
    }

    public function test_tautan_tanda_terima_bisa_dibuka_penabung_tanpa_login(): void
    {
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($this->url('qurban/'.$this->penabungId().'/kembali'), ['tanggal' => '2026-10-11', 'akun_id' => $this->akunId(), 'nilai' => 100000]);

        [$token, $tokenKembali] = $this->dalamTenant(fn () => [
            TitipanQurban::query()->where('jenis', 'setor')->value('token'),
            TitipanQurban::query()->where('jenis', 'kembali')->value('token'),
        ]);
        $this->assertSame(40, strlen((string) $token));
        $this->assertNull($tokenKembali, 'Pengembalian tidak punya tanda terima.');

        $this->post($this->url('keluar'));

        $this->get($this->url("qurban/cek/{$token}"))->assertOk()
            ->assertSee('QRB/', false)->assertSee('Rp 500.000')->assertSee('Tanda terima sah')
            ->assertDontSee('Pak Hasan');
        $pdf = $this->get($this->url("qurban/cek/{$token}/tanda-terima.pdf"))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get($this->url('qurban/cek/'.str_repeat('x', 40)))->assertNotFound();
        $this->get($this->url('qurban/cek/pendek'))->assertNotFound();
        $this->get($this->url('qurban/tanda-terima'))->assertRedirect();
    }

    public function test_kirim_whatsapp_langsung_ke_nomor_penabung_bila_tercatat(): void
    {
        $jamaah = $this->dalamTenant(fn () => Jamaah::create(['nama' => 'Bu Aisyah', 'kontak' => '0812-3456-7890', 'aktif' => true])->id);
        $this->post($this->url('qurban/penabung'), ['jamaah_id' => $jamaah, 'target' => 2000000])->assertRedirect();
        $aisyah = $this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Bu Aisyah')->value('id'));

        $this->post($this->url("qurban/{$aisyah}/setor"), ['tanggal' => '2026-10-10', 'akun_id' => $this->akunId(), 'nilai' => 500000]);
        $this->post($this->url('qurban/'.$this->penabungId().'/setor'), ['tanggal' => '2026-10-11', 'akun_id' => $this->akunId(), 'nilai' => 250000]);

        $halaman = $this->get($this->url('qurban/tanda-terima'))->assertOk();
        $halaman->assertSee('https://wa.me/6281234567890?text=', false);
        $halaman->assertSee('https://wa.me/?text=', false); // Pak Hasan tanpa nomor: pilih kontak sendiri
        $halaman->assertSee(rawurlencode('Sisa menuju target: Rp 1.500.000.'), false);
        $halaman->assertSee('/qurban/cek/', false);

        $this->assertSame('6281234567890', TandaTerimaQurbanService::nomorWa('+62 812 3456 7890'));
        $this->assertSame('6281234567890', TandaTerimaQurbanService::nomorWa('81234567890'));
        $this->assertNull(TandaTerimaQurbanService::nomorWa('Jl. Melati 3'));
        $this->assertNull(TandaTerimaQurbanService::nomorWa('0291-123456'));
        $this->assertNull(TandaTerimaQurbanService::nomorWa(null));
    }

    private function penabungId(): int
    {
        return $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
    }

    private function akunId(): int
    {
        return $this->dalamTenant(fn () => AkunKas::query()->value('id'));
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
