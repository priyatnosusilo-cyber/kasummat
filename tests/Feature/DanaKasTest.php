<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Pinjaman;
use App\Models\PindahPos;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\KasService;
use App\Support\DanaKas;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/** Tahap 1 pengaman kas: saldo per dana, pindah dana resmi, mutasi antar akun, dan talangan. */
class DanaKasTest extends TenantTestCase
{
    private const KODE = 'uji-dana';

    private int $kas;

    private int $bank;

    private int $proyek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::KODE, 'masjid', ['nama' => 'Masjid Uji Dana', 'modul' => ['B1', 'B2', 'B4']]);
        $this->masuk('ahmad@contoh.test');
        [$this->kas, $this->bank, $this->proyek] = $this->dalamTenant(fn () => [
            AkunKas::create(['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => 0, 'aktif' => true])->id,
            AkunKas::create(['nama' => 'Rekening masjid', 'jenis' => 'bank', 'saldo_awal' => 0, 'aktif' => true])->id,
            Proyek::create(['nama' => 'Gebyar Ramadhan', 'tipe' => 'umum', 'anggaran' => 10_000_000, 'status' => 'berjalan'])->id,
        ]);
    }

    public function test_pengeluaran_tidak_boleh_melebihi_saldo_akun(): void
    {
        $this->transaksi('masuk', 100_000)->assertSessionHasNoErrors();

        $this->transaksi('keluar', 100_001)->assertSessionHasErrors('jumlah');
        $this->transaksi('keluar', 100_000)->assertSessionHasNoErrors();
        $this->assertSame(0, $this->saldoKas());
    }

    public function test_dana_proyek_tidak_bisa_dipakai_untuk_kas_umum(): void
    {
        $this->transaksi('masuk', 300_000)->assertSessionHasNoErrors();
        $this->transaksi('masuk', 1_000_000, $this->proyek)->assertSessionHasNoErrors();

        // Saldo akun 1,3 juta, tapi yang bebas dipakai hanya 300 ribu.
        $galat = $this->transaksi('keluar', 500_000)->assertSessionHasErrors('jumlah');
        $this->assertStringContainsString('Rp 300.000', session('errors')->first('jumlah'));
        $this->transaksi('keluar', 300_000)->assertSessionHasNoErrors();

        // Proyek hanya bisa memakai dananya sendiri.
        $this->transaksi('keluar', 1_000_001, $this->proyek)->assertSessionHasErrors('jumlah');
        $this->transaksi('keluar', 1_000_000, $this->proyek)->assertSessionHasNoErrors();
    }

    public function test_pengeluaran_lewat_halaman_proyek_juga_dijaga(): void
    {
        $this->transaksi('masuk', 500_000)->assertSessionHasNoErrors();

        $this->post($this->url('proyek/'.$this->proyek.'/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->kas, 'jenis' => 'keluar', 'jumlah' => 10_000, 'uraian' => 'Spanduk',
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_memindah_infaq_proyek_yang_sudah_terpakai_ke_kas_umum_ditolak(): void
    {
        $this->transaksi('masuk', 200_000, $this->proyek)->assertSessionHasNoErrors();
        $this->transaksi('keluar', 150_000, $this->proyek)->assertSessionHasNoErrors();
        $masuk = $this->dalamTenant(fn () => TransaksiKas::query()->where('jenis', 'masuk')->value('id'));

        $this->put($this->url('kas/transaksi/'.$masuk), [
            'tanggal' => now()->toDateString(), 'akun_id' => $this->kas, 'jenis' => 'masuk', 'jumlah' => 200_000, 'uraian' => 'Infaq', 'proyek_id' => '',
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame(50_000, $this->dalamTenant(fn () => DanaKas::proyek($this->proyek, now())));
    }

    public function test_pindah_dana_hanya_ketua_dan_dana_proyek_tidak_bisa_diambil_dari_kas_umum(): void
    {
        $this->transaksi('masuk', 100_000)->assertSessionHasNoErrors();
        $this->transaksi('masuk', 400_000, $this->proyek)->assertSessionHasNoErrors();

        // Dari kas umum hanya dana bebasnya yang bisa dipindah.
        $this->pindah('umum', 'p:'.$this->proyek, 100_001)->assertSessionHasErrors('jumlah');

        // Sisa dana proyek dipindah ke kas umum dengan alasan; setelah itu boleh dipakai operasional.
        $this->pindah('p:'.$this->proyek, 'umum', 250_000)->assertSessionHasNoErrors();
        $this->assertSame(150_000, $this->dalamTenant(fn () => DanaKas::proyek($this->proyek, now())));
        $this->assertSame(350_000, $this->dalamTenant(fn () => DanaKas::bebas(null, now())));
        $this->transaksi('keluar', 350_000)->assertSessionHasNoErrors();

        $this->get($this->url('kas/pindah'))->assertOk()->assertSee('Proyek Gebyar Ramadhan');
        $this->get($this->url('kas'))->assertOk()->assertSee('Pindah dana');

        $this->buatPengguna('bendahara@contoh.test', 'bendahara');
        $this->keluar();
        $this->masuk('bendahara@contoh.test');
        $this->get($this->url('kas/pindah'))->assertForbidden();
        $this->pindah('p:'.$this->proyek, 'umum', 1_000)->assertForbidden();
    }

    public function test_mutasi_kas_ke_bank_dalam_satu_langkah(): void
    {
        $this->transaksi('masuk', 500_000)->assertSessionHasNoErrors();

        $this->mutasi($this->kas, $this->bank, 500_001)->assertSessionHasErrors('jumlah');
        $this->mutasi($this->kas, $this->kas, 1_000)->assertSessionHasErrors('ke_akun_id');
        $this->mutasi($this->kas, $this->bank, 400_000)->assertSessionHasNoErrors();

        [$kas, $bank, $rekap] = $this->dalamTenant(fn () => [
            app(KasService::class)->saldoAkun(AkunKas::find($this->kas), now()),
            app(KasService::class)->saldoAkun(AkunKas::find($this->bank), now()),
            app(KasService::class)->rekap(now()),
        ]);
        $this->assertSame([100_000, 400_000], [$kas, $bank]);
        // Bukan penerimaan atau penggunaan.
        $this->assertSame([500_000, 0, 500_000], [$rekap['masuk'], $rekap['keluar'], $rekap['saldo_akhir']]);

        $this->get($this->url('kas'))->assertOk()->assertSee('Pindah antar akun');
        $this->get($this->url('kas/ekspor/pdf'))->assertOk();

        // Batal mutasi ditolak bila uang di bank sudah terpakai.
        $this->transaksi('keluar', 300_000, null, $this->bank)->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => \App\Models\MutasiAkun::query()->value('id'));
        $this->delete($this->url('kas/mutasi/'.$id))->assertSessionHasErrors('mutasi');
    }

    public function test_talangan_dialokasikan_ke_proyek_dan_sisanya_dana_bebas(): void
    {
        $this->post($this->url('kas/pinjaman'), [
            'jenis' => 'talangan', 'nama' => 'Pak Haji Talang', 'jumlah' => 10_000_000, 'tanggal' => now()->toDateString(),
            'akun_id' => $this->kas, 'rencana_selesai' => now()->addYears(10)->toDateString(), 'cicilan_bulanan' => 100_000,
            'alokasi_proyek_id' => $this->proyek, 'alokasi_jumlah' => 6_000_000,
        ])->assertSessionHasNoErrors();

        $this->assertSame(6_000_000, $this->dalamTenant(fn () => DanaKas::proyek($this->proyek, now())));
        $this->assertSame(4_000_000, $this->dalamTenant(fn () => DanaKas::bebas(null, now())));
        // Bukan penerimaan.
        $this->assertSame(0, $this->dalamTenant(fn () => app(KasService::class)->rekap(now())['masuk']));

        // Operasional hanya dari dana bebas; cicilan pun tidak boleh memakai dana proyek.
        $this->transaksi('keluar', 3_500_000)->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => Pinjaman::query()->value('id'));
        $this->post($this->url('kas/pinjaman/'.$id.'/bayar'), ['jumlah' => 600_000, 'tanggal' => now()->toDateString(), 'akun_id' => $this->kas])
            ->assertSessionHasErrors('jumlah');
        $this->post($this->url('kas/pinjaman/'.$id.'/bayar'), ['jumlah' => 500_000, 'tanggal' => now()->toDateString(), 'akun_id' => $this->kas])
            ->assertSessionHasNoErrors();

        $this->get($this->url('kas/pinjaman'))->assertOk()->assertSee('Dialokasikan ke proyek Gebyar Ramadhan')->assertSee('Diikhlaskan pemberi');
        $this->get($this->url('keuangan'))->assertOk()->assertSee('Utang talangan')->assertSee('Dana bebas');
        $this->get($this->url('kas/pinjaman/'.$id.'/kartu'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_talangan_diikhlaskan_mengurangi_utang_tanpa_uang_keluar(): void
    {
        $this->post($this->url('kas/pinjaman'), [
            'jenis' => 'talangan', 'nama' => 'Bu Hajah', 'jumlah' => 2_000_000, 'tanggal' => now()->toDateString(), 'akun_id' => $this->kas,
        ])->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => Pinjaman::query()->value('id'));

        $this->post($this->url('kas/pinjaman/'.$id.'/ikhlas'), ['jumlah' => 2_000_001, 'tanggal' => now()->toDateString(), 'catatan' => 'Surat pernyataan'])
            ->assertSessionHasErrors('jumlah');
        $this->post($this->url('kas/pinjaman/'.$id.'/ikhlas'), ['jumlah' => 500_000, 'tanggal' => now()->toDateString(), 'catatan' => ''])
            ->assertSessionHasErrors('catatan');
        $this->post($this->url('kas/pinjaman/'.$id.'/ikhlas'), ['jumlah' => 500_000, 'tanggal' => now()->toDateString(), 'catatan' => 'Surat pernyataan 1 Jan'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1_500_000, $this->dalamTenant(fn () => Pinjaman::query()->with('bayar')->first()->sisa()));
        $this->assertSame(2_000_000, $this->saldoKas());

        // Bendahara tidak bisa mencatat pengikhlasan.
        $this->buatPengguna('bendahara@contoh.test', 'bendahara');
        $this->keluar();
        $this->masuk('bendahara@contoh.test');
        $this->post($this->url('kas/pinjaman/'.$id.'/ikhlas'), ['jumlah' => 1_000, 'tanggal' => now()->toDateString(), 'catatan' => 'Coba-coba'])
            ->assertForbidden();
    }

    public function test_hapus_talangan_ikut_membatalkan_alokasinya(): void
    {
        $this->post($this->url('kas/pinjaman'), [
            'jenis' => 'talangan', 'nama' => 'Pak Talang', 'jumlah' => 1_000_000, 'tanggal' => now()->toDateString(),
            'akun_id' => $this->kas, 'alokasi_proyek_id' => $this->proyek, 'alokasi_jumlah' => 1_000_000,
        ])->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => Pinjaman::query()->value('id'));

        // Selama dana proyeknya sudah terpakai, talangan tidak bisa dihapus.
        $this->transaksi('keluar', 100_000, $this->proyek)->assertSessionHasNoErrors();
        $this->delete($this->url('kas/pinjaman/'.$id))->assertSessionHasErrors();
        $this->assertSame(1, $this->dalamTenant(fn () => PindahPos::query()->count()));

        $keluar = $this->dalamTenant(fn () => TransaksiKas::query()->value('id'));
        $this->delete($this->url('kas/transaksi/'.$keluar), ['alasan' => 'Salah catat'])->assertSessionHasNoErrors();
        $this->delete($this->url('kas/pinjaman/'.$id))->assertSessionHasNoErrors();
        $this->assertSame([0, 0], $this->dalamTenant(fn () => [PindahPos::query()->count(), Pinjaman::query()->count()]));
    }

    public function test_saldo_minus_dari_data_lama_tidak_menghalangi_kas_masuk(): void
    {
        $this->dalamTenant(fn () => TransaksiKas::create([
            'tanggal' => now()->toDateString(), 'akun_id' => $this->kas, 'jenis' => 'keluar', 'jumlah' => 50_000, 'uraian' => 'Data lama',
        ]));

        $this->transaksi('masuk', 10_000)->assertSessionHasNoErrors();
        $this->transaksi('keluar', 1)->assertSessionHasErrors('jumlah');
    }

    private function transaksi(string $jenis, int $jumlah, ?int $proyek = null, ?int $akun = null): TestResponse
    {
        return $this->post($this->url('kas/transaksi'), [
            'tanggal' => now()->toDateString(), 'akun_id' => $akun ?? $this->kas, 'jenis' => $jenis, 'jumlah' => $jumlah,
            'uraian' => 'Uji '.$jenis, 'proyek_id' => $proyek,
        ]);
    }

    private function pindah(string $dari, string $ke, int $jumlah): TestResponse
    {
        return $this->post($this->url('kas/pindah'), [
            'tanggal' => now()->toDateString(), 'dari' => $dari, 'ke' => $ke, 'jumlah' => $jumlah, 'alasan' => 'Hasil rapat takmir',
        ]);
    }

    private function mutasi(int $dari, int $ke, int $jumlah): TestResponse
    {
        return $this->post($this->url('kas/mutasi'), [
            'tanggal' => now()->toDateString(), 'dari_akun_id' => $dari, 'ke_akun_id' => $ke, 'jumlah' => $jumlah, 'catatan' => 'Setor ke bank',
        ]);
    }

    private function saldoKas(): int
    {
        return $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));
    }

    private function buatPengguna(string $email, string $peran): void
    {
        $this->dalamTenant(function () use ($email, $peran) {
            User::create(['name' => 'Pengguna '.$peran, 'email' => $email, 'password' => 'rahasia123'])->assignRole($peran);
        });
    }

    private function masuk(string $email): void
    {
        $this->post($this->url('masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function keluar(): void
    {
        $this->post($this->url('keluar'));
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
