<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Kuitansi;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Services\KasService;
use Tests\TenantTestCase;

/** Satu pintu: kuitansi diterbitkan dari kas masuk; menu Kuitansi untuk mencari, cetak ulang, dan kirim. */
class KuitansiSatuPintuTest extends TenantTestCase
{
    private const KODE = 'uji-pintu';

    private int $kas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Pintu', 'modul' => ['B1', 'B2', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->kas = $this->dalamTenant(fn () => AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0, 'aktif' => true])->id);
    }

    public function test_kas_masuk_bisa_langsung_terbitkan_kuitansi_tanpa_dobel(): void
    {
        $this->get($this->url('kas/transaksi/baru?jenis=masuk&kuitansi=1'))->assertOk()->assertSee('Terbitkan kuitansi untuk penyetor');

        $r = $this->post($this->url('kas/transaksi'), $this->isi(250_000) + [
            'terbitkan_kuitansi' => '1', 'jenis_kuitansi' => 'sedekah', 'donatur' => 'Bapak Darmo',
        ])->assertSessionHasNoErrors();

        $k = $this->dalamTenant(fn () => Kuitansi::query()->firstOrFail());
        $r->assertRedirect($this->url('kuitansi/'.$k->id));
        $this->assertSame('sedekah', $k->jenis);
        $this->assertSame('Bapak Darmo', $k->donatur);
        $this->assertSame(250_000, $k->jumlah);
        $this->assertStringStartsWith('SDQ/', $k->nomor);

        // Uang masuk sekali saja.
        $this->dalamTenant(function () use ($k) {
            $this->assertSame(1, TransaksiKas::query()->count());
            $this->assertSame($k->transaksi_id, TransaksiKas::query()->value('id'));
            $this->assertSame(250_000, app(KasService::class)->saldoKasUmum(now()));
        });

        // Di buku kas barisnya bertaut ke kuitansi dan sudah tidak dihitung "tanpa kuitansi".
        $this->get($this->url('kas'))->assertOk()
            ->assertSee(route('kuitansi.lihat', ['tenant' => self::KODE, 'kuitansi' => $k->id]), false)
            ->assertSee('Kas masuk tanpa kuitansi: <b>0</b>', false);
    }

    public function test_kuitansi_wajib_nama_atau_hamba_allah_dan_tidak_menyimpan_kas_bila_gagal(): void
    {
        $this->post($this->url('kas/transaksi'), $this->isi(100_000) + ['terbitkan_kuitansi' => '1', 'jenis_kuitansi' => 'infaq'])
            ->assertSessionHasErrors('donatur');
        $this->dalamTenant(fn () => $this->assertSame(0, TransaksiKas::query()->count()));

        $this->post($this->url('kas/transaksi'), $this->isi(100_000) + ['terbitkan_kuitansi' => '1', 'jenis_kuitansi' => 'infaq', 'anonim' => '1'])
            ->assertSessionHasNoErrors();
        $this->dalamTenant(fn () => $this->assertTrue(Kuitansi::query()->firstOrFail()->anonim));
    }

    public function test_kas_masuk_lama_dibuatkan_kuitansi_tanpa_mencatat_kas_lagi(): void
    {
        $proyek = $this->dalamTenant(fn () => Proyek::create(['nama' => 'Sumur', 'tipe' => 'umum', 'anggaran' => 0, 'status' => 'berjalan'])->id);
        $this->post($this->url('kas/transaksi'), $this->isi(400_000) + ['proyek_id' => $proyek])->assertSessionHasNoErrors();
        $t = $this->dalamTenant(fn () => TransaksiKas::query()->firstOrFail());

        $this->get($this->url('kas'))->assertOk()->assertSee('Buat kuitansi');
        $this->get($this->url("kas/transaksi/{$t->id}/kuitansi"))->assertOk()->assertSee('Rp 400.000');

        $this->post($this->url("kas/transaksi/{$t->id}/kuitansi"), ['jenis_kuitansi' => 'infaq', 'donatur' => 'Ibu Sri'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->dalamTenant(function () use ($t) {
            $k = Kuitansi::query()->firstOrFail();
            $this->assertSame($t->id, $k->transaksi_id);
            $this->assertSame(400_000, $k->jumlah);
            $this->assertSame($t->tanggal->toDateString(), $k->tanggal->toDateString());
            $this->assertSame(1, TransaksiKas::query()->count());
        });

        // Kuitansi kedua untuk transaksi yang sama ditolak; transaksi jadi terkunci.
        $this->post($this->url("kas/transaksi/{$t->id}/kuitansi"), ['jenis_kuitansi' => 'infaq', 'donatur' => 'Ibu Sri'])
            ->assertSessionHasErrors('transaksi');
        $this->get($this->url("kas/transaksi/{$t->id}/kuitansi"))->assertRedirect();
        $this->dalamTenant(fn () => $this->assertSame(1, Kuitansi::query()->count()));
    }

    public function test_kas_keluar_tidak_bisa_diberi_kuitansi(): void
    {
        $this->post($this->url('kas/transaksi'), $this->isi(50_000))->assertSessionHasNoErrors();
        $this->post($this->url('kas/transaksi'), ['jenis' => 'keluar'] + $this->isi(10_000))->assertSessionHasNoErrors();
        $keluar = $this->dalamTenant(fn () => TransaksiKas::query()->where('jenis', 'keluar')->value('id'));

        $this->post($this->url("kas/transaksi/{$keluar}/kuitansi"), ['jenis_kuitansi' => 'infaq', 'donatur' => 'X'])
            ->assertSessionHasErrors('transaksi');
        $this->dalamTenant(fn () => $this->assertSame(0, Kuitansi::query()->count()));
    }

    public function test_menu_kuitansi_bisa_dicari_dan_punya_cetak_serta_whatsapp(): void
    {
        foreach ([['Bapak Darmo', 125_000], ['Ibu Sri', 300_000]] as [$nama, $jumlah]) {
            $this->post($this->url('kas/transaksi'), $this->isi($jumlah) + [
                'terbitkan_kuitansi' => '1', 'jenis_kuitansi' => 'infaq', 'donatur' => $nama,
            ])->assertSessionHasNoErrors();
        }

        $this->get($this->url('kuitansi?cari=darmo'))->assertOk()->assertSee('Bapak Darmo')->assertDontSee('Ibu Sri')
            ->assertSee('Cetak')->assertSee('wa.me', false);
        $this->get($this->url('kuitansi?cari=300.000'))->assertOk()->assertSee('Ibu Sri')->assertDontSee('Bapak Darmo');
        $this->get($this->url('kuitansi?dari=2000-01-01&sampai=2000-12-31'))->assertOk()->assertSee('Kuitansi tidak ditemukan');
        $this->get($this->url('kuitansi'))->assertOk()->assertSee('+ Kas masuk berkuitansi');
    }

    /** @return array<string, mixed> */
    private function isi(int $jumlah): array
    {
        return ['tanggal' => now()->toDateString(), 'akun_id' => $this->kas, 'jenis' => 'masuk', 'jumlah' => $jumlah, 'uraian' => 'Infaq jamaah'];
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::KODE.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::KODE));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
