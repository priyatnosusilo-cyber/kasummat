<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\PenabungQurban;
use App\Models\PosAnggaran;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use Tests\TenantTestCase;

/**
 * Simulasi alur transaksi dari form (semua nilai dikirim sebagai string, seperti browser).
 * Setiap langkah harus berhasil tanpa error 500 dan menghasilkan angka yang sesuai.
 */
class SimulasiTransaksiTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-simulasi';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutExceptionHandling();
        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Simulasi', 'modul' => ['B1', 'B3', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '5000000'])->assertRedirect();
    }

    public function test_kas_masuk_dan_keluar_dengan_proyek_dan_pos_dari_form(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Renovasi serambi', 'tipe' => 'umum', 'anggaran' => '2000000', 'status' => 'berjalan'])
            ->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Material', 'anggaran' => '1000000'])->assertRedirect();
        $pos = $this->dalamTenant(fn () => PosAnggaran::query()->value('id'));

        // Kas masuk tanpa proyek.
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'masuk', 'jumlah' => '500000', 'uraian' => 'Infaq jumat',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        // Kas masuk untuk proyek (proyek_id dan pos_id berupa string).
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'masuk', 'jumlah' => '800000', 'uraian' => 'Donatur serambi', 'proyek_id' => (string) $proyek,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        // Kas keluar untuk pos proyek.
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'keluar', 'jumlah' => '300000', 'uraian' => 'Semen', 'proyek_id' => (string) $proyek, 'pos_id' => (string) $pos,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        // Kas keluar umum.
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'keluar', 'jumlah' => '200000', 'uraian' => 'Listrik',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(4, $this->dalamTenant(fn () => TransaksiKas::query()->count()));
        $this->assertSame(
            ['masuk' => 800000, 'keluar' => 300000],
            $this->dalamTenant(fn () => [
                'masuk' => (int) TransaksiKas::query()->where('proyek_id', $proyek)->where('jenis', 'masuk')->sum('jumlah'),
                'keluar' => (int) TransaksiKas::query()->where('proyek_id', $proyek)->where('jenis', 'keluar')->sum('jumlah'),
            ]),
        );
    }

    public function test_edit_transaksi_kas_dengan_proyek_dari_form(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Pagar', 'tipe' => 'umum', 'anggaran' => '1000000', 'status' => 'berjalan'])
            ->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url('kas/transaksi'), $this->form(['jenis' => 'masuk', 'jumlah' => '100000', 'uraian' => 'Awal']))
            ->assertRedirect();
        $transaksi = $this->dalamTenant(fn () => TransaksiKas::query()->value('id'));

        $this->put($this->url("kas/transaksi/{$transaksi}"), $this->form([
            'jenis' => 'masuk', 'jumlah' => '150000', 'uraian' => 'Diubah', 'proyek_id' => (string) $proyek,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(150000, $this->dalamTenant(fn () => (int) TransaksiKas::query()->value('jumlah')));
    }

    public function test_proyek_transaksi_pos_dan_ubah_status(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Sumur', 'tipe' => 'umum', 'anggaran' => '3000000', 'status' => 'berjalan'])
            ->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Bor', 'anggaran' => '1000000'])->assertRedirect();
        $pos = $this->dalamTenant(fn () => PosAnggaran::query()->value('id'));

        $this->put($this->url("pos/{$pos}"), ['nama' => 'Bor dan pipa', 'anggaran' => '1200000'])->assertRedirect();

        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'jenis' => 'masuk',
            'jumlah' => '2000000', 'uraian' => 'Donasi sumur',
        ])->assertRedirect();
        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'jenis' => 'keluar',
            'jumlah' => '900000', 'uraian' => 'Bor', 'pos_id' => (string) $pos,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->put($this->url("proyek/{$proyek}"), [
            'nama' => 'Sumur masjid', 'tipe' => 'umum', 'anggaran' => '3000000', 'status' => 'selesai',
        ])->assertRedirect();

        $this->assertSame('selesai', $this->dalamTenant(fn () => Proyek::query()->value('status')));
        $this->assertSame(1200000, $this->dalamTenant(fn () => (int) PosAnggaran::query()->value('anggaran')));
    }

    public function test_tabungan_qurban_setor_kembali_dan_pakai_ke_proyek_kurban(): void
    {
        $this->post($this->url('qurban/penabung'), ['nama' => 'Pak Hasan', 'target' => '3500000'])->assertRedirect();
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));

        $this->post($this->url("qurban/{$penabung}/setor"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'nilai' => '1000000',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->post($this->url("qurban/{$penabung}/kembali"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'nilai' => '200000',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->post($this->url('proyek'), ['nama' => 'Kambing 2026', 'tipe' => 'kurban', 'anggaran' => '0', 'status' => 'berjalan'])
            ->assertRedirect();
        $kurban = $this->dalamTenant(fn () => Proyek::query()->where('tipe', 'kurban')->value('id'));

        $this->post($this->url("qurban/{$penabung}/pakai"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'proyek_id' => (string) $kurban,
            'nilai' => '500000', 'catatan' => 'Kambing',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->get($this->url('qurban'))->assertOk()->assertSee('Pak Hasan', false);
    }

    public function test_zakat_penerimaan_dan_setoran_dari_form(): void
    {
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Pak Hasan', 'jumlah_jiwa' => '2', 'nilai' => '60000',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get($this->url('zakat'))->assertOk()->assertSee('Pak Hasan', false);
    }

    public function test_tutup_buku_memblokir_transaksi_dengan_pesan_bukan_error_500(): void
    {
        // Pesan validasi harus kembali sebagai redirect dengan error, bukan exception.
        $this->withExceptionHandling();

        // Hanya bulan yang sudah lewat yang bisa ditutup, jadi uji dengan bulan lalu.
        $bulanLalu = now()->subMonth()->startOfMonth();
        $tanggal = $bulanLalu->copy()->addDays(5)->toDateString();

        $this->post($this->url('kas/transaksi'), $this->form(['tanggal' => $tanggal, 'jenis' => 'masuk', 'jumlah' => '1000', 'uraian' => 'Sebelum tutup']))
            ->assertRedirect();

        $this->post($this->url('kas/tutup'), ['bulan' => $bulanLalu->format('Y-m')])->assertRedirect();

        $this->post($this->url('kas/transaksi'), $this->form(['tanggal' => $tanggal, 'jenis' => 'masuk', 'jumlah' => '1000', 'uraian' => 'Sesudah tutup']))
            ->assertSessionHasErrors();
    }

    public function test_kas_dengan_bukti_kategori_dan_proyek_ditutup_tidak_error_500(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $this->post($this->url('kas/kategori'), ['nama' => 'Operasional', 'kelompok' => 'Umum'])->assertRedirect();
        $kategori = $this->dalamTenant(fn () => \App\Models\KategoriKas::query()->value('id'));

        $this->post($this->url('proyek'), ['nama' => 'Atap', 'tipe' => 'umum', 'anggaran' => '500000', 'status' => 'berjalan'])
            ->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'masuk', 'jumlah' => '300000', 'uraian' => 'Infaq atap', 'proyek_id' => (string) $proyek,
        ]))->assertSessionHasNoErrors();

        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'keluar', 'jumlah' => '50000', 'uraian' => 'Kuli',
            'kategori_id' => (string) $kategori, 'proyek_id' => (string) $proyek,
            'bukti' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ]))->assertRedirect()->assertSessionHasNoErrors();

        // Proyek yang ditutup tidak boleh menerima transaksi baru: harus berupa pesan, bukan error 500.
        $this->withExceptionHandling();
        $this->put($this->url("proyek/{$proyek}"), ['nama' => 'Atap', 'tipe' => 'umum', 'anggaran' => '500000', 'status' => 'ditutup'])
            ->assertRedirect();
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'masuk', 'jumlah' => '1000', 'uraian' => 'Tutup', 'proyek_id' => (string) $proyek,
        ]))->assertSessionHasErrors('proyek_id');
    }

    public function test_pos_yang_sudah_dipakai_tidak_bisa_dihapus_tanpa_error_500(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Gudang', 'tipe' => 'umum', 'anggaran' => '500000', 'status' => 'berjalan'])
            ->assertRedirect();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Atap', 'anggaran' => '300000'])->assertRedirect();
        $pos = $this->dalamTenant(fn () => PosAnggaran::query()->value('id'));
        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'masuk', 'jumlah' => '300000', 'uraian' => 'Infaq gudang', 'proyek_id' => (string) $proyek,
        ]))->assertSessionHasNoErrors();

        $this->post($this->url('kas/transaksi'), $this->form([
            'jenis' => 'keluar', 'jumlah' => '100000', 'uraian' => 'Seng', 'proyek_id' => (string) $proyek, 'pos_id' => (string) $pos,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->delete($this->url("pos/{$pos}"))->assertSessionHasErrors('pos');
    }

    /** @param  array<string, string>  $isi  @return array<string, string> */
    private function form(array $isi): array
    {
        return array_merge([
            'tanggal' => now()->toDateString(),
            'akun_id' => (string) $this->akunId(),
        ], $isi);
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
