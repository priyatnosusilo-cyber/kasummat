<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Kuitansi;
use App\Models\PindahPos;
use App\Models\Proyek;
use App\Models\Santri;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\Unit;
use App\Services\KasService;
use App\Support\SubLembaga;
use Tests\TenantTestCase;

class SubLembagaTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-unit';

    private int $akun;

    private int $masjid;

    private int $tpq;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Yayasan Uji', 'modul' => ['B1', 'B2', 'B4', 'E1', 'A1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->akun = $this->dalamTenant(fn () => AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 1_000_000, 'aktif' => true])->id);

        $this->post($this->url('lembaga/unit'), ['nama' => 'Masjid Baitul Uji', 'jenis' => 'masjid'])->assertSessionHasNoErrors();
        $this->post($this->url('lembaga/unit'), ['nama' => 'TPQ Cahaya Uji', 'jenis' => 'tpq'])->assertSessionHasNoErrors();
        [$this->masjid, $this->tpq] = $this->dalamTenant(fn () => [
            Unit::query()->where('jenis', 'masjid')->value('id'),
            Unit::query()->where('jenis', 'tpq')->value('id'),
        ]);
    }

    public function test_saldo_per_pos_unit_jumlahnya_sama_dengan_kas_umum(): void
    {
        $this->catat('masuk', 500_000, $this->masjid);
        $this->catat('keluar', 200_000, $this->masjid);
        $this->catat('masuk', 300_000, $this->tpq);
        $this->catat('masuk', 100_000, null);

        $saldo = $this->dalamTenant(fn () => SubLembaga::saldo(1_700_000, now(), 'Umum'));

        $this->assertSame(
            ['Umum' => 1_100_000, 'Masjid Baitul Uji' => 300_000, 'TPQ Cahaya Uji' => 300_000],
            array_column($saldo, 'saldo', 'nama'),
        );
        $this->get($this->url('kas'))->assertOk()->assertSee('Saldo per pos sub lembaga')->assertSee('TPQ Cahaya Uji');
        $this->get($this->url('keuangan'))->assertOk()->assertSee('Saldo per pos sub lembaga');
    }

    public function test_saringan_pos_hanya_menampilkan_transaksi_unit_itu(): void
    {
        $this->catat('masuk', 500_000, $this->masjid, 'Kotak masjid');
        $this->catat('masuk', 300_000, $this->tpq, 'Iuran tpq');

        $this->get($this->url('kas?pos_unit='.$this->tpq))->assertOk()->assertSee('Iuran tpq')->assertDontSee('Kotak masjid');
        $this->get($this->url('kas?pos_unit=umum'))->assertOk()->assertDontSee('Iuran tpq')->assertDontSee('Kotak masjid');
    }

    public function test_infaq_pendidikan_masuk_pos_unit_santri_dan_kuitansi_menyebut_unit(): void
    {
        $this->post($this->url('lembaga/unit-kegiatan'), ['kegiatan' => ['santri' => $this->tpq]])->assertSessionHasNoErrors();
        $santri = $this->dalamTenant(fn () => Santri::create(['nama' => 'Santri Uji', 'nama_wali' => 'Wali Uji', 'aktif' => true])->id);

        $this->post($this->url('santri/infaq'), [
            'santri_id' => $santri, 'bulan' => now()->format('Y-m'), 'tanggal' => now()->toDateString(),
            'akun_id' => $this->akun, 'jumlah' => 25_000,
        ])->assertSessionHasNoErrors();

        [$kuitansi, $unitKas] = $this->dalamTenant(fn () => [Kuitansi::query()->latest('id')->first(), TransaksiKas::query()->latest('id')->value('unit_id')]);
        $this->assertSame($this->tpq, $kuitansi->unit_id);
        $this->assertSame($this->tpq, $unitKas);
        $this->get($this->url('kuitansi/'.$kuitansi->id))->assertOk()->assertSee('Sub lembaga')->assertSee('TPQ Cahaya Uji');
        $this->get($this->url('kuitansi/'.$kuitansi->id.'/pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($this->url('santri'))->assertOk()->assertSee('TPQ Cahaya Uji');
    }

    public function test_pembatalan_kuitansi_mengembalikan_di_pos_yang_sama(): void
    {
        $this->post($this->url('kuitansi'), [
            'jenis' => 'infaq', 'tanggal' => now()->toDateString(), 'akun_id' => $this->akun, 'jumlah' => 50_000, 'unit_id' => $this->masjid,
        ])->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => Kuitansi::query()->latest('id')->value('id'));

        $this->post($this->url('kuitansi/'.$id.'/batalkan'), ['alasan' => 'Salah nominal'])->assertSessionHasNoErrors();

        $pos = $this->dalamTenant(fn () => TransaksiKas::query()->orderBy('id')->pluck('unit_id', 'jenis')->all());
        $this->assertSame(['masuk' => $this->masjid, 'keluar' => $this->masjid], $pos);
    }

    public function test_transaksi_proyek_ikut_pos_unit_proyek(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Atap TPQ', 'tipe' => array_key_first(Proyek::TIPE), 'anggaran' => 1_000_000, 'unit_id' => $this->tpq])->assertSessionHasNoErrors();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url('proyek/'.$proyek.'/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akun, 'jenis' => 'masuk', 'jumlah' => 75_000, 'uraian' => 'Donasi atap',
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->tpq, $this->dalamTenant(fn () => TransaksiKas::query()->latest('id')->value('unit_id')));
    }

    public function test_unit_terpakai_tidak_bisa_dihapus_dan_hanya_ketua_yang_mengatur(): void
    {
        $this->catat('masuk', 10_000, $this->masjid);

        $this->delete($this->url('lembaga/unit/'.$this->masjid))->assertSessionHasErrors('unit');
        $this->delete($this->url('lembaga/unit/'.$this->tpq))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->dalamTenant(fn () => Unit::query()->count()));
        $this->post($this->url('lembaga/unit'), ['nama' => 'Masjid Baitul Uji', 'jenis' => 'masjid'])->assertSessionHasErrors('nama');
        $this->get($this->url('lembaga/pengaturan'))->assertOk()->assertSee('Sub lembaga')->assertSee('Nama per kegiatan');

        $this->post($this->url('keluar'));
        $this->post($this->url('lembaga/unit'), ['nama' => 'Tanpa Masuk', 'jenis' => 'lain'])->assertRedirect();
        $this->assertSame(1, $this->dalamTenant(fn () => Unit::query()->count()));
    }

    public function test_lembaga_tanpa_unit_tidak_melihat_pos(): void
    {
        $this->delete($this->url('lembaga/unit/'.$this->masjid));
        $this->delete($this->url('lembaga/unit/'.$this->tpq));

        $this->get($this->url('kas'))->assertOk()->assertDontSee('Saldo per pos sub lembaga')->assertDontSee('name="pos_unit"', false);
        $this->get($this->url('kuitansi/baru'))->assertOk()->assertDontSee('Pos sub lembaga');
    }

    public function test_pindah_antar_pos_tidak_mengubah_total_kas_dan_bukan_penerimaan(): void
    {
        $this->pindah('umum', (string) $this->tpq, 400_000)->assertSessionHasNoErrors();
        $this->pindah((string) $this->tpq, (string) $this->masjid, 150_000)->assertSessionHasNoErrors();

        $saldo = $this->dalamTenant(fn () => SubLembaga::saldo(app(KasService::class)->saldoKasUmum(now()), now(), 'Umum'));
        $this->assertSame(['Umum' => 600_000, 'Masjid Baitul Uji' => 150_000, 'TPQ Cahaya Uji' => 250_000], array_column($saldo, 'saldo', 'nama'));

        [$kas, $rekap] = $this->dalamTenant(fn () => [
            app(KasService::class)->saldoKasUmum(now()),
            app(KasService::class)->rekap(now()),
        ]);
        $this->assertSame(1_000_000, $kas);
        $this->assertSame([0, 0], [$rekap['masuk'], $rekap['keluar']]);
        $this->assertSame(0, $this->dalamTenant(fn () => TransaksiKas::query()->count()));

        $this->get($this->url('kas'))->assertOk()->assertSee('Pindah dana')->assertSee('Umum → TPQ Cahaya Uji');
        $this->get($this->url('kas/pindah'))->assertOk()->assertSee('Riwayat');
        $this->get($this->url('kas/ekspor/pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($this->url('kas/ekspor/xlsx'))->assertOk();
    }

    public function test_pindah_ditolak_bila_saldo_kurang_pos_sama_atau_bulan_ditutup(): void
    {
        $this->pindah('umum', (string) $this->tpq, 1_000_001)->assertSessionHasErrors('jumlah');
        $this->pindah((string) $this->masjid, 'umum', 1)->assertSessionHasErrors('jumlah');
        $this->pindah('umum', 'umum', 10_000)->assertSessionHasErrors('ke');

        $lalu = now()->subMonthNoOverflow()->startOfMonth();
        $this->post($this->url('kas/tutup'), ['bulan' => $lalu->format('Y-m')])->assertSessionHasNoErrors();
        $this->pindah('umum', (string) $this->tpq, 10_000, $lalu->toDateString())->assertSessionHasErrors('tanggal');

        $this->assertSame(0, $this->dalamTenant(fn () => PindahPos::query()->count()));
    }

    public function test_pembatalan_pindah_dan_unit_yang_pernah_dipakai_tidak_bisa_dihapus(): void
    {
        $this->pindah('umum', (string) $this->tpq, 200_000)->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => PindahPos::query()->value('id'));

        $this->delete($this->url('lembaga/unit/'.$this->tpq))->assertSessionHasErrors('unit');

        // Dana sudah terpakai di pos tujuan: tidak bisa dibatalkan begitu saja.
        $this->catat('keluar', 50_000, $this->tpq);
        $this->delete($this->url('kas/pindah/'.$id))->assertSessionHasErrors('pindah');

        $this->catat('masuk', 50_000, $this->tpq);
        $this->delete($this->url('kas/pindah/'.$id))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->dalamTenant(fn () => PindahPos::query()->count()));
    }

    private function pindah(string $dari, string $ke, int $jumlah, ?string $tanggal = null): \Illuminate\Testing\TestResponse
    {
        return $this->post($this->url('kas/pindah'), [
            // Kode pilihan formulir: "umum" atau "u:{id unit}".
            'tanggal' => $tanggal ?? now()->toDateString(),
            'dari' => ctype_digit($dari) ? 'u:'.$dari : $dari,
            'ke' => ctype_digit($ke) ? 'u:'.$ke : $ke,
            'jumlah' => $jumlah, 'alasan' => 'Hasil rapat pengurus',
        ]);
    }

    private function catat(string $jenis, int $jumlah, ?int $unit, string $uraian = 'Uji'): void
    {
        $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->akun, 'jenis' => $jenis, 'jumlah' => $jumlah, 'uraian' => $uraian, 'unit_id' => $unit,
        ])->assertSessionHasNoErrors();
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
