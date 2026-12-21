<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaKalender;
use App\Models\AkunKas;
use App\Models\JadwalIbadah;
use App\Models\Kuitansi;
use App\Models\PenabungQurban;
use App\Models\PetugasIbadah;
use App\Models\PosAnggaran;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/**
 * QA semua transaksi dengan data dummy di lembaga uji: setiap form utama harus berhasil,
 * setiap form kosong harus memberi pesan (bukan error 500), dan setiap halaman harus bisa dibuka.
 */
class QaTransaksiTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-qa';
    private const MODUL = ['B1', 'B2', 'B3', 'B4', 'A1', 'C1', 'C2', 'D1', 'D2', 'E1'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();
        Storage::fake('local');

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji QA', 'modul' => self::MODUL]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->post($this->url('kas/akun'), ['nama' => 'Kas tunai', 'jenis' => 'kas', 'saldo_awal' => '5000000'])->assertRedirect();
    }

    public function test_agenda_tambah_validasi_dan_hapus(): void
    {
        $this->post($this->url('agenda'), ['tanggal' => now()->toDateString(), 'judul' => 'Libur Idul Adha', 'jenis' => 'libur'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->post($this->url('agenda'), ['tanggal' => now()->toDateString(), 'judul' => '', 'jenis' => 'libur'])
            ->assertSessionHasErrors('judul');

        $id = $this->dalamTenant(fn () => AgendaKalender::query()->value('id'));
        $this->delete($this->url("agenda/{$id}"))->assertRedirect();

        $this->assertSame(0, $this->dalamTenant(fn () => AgendaKalender::query()->count()));
    }

    public function test_jadwal_ibadah_petugas_buat_ubah_dan_status(): void
    {
        $this->post($this->url('petugas-ibadah'), ['nama' => 'Ustadz Ahmad', 'kontak' => '0812'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url('petugas-ibadah'), ['nama' => '', 'kontak' => ''])->assertSessionHasErrors('nama');

        $petugas = $this->dalamTenant(fn () => PetugasIbadah::query()->value('id'));
        $this->put($this->url("petugas-ibadah/{$petugas}/status"))->assertRedirect();
        $this->put($this->url("petugas-ibadah/{$petugas}/status"))->assertRedirect();

        $this->post($this->url('jadwal-ibadah/buat'), ['bulan' => now()->format('Y-m')])->assertRedirect();
        $this->get($this->url('jadwal-ibadah'))->assertOk()->assertSee('Tambah petugas', false);

        $jadwal = $this->dalamTenant(fn () => JadwalIbadah::query()->value('id'));
        $this->get($this->url("jadwal-ibadah/{$jadwal}/ubah"))->assertOk();
        $this->put($this->url("jadwal-ibadah/{$jadwal}"), [
            'petugas_id' => (string) $petugas, 'pengganti_id' => '', 'catatan' => 'Uji',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_data_jamaah_dan_tabungan_qurban_dengan_pilihan_jamaah(): void
    {
        $this->post($this->url('data-jamaah'), ['nama' => 'Pak Hasan', 'kontak' => '0813'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $jamaah = $this->dalamTenant(fn () => \App\Models\Jamaah::query()->value('id'));

        // Pilihan jamaah dari daftar saran mengirim id jamaah sebagai teks.
        $this->post($this->url('qurban/penabung'), ['jamaah_id' => (string) $jamaah, 'nama' => '', 'target' => '3500000'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url('qurban/penabung'), ['jamaah_id' => '', 'nama' => '', 'target' => '3500000'])
            ->assertSessionHasErrors('nama');

        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url("qurban/{$penabung}/setor"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'nilai' => '1000000',
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url("qurban/{$penabung}/kembali"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'nilai' => '100000',
        ])->assertRedirect()->assertSessionHasNoErrors();
        // Pengembalian melebihi saldo titipan (1.000.000 - 100.000) harus ditolak dengan pesan.
        $this->post($this->url("qurban/{$penabung}/kembali"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'nilai' => '9999999',
        ])->assertSessionHasErrors();

        $this->get($this->url('qurban'))->assertOk()->assertSee('Pak Hasan', false);
    }

    public function test_kuitansi_terbit_pdf_dan_batalkan(): void
    {
        $this->post($this->url('kuitansi'), [
            'jenis' => 'infaq', 'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(),
            'jumlah' => '250000', 'donatur' => 'Ibu Sri', 'uraian' => 'Infaq jumat',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $kuitansi = $this->dalamTenant(fn () => Kuitansi::query()->value('id'));
        $this->get($this->url("kuitansi/{$kuitansi}"))->assertOk();
        $this->get($this->url("kuitansi/{$kuitansi}/pdf"))->assertOk();

        $this->post($this->url("kuitansi/{$kuitansi}/batalkan"), ['alasan' => 'x'])->assertSessionHasErrors('alasan');
        $this->post($this->url("kuitansi/{$kuitansi}/batalkan"), ['alasan' => 'Salah input nominal'])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_zakat_penerimaan_setoran_dan_laporan(): void
    {
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'Pak Hasan', 'jumlah_jiwa' => '2', 'nilai' => '60000',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(), 'nilai' => '60000', 'penyalur' => 'KLL Sukorejo',
            'bukti' => UploadedFile::fake()->create('setoran.pdf', 20, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post($this->url('zakat/setoran'), [
            'tanggal' => now()->toDateString(), 'nilai' => '1', 'penyalur' => 'KLL Sukorejo',
            'bukti' => UploadedFile::fake()->create('setoran.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors();

        $this->get($this->url('zakat/laporan'))->assertOk();
    }

    public function test_proyek_pos_transaksi_dan_laporan(): void
    {
        $this->post($this->url('proyek'), ['nama' => '', 'tipe' => 'umum', 'anggaran' => '0'])->assertSessionHasErrors('nama');
        $this->post($this->url('proyek'), ['nama' => 'Sumur', 'tipe' => 'umum', 'anggaran' => '3000000'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));

        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Bor', 'anggaran' => '1000000'])->assertRedirect();
        $this->post($this->url("proyek/{$proyek}/pos"), ['nama' => 'Bor', 'anggaran' => '1000000'])->assertSessionHasErrors('nama');
        $pos = $this->dalamTenant(fn () => PosAnggaran::query()->value('id'));

        // Pengeluaran proyek tidak boleh melebihi dananya, jadi dana masuk dulu.
        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'jenis' => 'masuk',
            'jumlah' => '1000000', 'uraian' => 'Infaq sumur',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'jenis' => 'keluar',
            'jumlah' => '400000', 'uraian' => 'Bor', 'pos_id' => (string) $pos,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url("proyek/{$proyek}/transaksi"), [
            'tanggal' => now()->toDateString(), 'akun_id' => (string) $this->akunId(), 'jenis' => 'keluar',
            'jumlah' => '400000', 'uraian' => 'Salah pos', 'pos_id' => '999',
        ])->assertSessionHasErrors('pos_id');

        $this->delete($this->url("pos/{$pos}"))->assertSessionHasErrors('pos');

        $this->get($this->url("proyek/{$proyek}"))->assertOk();
        $this->get($this->url("proyek/{$proyek}/laporan.pdf"))->assertOk();
    }

    public function test_setiap_halaman_utama_bisa_dibuka(): void
    {
        $halaman = [
            'beranda', 'kas', 'kas/transaksi/baru?jenis=masuk', 'kas/transaksi/baru?jenis=keluar', 'kas/pengaturan',
            'keuangan', 'proyek', 'qurban', 'zakat', 'zakat/laporan', 'kuitansi', 'kuitansi/baru',
            'jadwal-ibadah', 'agenda', 'kalender', 'santri', 'rapat', 'rapat/baru/buat', 'takmir',
            'pengumuman', 'data-jamaah', 'pengguna', 'modul', 'lembaga/pengaturan', 'jamaah',
        ];

        foreach ($halaman as $jalur) {
            $this->get($this->url($jalur))->assertStatus(200, "Halaman {$jalur} gagal dibuka");
        }

        $this->get($this->url('kas/ekspor/xlsx'))->assertStatus(200);
        $this->get($this->url('kas/ekspor/pdf'))->assertStatus(200);
    }

    public function test_form_kosong_tidak_menghasilkan_error_500(): void
    {
        $this->post($this->url('proyek'), ['nama' => 'Induk', 'tipe' => 'umum', 'anggaran' => '100000']);
        $proyek = $this->dalamTenant(fn () => Proyek::query()->value('id'));
        $this->post($this->url('qurban/penabung'), ['nama' => 'Penabung', 'target' => '100000']);
        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->value('id'));
        $this->post($this->url('zakat/penerimaan'), [
            'tanggal' => now()->toDateString(), 'muzakki' => 'X', 'jumlah_jiwa' => '1', 'nilai' => '1000',
        ]);

        $rute = [
            ['kas/transaksi', []], ['kas/akun', []], ['kas/kategori', []],
            ['proyek', []], ["proyek/{$proyek}/transaksi", []], ["proyek/{$proyek}/pos", []],
            ['qurban/penabung', []], ["qurban/{$penabung}/setor", []], ["qurban/{$penabung}/kembali", []], ["qurban/{$penabung}/pakai", []],
            ['zakat/penerimaan', []], ['zakat/setoran', []],
            ['kuitansi', []], ['agenda', []], ['jadwal-ibadah/buat', []], ['petugas-ibadah', []],
            ['data-jamaah', []], ['pengumuman', []], ['rapat', []], ['takmir/periode', []],
            ['takmir/jabatan', []], ['santri', []], ['santri/kelas', []],
        ];

        foreach ($rute as [$jalur, $isi]) {
            $status = $this->post($this->url($jalur), $isi)->getStatusCode();
            $this->assertLessThan(500, $status, "POST {$jalur} menghasilkan error {$status} dengan form kosong");
        }
    }

    public function test_agenda_hanya_ditambah_lewat_kalender(): void
    {
        $bulan = now()->format('Y-m');

        // Formulir tambah ada di halaman kalender, dengan tanggal awal dari klik tanggal ("?tambah=").
        $this->get($this->url('kalender'))->assertOk()->assertSee('id="tambah-agenda"', false);
        $this->get($this->url('kalender?bulan='.$bulan.'&tambah='.$bulan.'-25'))
            ->assertOk()
            ->assertSee('value="'.$bulan.'-25"', false);
        $this->get($this->url('kalender?tambah=bukan-tanggal'))->assertOk();

        // Menu Agenda dan Jadwal ibadah tidak punya formulir tambah agenda.
        $this->get($this->url('agenda'))->assertOk()->assertDontSee('action="'.$this->url('agenda').'"', false);
        $this->get($this->url('jadwal-ibadah'))->assertOk()->assertDontSee('action="'.$this->url('agenda').'"', false);

        // Setelah simpan, pengguna kembali ke kalender.
        $this->post($this->url('agenda'), [
            'tanggal' => $bulan.'-25', 'judul' => 'Pengajian akbar', 'jenis' => 'umum',
        ])->assertRedirectContains('/kalender?bulan='.$bulan)->assertSessionHasNoErrors();
        $this->post($this->url('agenda'), [
            'tanggal' => $bulan.'-26', 'judul' => 'Kerja bakti', 'jenis' => 'umum',
        ])->assertRedirectContains('/kalender?bulan='.$bulan)->assertSessionHasNoErrors();

        $this->assertSame(2, $this->dalamTenant(fn () => AgendaKalender::query()->count()));

        // Agenda yang baru muncul di kalender.
        $this->get($this->url('kalender?bulan='.$bulan))->assertOk()->assertSee('Pengajian akbar', false);
    }

    public function test_formulir_agenda_di_kalender_hanya_untuk_yang_berhak(): void
    {
        $this->dalamTenant(fn () => \App\Models\User::create([
            'name' => 'Petugas Jadwal', 'email' => 'pj@contoh.test', 'password' => 'rahasia123',
        ])->assignRole('petugas-jadwal'));

        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pj@contoh.test', 'password' => 'rahasia123'])->assertRedirect();

        $this->get($this->url('kalender'))
            ->assertOk()
            ->assertDontSee('id="tambah-agenda"', false);
        $this->post($this->url('agenda'), ['tanggal' => now()->toDateString(), 'judul' => 'Tidak boleh', 'jenis' => 'umum'])
            ->assertForbidden();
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
