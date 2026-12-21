<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InfaqBarang;
use App\Models\InfaqBarangPenggunaan;
use App\Models\Jamaah;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TenantTestCase;

class InfaqBarangTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-infaq-barang';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Infaq Barang', 'modul' => ['B1', 'B2', 'B4']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_catat_infaq_barang_lalu_status_mengikuti_penggunaan(): void
    {
        $jamaah = $this->dalamTenant(fn () => Jamaah::create(['nama' => 'Pak Hasan', 'kontak' => null, 'aktif' => true])->id);

        $this->post($this->url('infaq-barang'), $this->isian([
            'jamaah_id' => (string) $jamaah, 'jumlah' => '50', 'satuan' => 'sak', 'nama_barang' => 'Semen',
            'perkiraan_nilai' => '3250000', 'peruntukan' => 'Renovasi serambi',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $infaq = $this->dalamTenant(fn () => InfaqBarang::query()->first());
        $this->assertSame('Pak Hasan', $infaq->donatur, 'Nama donatur ikut tersimpan dari Data jamaah.');
        $this->assertSame(3250000, $infaq->perkiraan_nilai);
        $this->assertSame('diterima', $this->dalamTenant(fn () => InfaqBarang::query()->first()->status()));

        $this->get($this->url('infaq-barang'))->assertOk()->assertSee('Semen', false)->assertSee('Pak Hasan', false)->assertSee('Diterima, belum dipakai', false)->assertSee('Rp 3.250.000', false);

        // Dipakai sebagian.
        $proyek = $this->dalamTenant(fn () => Proyek::create(['nama' => 'Serambi', 'tipe' => 'umum', 'anggaran' => 1000000, 'status' => 'berjalan'])->id);
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), [
            'tanggal' => now()->toDateString(), 'jumlah' => '20', 'alokasi' => 'Dipakai lantai serambi', 'proyek_id' => (string) $proyek,
        ])->assertSessionHasNoErrors();
        $this->assertSame('sebagian', $this->dalamTenant(fn () => InfaqBarang::query()->first()->status()));
        $this->assertSame(30, $this->dalamTenant(fn () => InfaqBarang::query()->first()->sisa()));
        $this->get($this->url("infaq-barang/{$infaq->id}"))->assertOk()->assertSee('Dipakai lantai serambi', false)->assertSee('Sebagian dipakai', false)->assertSee('Serambi', false);

        // Melebihi sisa ditolak dan tidak mengubah apa pun.
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), [
            'tanggal' => now()->toDateString(), 'jumlah' => '31', 'alokasi' => 'Terlalu banyak',
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame(30, $this->dalamTenant(fn () => InfaqBarang::query()->first()->sisa()));

        // Sisanya dipakai: seluruhnya dipakai, dan tidak bisa dicatat lagi.
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), [
            'tanggal' => now()->toDateString(), 'jumlah' => '30', 'alokasi' => 'Dibagikan ke warga',
        ])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $this->dalamTenant(fn () => InfaqBarang::query()->first()->status()));
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), [
            'tanggal' => now()->toDateString(), 'jumlah' => '1', 'alokasi' => 'Lagi',
        ])->assertSessionHasErrors('jumlah');

        // Hapus satu catatan (koreksi): sisa kembali dan status ikut berubah.
        $catatan = $this->dalamTenant(fn () => InfaqBarangPenggunaan::query()->where('alokasi', 'Dibagikan ke warga')->value('id'));
        $this->delete($this->url("infaq-barang/penggunaan/{$catatan}"))->assertRedirect();
        $this->assertSame('sebagian', $this->dalamTenant(fn () => InfaqBarang::query()->first()->status()));
        $this->assertSame(30, $this->dalamTenant(fn () => InfaqBarang::query()->first()->sisa()));

        // Semua tercatat di audit log, dan tidak ada transaksi kas yang terbentuk.
        $this->assertGreaterThanOrEqual(4, $this->dalamTenant(fn () => AuditLog::query()->whereIn('tabel', ['infaq_barang', 'infaq_barang_penggunaan'])->count()));
        $this->assertSame(0, $this->dalamTenant(fn () => TransaksiKas::query()->count()), 'Infaq barang tidak masuk buku kas.');
    }

    public function test_validasi_donatur_tanggal_dan_jumlah(): void
    {
        $this->withExceptionHandling();

        // Tanpa donatur dan tidak anonim: ditolak.
        $this->post($this->url('infaq-barang'), $this->isian(['donatur' => '']))->assertSessionHasErrors('donatur');
        // Anonim tanpa nama: boleh.
        $this->post($this->url('infaq-barang'), $this->isian(['donatur' => '', 'anonim' => '1', 'nama_barang' => 'Beras']))->assertSessionHasNoErrors();
        $this->assertTrue($this->dalamTenant(fn () => InfaqBarang::query()->where('nama_barang', 'Beras')->value('anonim')));
        $this->get($this->url('infaq-barang'))->assertOk()->assertSee('Hamba Allah', false);

        $this->post($this->url('infaq-barang'), $this->isian(['jumlah' => '0']))->assertSessionHasErrors('jumlah');
        $this->post($this->url('infaq-barang'), $this->isian(['jumlah' => '1,5']))->assertSessionHasErrors('jumlah');
        $this->post($this->url('infaq-barang'), $this->isian(['tanggal' => now()->addDay()->toDateString()]))->assertSessionHasErrors('tanggal');
        $this->post($this->url('infaq-barang'), $this->isian(['nama_barang' => '']))->assertSessionHasErrors('nama_barang');
        $this->post($this->url('infaq-barang'), $this->isian(['satuan' => '']))->assertSessionHasErrors('satuan');
        $this->post($this->url('infaq-barang'), $this->isian(['perkiraan_nilai' => '-5']))->assertSessionHasErrors('perkiraan_nilai');
        $this->post($this->url('infaq-barang'), $this->isian(['jamaah_id' => '9999']))->assertSessionHasErrors('jamaah_id');

        // Penggunaan: sebelum tanggal terima, di masa depan, tanpa alokasi.
        $id = $this->dalamTenant(fn () => InfaqBarang::query()->where('nama_barang', 'Beras')->value('id'));
        $this->post($this->url("infaq-barang/{$id}/penggunaan"), ['tanggal' => now()->subDay()->toDateString(), 'jumlah' => '1', 'alokasi' => 'x'])->assertSessionHasErrors('tanggal');
        $this->post($this->url("infaq-barang/{$id}/penggunaan"), ['tanggal' => now()->addDay()->toDateString(), 'jumlah' => '1', 'alokasi' => 'x'])->assertSessionHasErrors('tanggal');
        $this->post($this->url("infaq-barang/{$id}/penggunaan"), ['tanggal' => now()->toDateString(), 'jumlah' => '1', 'alokasi' => ''])->assertSessionHasErrors('alokasi');
        $this->assertSame(0, $this->dalamTenant(fn () => InfaqBarangPenggunaan::query()->count()));

        $this->get($this->url('infaq-barang/abc'))->assertNotFound();
    }

    public function test_ubah_tidak_boleh_menurunkan_jumlah_di_bawah_yang_terpakai_dan_foto_bisa_dilihat(): void
    {
        $this->withExceptionHandling();
        $this->post($this->url('infaq-barang'), $this->isian(['jumlah' => '10', 'satuan' => 'buah', 'foto' => UploadedFile::fake()->image('barang.jpg')]))->assertSessionHasNoErrors();
        $infaq = $this->dalamTenant(fn () => InfaqBarang::query()->first());
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), ['tanggal' => now()->toDateString(), 'jumlah' => '6', 'alokasi' => 'Dibagikan'])->assertSessionHasNoErrors();

        $this->get($this->url("infaq-barang/{$infaq->id}/ubah"))->assertOk()->assertSee('Simpan perubahan', false);
        $this->put($this->url("infaq-barang/{$infaq->id}"), $this->isian(['jumlah' => '5', 'satuan' => 'buah']))->assertSessionHasErrors('jumlah');
        $this->put($this->url("infaq-barang/{$infaq->id}"), $this->isian(['jumlah' => '6', 'satuan' => 'buah']))->assertSessionHasNoErrors();
        $this->assertSame('selesai', $this->dalamTenant(fn () => InfaqBarang::query()->first()->status()));

        $this->get($this->url("infaq-barang/{$infaq->id}/foto"))->assertOk();
    }

    public function test_hak_akses_per_peran_dan_modul(): void
    {
        $this->withExceptionHandling();
        $this->post($this->url('infaq-barang'), $this->isian())->assertSessionHasNoErrors();
        $infaq = $this->dalamTenant(fn () => InfaqBarang::query()->first());
        $this->post($this->url("infaq-barang/{$infaq->id}/penggunaan"), ['tanggal' => now()->toDateString(), 'jumlah' => '1', 'alokasi' => 'Uji'])->assertSessionHasNoErrors();
        $catatan = $this->dalamTenant(fn () => InfaqBarangPenggunaan::query()->value('id'));

        $this->dalamTenant(function () {
            User::create(['name' => 'Petugas Kas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas');
            User::create(['name' => 'Sekretaris', 'email' => 'sek@contoh.test', 'password' => 'rahasia123'])->assignRole('sekretaris');
        });

        // Petugas kas: boleh mencatat, tidak boleh menghapus catatan penggunaan.
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->get($this->url('infaq-barang'))->assertOk()->assertSee('Catat infaq barang', false);
        $this->post($this->url('infaq-barang'), $this->isian(['nama_barang' => 'Karpet']))->assertSessionHasNoErrors();
        $this->delete($this->url("infaq-barang/penggunaan/{$catatan}"))->assertForbidden();

        // Sekretaris: tab infaq barang tidak termasuk perannya.
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'sek@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->get($this->url('infaq-barang'))->assertForbidden();
        $this->post($this->url('infaq-barang'), $this->isian())->assertForbidden();

        // Modul B2 dimatikan: halaman tertutup bagi ketua juga.
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->put($this->url('modul'), ['modul' => ['B1']])->assertSessionHasNoErrors();
        $this->get($this->url('infaq-barang'))->assertStatus(404);
    }

    public function test_menu_infaq_barang_tampil_di_menu_samping(): void
    {
        $this->get($this->url('beranda'))->assertOk()->assertSee('Infaq barang', false);
    }

    public function test_jamaah_bisa_dicatat_dengan_alamat_dan_desa_tidak_wajib(): void
    {
        $this->post($this->url('data-jamaah'), ['nama' => 'Ahmad', 'kontak' => '', 'alamat' => 'Jl. Mawar 3, RT 02/RW 01', 'desa' => 'Sukorejo'])
            ->assertSessionHasNoErrors();
        $this->post($this->url('data-jamaah'), ['nama' => 'Budi'])->assertSessionHasNoErrors();

        $this->assertSame(['Jl. Mawar 3, RT 02/RW 01', 'Sukorejo'], $this->dalamTenant(fn () => Jamaah::query()->where('nama', 'Ahmad')->first()->only(['alamat', 'desa']) ? array_values(Jamaah::query()->where('nama', 'Ahmad')->first()->only(['alamat', 'desa'])) : []));
        $this->assertNull($this->dalamTenant(fn () => Jamaah::query()->where('nama', 'Budi')->value('alamat')));

        $this->get($this->url('data-jamaah'))->assertOk()->assertSee('Jl. Mawar 3, RT 02/RW 01', false)->assertSee('Sukorejo', false)->assertSee('Alamat RT/RW', false);
    }

    /** @param  array<string, mixed>  $timpa  @return array<string, mixed> */
    public function test_nota_memuat_penerima_pembuat_proyek_dan_ucapan(): void
    {
        $proyek = $this->dalamTenant(fn () => Proyek::create(['nama' => 'Gebyar Ramadhan', 'tipe' => 'umum', 'anggaran' => 0, 'status' => 'berjalan'])->id);

        $this->post($this->url('infaq-barang'), $this->isian(['penerima' => 'Ust. Hasan', 'proyek_id' => (string) $proyek, 'nama_barang' => 'Beras']))
            ->assertSessionHasNoErrors();
        $infaq = $this->dalamTenant(fn () => InfaqBarang::query()->first());
        $this->assertSame('Ust. Hasan', $infaq->penerima);
        $this->assertSame($proyek, $infaq->proyek_id);

        $this->get($this->url('infaq-barang/'.$infaq->id))->assertOk()->assertSee('Ust. Hasan')->assertSee('Gebyar Ramadhan')->assertSee('Cetak nota');
        $this->get($this->url('proyek/'.$proyek))->assertOk()->assertSee('Infaq barang untuk proyek ini')->assertSee('Beras');

        $pdf = $this->get($this->url('infaq-barang/'.$infaq->id.'/nota'));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Isi nota (HTML sebelum jadi PDF): penerima, pembuat, dan ucapan.
        $html = $this->dalamTenant(fn () => view('infaq-barang.nota', [
            'i' => InfaqBarang::with(['proyek', 'pembuat'])->first(), 'namaLembaga' => 'Masjid Uji', 'alamatLembaga' => null,
            'rupiah' => fn (int $n) => (string) $n,
        ])->render());
        $this->assertStringContainsString('Ust. Hasan', $html);
        $this->assertStringContainsString('Nota dibuat oleh: Ahmad', $html);
        $this->assertStringContainsString('QS. Saba', $html);
        $this->assertStringContainsString('melalui Masjid Uji', $html);
    }

    public function test_penerima_kosong_memakai_nama_pengguna_yang_mencatat(): void
    {
        $this->post($this->url('infaq-barang'), $this->isian())->assertSessionHasNoErrors();
        $infaq = $this->dalamTenant(fn () => InfaqBarang::query()->first());
        $this->assertNotEmpty($infaq->penerima);
    }

    private function isian(array $timpa = []): array
    {
        return array_merge([
            'tanggal' => now()->toDateString(), 'donatur' => 'Bu Siti', 'nama_barang' => 'Semen',
            'jumlah' => '10', 'satuan' => 'sak',
        ], $timpa);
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
