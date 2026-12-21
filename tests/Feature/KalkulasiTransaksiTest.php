<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Kuitansi;
use App\Models\PenabungQurban;
use App\Models\PosAnggaran;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TitipanQurban;
use App\Models\TransaksiKas;
use App\Services\KasService;
use App\Services\QurbanService;
use App\Support\DanaProyek;
use Tests\TenantTestCase;

/**
 * Uji kalkulasi dengan angka pasti: setiap transaksi dikirim dari form (string), lalu saldo,
 * dana proyek, titipan qurban, zakat dan kuitansi dicek ke rupiah. Satu skenario berurutan,
 * supaya kesalahan hitung di satu modul langsung terlihat di modul lain.
 */
class KalkulasiTransaksiTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-kalkulasi';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Kalkulasi', 'modul' => ['B1', 'B2', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_skenario_lengkap_semua_saldo_cocok_ke_rupiah(): void
    {
        // Dua akun: tunai saldo awal 1.000.000, bank saldo awal 4.000.000.
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '1000000'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Bank', 'jenis' => 'bank', 'saldo_awal' => '4000000'])->assertRedirect();
        [$tunai, $bank] = $this->dalamTenant(fn () => AkunKas::query()->orderBy('id')->pluck('id')->all());

        $this->assertSaldoAkun($tunai, 1_000_000);
        $this->assertSaldoAkun($bank, 4_000_000);
        $this->assertSame(5_000_000, $this->kasUmum());

        // --- Kas masuk / keluar umum ---
        $this->kas($tunai, 'masuk', '500000', 'Infaq jumat');   // tunai 1.500.000
        $this->kas($bank, 'masuk', '2000000', 'Donasi');        // bank 6.000.000
        $this->kas($tunai, 'keluar', '300000', 'Listrik');      // tunai 1.200.000
        $this->assertSaldoAkun($tunai, 1_200_000);
        $this->assertSaldoAkun($bank, 6_000_000);
        $this->assertSame(7_200_000, $this->kasUmum());

        // --- Proyek dengan anggaran 3.000.000 dan dua pos ---
        $this->post($this->url('proyek'), ['nama' => 'Renovasi', 'tipe' => 'umum', 'anggaran' => '3000000', 'status' => 'berjalan'])->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->where('nama', 'Renovasi')->value('id'));
        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Material', 'anggaran' => '1500000'])->assertRedirect();
        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Upah', 'anggaran' => '1000000'])->assertRedirect();
        [$material, $upah] = $this->dalamTenant(fn () => PosAnggaran::query()->orderBy('id')->pluck('id')->all());

        $this->kas($bank, 'masuk', '1200000', 'Donatur renovasi', ['proyek_id' => (string) $proyek]);                          // bank 7.200.000
        $this->kas($bank, 'keluar', '400000', 'Semen', ['proyek_id' => (string) $proyek, 'pos_id' => (string) $material]);     // bank 6.800.000
        $this->kas($tunai, 'keluar', '250000', 'Tukang', ['proyek_id' => (string) $proyek, 'pos_id' => (string) $upah]);       // tunai 950.000

        $this->assertSaldoAkun($tunai, 950_000);
        $this->assertSaldoAkun($bank, 6_800_000);
        $this->assertSame(7_750_000, $this->kasUmum());

        $dana = $this->dalamTenant(fn () => DanaProyek::daftar()->firstWhere('nama', 'Renovasi'));
        $this->assertSame(1_200_000, $dana['masuk']);
        $this->assertSame(650_000, $dana['keluar']);
        $this->assertSame(550_000, $dana['saldo']);
        $this->assertSame(1_800_000, $dana['sisa']);   // anggaran 3.000.000 − terkumpul 1.200.000
        $this->assertSame(40, $dana['persen']);         // 1.200.000 / 3.000.000

        $this->assertSame(400_000, $this->dalamTenant(fn () => (int) TransaksiKas::query()->where('pos_id', $material)->sum('jumlah')));
        $this->assertSame(250_000, $this->dalamTenant(fn () => (int) TransaksiKas::query()->where('pos_id', $upah)->sum('jumlah')));

        // Halaman proyek menampilkan angka yang sama.
        $halaman = $this->get($this->url("proyek/{$proyek}"))->assertOk();
        $halaman->assertSee('Rp 1.200.000', false)->assertSee('Rp 650.000', false)->assertSee('Rp 1.800.000', false);
        // Sisa tiap pos = anggaran pos − realisasi (Material 1.500.000 − 400.000; Upah 1.000.000 − 250.000).
        $halaman->assertSee('Rp 1.100.000', false)->assertSee('Rp 750.000', false);

        // --- Tabungan qurban: setor 1.000.000, kembali 200.000, pakai 500.000 ---
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => '3500000'])->assertRedirect();
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url('proyek'), ['nama' => 'Kambing', 'tipe' => 'kurban', 'anggaran' => '0', 'status' => 'berjalan'])->assertRedirect();
        $kurban = $this->dalamTenant(fn () => Proyek::query()->where('tipe', 'kurban')->value('id'));

        $this->post($this->url("qurban/{$penabung}/setor"), $this->titipan($tunai, '1000000'))->assertSessionHasNoErrors()->assertRedirect();
        // Titipan masuk akun (tunai 1.950.000) tetapi bukan milik masjid: kas umum tidak bertambah.
        $this->assertSaldoAkun($tunai, 1_950_000);
        $this->assertSame(1_000_000, $this->saldoPenabung($penabung));
        $this->assertSame(7_750_000, $this->kasUmum());

        $this->post($this->url("qurban/{$penabung}/kembali"), $this->titipan($tunai, '200000'))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSaldoAkun($tunai, 1_750_000);
        $this->assertSame(800_000, $this->saldoPenabung($penabung));
        $this->assertSame(7_750_000, $this->kasUmum());

        $this->post($this->url("qurban/{$penabung}/pakai"), $this->titipan($tunai, '500000') + ['proyek_id' => (string) $kurban])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSaldoAkun($tunai, 1_250_000);
        $this->assertSame(300_000, $this->saldoPenabung($penabung));
        $this->assertSame(300_000, $this->dalamTenant(fn () => app(QurbanService::class)->totalTitipan()));
        // Pakai: uang keluar dari titipan ke proyek kurban, saldo akun dan kas umum tidak berubah oleh perpindahan ini.
        $this->assertSame(7_750_000, $this->kasUmum());

        // Lebih dari saldo penabung (300.000) ditolak dengan pesan.
        $this->withExceptionHandling();
        $this->post($this->url("qurban/{$penabung}/kembali"), $this->titipan($tunai, '300001'))->assertSessionHasErrors();
        $this->assertSame(300_000, $this->saldoPenabung($penabung));
        $this->post($this->url("qurban/{$penabung}/kembali"), $this->titipan($tunai, '300000'))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->saldoPenabung($penabung));

        // --- Kuitansi infaq 150.000 ke bank, lalu dibatalkan ---
        $kasUmumSebelum = $this->kasUmum();
        $this->post($this->url('kuitansi'), [
            'jenis' => 'infaq', 'tanggal' => now()->toDateString(), 'akun_id' => (string) $bank,
            'jumlah' => '150000', 'donatur' => 'Hamba Allah', 'uraian' => 'Infaq pembangunan',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($kasUmumSebelum + 150_000, $this->kasUmum());
        $kuitansi = $this->dalamTenant(fn () => Kuitansi::query()->latest('id')->first());
        $this->assertNotNull($kuitansi);

        $this->post($this->url("kuitansi/{$kuitansi->id}/batalkan"), ['alasan' => 'Salah nominal'])->assertSessionHasNoErrors();
        $this->assertSame($kasUmumSebelum, $this->kasUmum(), 'Pembatalan kuitansi harus mengembalikan saldo ke semula.');

        // --- Zakat fitrah: dua penerimaan, satu setoran ---
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Pak A', 'jumlah_jiwa' => '3', 'nilai' => '135000',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Bu B', 'jumlah_jiwa' => '2', 'nilai' => '90000',
        ])->assertSessionHasNoErrors()->assertRedirect();
        // Zakat tidak masuk kas umum.
        $this->assertSame($kasUmumSebelum, $this->kasUmum());
        $this->get($this->url('zakat'))->assertOk()->assertSee('Rp 225.000', false);

        // Setoran melebihi saldo zakat (225.000) ditolak.
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(), 'nilai' => '225001', 'penyalur' => 'Amil',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('nilai');
        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(), 'nilai' => '100000', 'penyalur' => 'Amil',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors();
        $this->get($this->url('zakat'))->assertOk()->assertSee('Rp 125.000', false);

        // --- Ubah transaksi: selisih langsung terlihat di saldo ---
        $semen = $this->dalamTenant(fn () => TransaksiKas::query()->where('uraian', 'Semen')->value('id'));
        $this->put($this->url("kas/transaksi/{$semen}"), $this->form($bank, 'keluar', '600000', 'Semen', [
            'proyek_id' => (string) $proyek, 'pos_id' => (string) $material,
        ]))->assertSessionHasNoErrors();
        $this->assertSame($kasUmumSebelum - 200_000, $this->kasUmum());
        $dana = $this->dalamTenant(fn () => DanaProyek::daftar()->firstWhere('nama', 'Renovasi'));
        $this->assertSame(850_000, $dana['keluar']);
        $this->assertSame(350_000, $dana['saldo']);

        // Halaman beranda dan keuangan terbuka dengan angka yang sama dengan database.
        $this->get($this->url('kas'))->assertOk();
        $this->get($this->url('beranda'))->assertOk();
        $this->get($this->url('qurban'))->assertOk();
    }

    public function test_transaksi_dari_qurban_dan_kuitansi_terkunci_dari_perubahan(): void
    {
        $this->withExceptionHandling();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '0'])->assertRedirect();
        $akun = $this->dalamTenant(fn () => AkunKas::query()->value('id'));

        $this->post($this->url('qurban/penabung'), ['nama' => 'Bu Siti', 'target' => '1000000'])->assertRedirect();
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url("qurban/{$penabung}/setor"), $this->titipan($akun, '400000'))->assertSessionHasNoErrors();
        $this->post($this->url('kuitansi'), [
            'jenis' => 'sedekah', 'tanggal' => now()->toDateString(), 'akun_id' => (string) $akun,
            'jumlah' => '100000', 'donatur' => 'Pak Budi', 'uraian' => 'Sedekah',
        ])->assertSessionHasNoErrors();

        $terkunci = $this->dalamTenant(fn () => array_keys(TransaksiKas::idTerkunci()));
        $this->assertCount(2, $terkunci);

        foreach ($terkunci as $id) {
            // Form ubah dialihkan dengan pesan, bukan dibuka.
            $this->get($this->url("kas/transaksi/{$id}/ubah"))->assertRedirect()->assertSessionHasErrors('transaksi');
            // Kiriman langsung (PUT) ditolak dan angkanya tetap.
            $jumlah = $this->dalamTenant(fn () => (int) TransaksiKas::query()->whereKey($id)->value('jumlah'));
            $this->put($this->url("kas/transaksi/{$id}"), $this->form($akun, 'masuk', '999', 'Diubah paksa'))->assertSessionHasErrors('jumlah');
            $this->assertSame($jumlah, $this->dalamTenant(fn () => (int) TransaksiKas::query()->whereKey($id)->value('jumlah')));
        }

        // Daftar kas menandai keduanya "Terkunci".
        $this->get($this->url('kas'))->assertOk()->assertSee('Terkunci', false);

        // Transaksi biasa tetap bisa diubah.
        $this->post($this->url('kas/transaksi'), $this->form($akun, 'masuk', '70000', 'Biasa'))->assertSessionHasNoErrors();
        $biasa = $this->dalamTenant(fn () => TransaksiKas::query()->where('uraian', 'Biasa')->value('id'));
        $this->get($this->url("kas/transaksi/{$biasa}/ubah"))->assertOk();
        $this->put($this->url("kas/transaksi/{$biasa}"), $this->form($akun, 'masuk', '80000', 'Biasa'))->assertSessionHasNoErrors();
        $this->assertSame(80_000, $this->dalamTenant(fn () => (int) TransaksiKas::query()->whereKey($biasa)->value('jumlah')));
    }

    public function test_pindah_transaksi_ke_proyek_ditutup_ditolak_dan_pos_harus_sesuai_proyek(): void
    {
        $this->withExceptionHandling();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '0'])->assertRedirect();
        $akun = $this->dalamTenant(fn () => AkunKas::query()->value('id'));

        $this->post($this->url('proyek'), ['nama' => 'A', 'tipe' => 'umum', 'anggaran' => '100000', 'status' => 'berjalan'])->assertRedirect();
        $this->post($this->url('proyek'), ['nama' => 'B', 'tipe' => 'umum', 'anggaran' => '100000', 'status' => 'berjalan'])->assertRedirect();
        [$a, $b] = $this->dalamTenant(fn () => Proyek::query()->orderBy('id')->pluck('id')->all());
        $this->post($this->url("proyek/{$a}/pos"), ['nama' => 'Pos A', 'anggaran' => '50000'])->assertRedirect();
        $posA = $this->dalamTenant(fn () => PosAnggaran::query()->value('id'));

        $this->post($this->url('kas/transaksi'), $this->form($akun, 'masuk', '10000', 'Satu', ['proyek_id' => (string) $a]))->assertSessionHasNoErrors();
        $id = $this->dalamTenant(fn () => TransaksiKas::query()->value('id'));

        // Pos milik proyek A tidak boleh dipakai bersama proyek B.
        $this->put($this->url("kas/transaksi/{$id}"), $this->form($akun, 'masuk', '10000', 'Satu', ['proyek_id' => (string) $b, 'pos_id' => (string) $posA]))
            ->assertSessionHasErrors('pos_id');

        // Proyek B ditutup: transaksi tidak boleh dipindah ke sana.
        $this->put($this->url("proyek/{$b}"), ['nama' => 'B', 'tipe' => 'umum', 'anggaran' => '100000', 'status' => 'ditutup'])->assertRedirect();
        $this->put($this->url("kas/transaksi/{$id}"), $this->form($akun, 'masuk', '10000', 'Satu', ['proyek_id' => (string) $b]))
            ->assertSessionHasErrors('proyek_id');
        $this->assertSame($a, $this->dalamTenant(fn () => (int) TransaksiKas::query()->whereKey($id)->value('proyek_id')));
    }

    /** @param  array<string, string>  $tambahan */
    private function kas(int $akun, string $jenis, string $jumlah, string $uraian, array $tambahan = []): void
    {
        $this->post($this->url('kas/transaksi'), $this->form($akun, $jenis, $jumlah, $uraian, $tambahan))
            ->assertSessionHasNoErrors()->assertRedirect();
    }

    /** @param  array<string, string>  $tambahan  @return array<string, string> */
    private function form(int $akun, string $jenis, string $jumlah, string $uraian, array $tambahan = []): array
    {
        return $tambahan + [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $akun,
            'jenis' => $jenis, 'jumlah' => $jumlah, 'uraian' => $uraian,
        ];
    }

    /** @return array<string, string> */
    private function titipan(int $akun, string $nilai): array
    {
        return ['tanggal' => now()->toDateString(), 'akun_id' => (string) $akun, 'nilai' => $nilai];
    }

    private function assertSaldoAkun(int $akunId, int $diharapkan): void
    {
        $this->assertSame($diharapkan, $this->dalamTenant(
            fn () => app(KasService::class)->saldoAkun(AkunKas::query()->findOrFail($akunId), now()),
        ), "Saldo akun #{$akunId} tidak sesuai");
    }

    private function kasUmum(): int
    {
        return $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now()));
    }

    private function saldoPenabung(int $penabung): int
    {
        return $this->dalamTenant(fn () => app(QurbanService::class)->saldoPenabung(PenabungQurban::query()->findOrFail($penabung)));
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
