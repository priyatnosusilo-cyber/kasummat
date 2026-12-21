<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\KelasSantri;
use App\Models\PenabungQurban;
use App\Models\PetugasIbadah;
use App\Models\Santri;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ImporExcelService;
use App\Services\KasService;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TenantTestCase;

class ImporExcelTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-impor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutExceptionHandling();
        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Impor', 'modul' => ['A1', 'B1', 'B3', 'E1']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_templat_bisa_diunduh_dan_dibaca_kembali_untuk_semua_jenis(): void
    {
        foreach (array_keys(ImporExcelService::JENIS) as $jenis) {
            $respons = $this->get($this->url("impor/{$jenis}/templat"))->assertOk();
            $this->assertStringStartsWith('PK', $respons->getContent(), $jenis);

            // Templat kosong (hanya judul) harus terbaca dan menghasilkan pesan "tidak ada data", bukan error.
            $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
            file_put_contents($path, $respons->getContent());
            $hasil = $this->dalamTenant(fn () => app(ImporExcelService::class)->periksa($path, $jenis));
            unlink($path);
            $this->assertStringContainsString('Tidak ada data', (string) $hasil['galatBerkas'], $jenis);
        }

        $this->get($this->url('impor'))->assertOk()->assertSee('Data santri', false)->assertSee('Akun kas dan saldo awal', false);
    }

    public function test_impor_jamaah_dengan_duplikat_dan_baris_salah(): void
    {
        $this->dalamTenant(fn () => Jamaah::create(['nama' => 'Budi Santoso', 'kontak' => '0811', 'aktif' => true]));

        $berkas = $this->xlsx([
            ['Nama', 'Kontak'],
            ['Ahmad Fauzi', '081234567890'],
            ['Siti Aminah', null],
            ['Budi Santoso', '0811'],          // sudah ada di data lembaga
            ['ahmad fauzi', '081234567890'],   // sama dengan baris 2 (huruf besar kecil tidak dibedakan)
            [null, '0822'],                    // nama kosong
            ['=HYPERLINK("http://x")', null],  // diawali tanda rumus
            [null, null],                      // baris kosong dilewati
            ['Hasan', 'x'],
        ]);

        $respons = $this->post($this->url('impor/jamaah/periksa'), ['berkas' => $berkas])->assertOk();
        $respons->assertSee('Siap diimpor', false)->assertSee('Baris yang salah', false)->assertSee('Sudah ada di data lembaga', false);
        $token = $this->tokenDari($respons->getContent());

        $this->assertSame(1, $this->dalamTenant(fn () => Jamaah::query()->count()), 'Pratinjau tidak boleh menyimpan apa pun.');

        $this->post($this->url('impor/jamaah/simpan'), ['token' => $token])->assertRedirect(route('data-jamaah.daftar'));

        $nama = $this->dalamTenant(fn () => Jamaah::query()->orderBy('nama')->pluck('nama')->all());
        $this->assertSame(['Ahmad Fauzi', 'Budi Santoso', 'Hasan', 'Siti Aminah'], $nama);

        // Token yang sama tidak bisa dipakai dua kali.
        $this->withExceptionHandling();
        $this->post($this->url('impor/jamaah/simpan'), ['token' => $token])->assertSessionHasErrors('berkas');
        $this->assertSame(4, $this->dalamTenant(fn () => Jamaah::query()->count()));
    }

    public function test_impor_jamaah_membaca_alamat_rt_rw_dan_desa_yang_tidak_wajib(): void
    {
        $respons = $this->post($this->url('impor/jamaah/periksa'), ['berkas' => $this->xlsx([
            ['Nama', 'Kontak', 'Alamat RT/RW', 'Desa'],
            ['Ahmad', '0811', 'Jl. Mawar 3, RT 02/RW 01', 'Sukorejo'],
            ['Budi', null, null, null],
        ])])->assertOk();
        $this->post($this->url('impor/jamaah/simpan'), ['token' => $this->tokenDari($respons->getContent())])->assertRedirect();

        $ahmad = $this->dalamTenant(fn () => Jamaah::query()->where('nama', 'Ahmad')->first());
        $this->assertSame('Jl. Mawar 3, RT 02/RW 01', $ahmad->alamat);
        $this->assertSame('Sukorejo', $ahmad->desa);
        $this->assertNull($this->dalamTenant(fn () => Jamaah::query()->where('nama', 'Budi')->value('desa')));
    }

    public function test_impor_santri_membuat_kelas_dan_membaca_tanggal_serta_telepon(): void
    {
        $this->dalamTenant(fn () => KelasSantri::create(['nama' => 'Jilid 1', 'urutan' => 10]));

        $lembar = new Spreadsheet();
        $s = $lembar->getActiveSheet();
        $s->fromArray(['Nama', 'Jenis Kelamin', 'Tanggal Lahir', 'Kelas', 'Nama Wali', 'Telepon Wali'], null, 'A1');
        // Baris 2: tanggal teks dd/mm/yyyy, telepon teks.
        $s->setCellValueExplicit('A2', 'Aisyah Putri', DataType::TYPE_STRING);
        $s->setCellValueExplicit('B2', 'Perempuan', DataType::TYPE_STRING);
        $s->setCellValueExplicit('C2', '25/12/2015', DataType::TYPE_STRING);
        $s->setCellValueExplicit('D2', 'jilid 1', DataType::TYPE_STRING);
        $s->setCellValueExplicit('E2', 'Bapak Fauzi', DataType::TYPE_STRING);
        $s->setCellValueExplicit('F2', '081234567890', DataType::TYPE_STRING);
        // Baris 3: tanggal asli Excel (angka seri 2016-03-05), telepon angka tanpa 0 di depan, kelas baru.
        $s->setCellValueExplicit('A3', 'Umar', DataType::TYPE_STRING);
        $s->setCellValueExplicit('B3', 'L', DataType::TYPE_STRING);
        $s->setCellValue('C3', 42434);
        $s->setCellValueExplicit('D3', 'Tahfiz', DataType::TYPE_STRING);
        $s->setCellValueExplicit('E3', 'Ibu Fatimah', DataType::TYPE_STRING);
        $s->setCellValue('F3', 81234567891);
        // Baris 4: tanpa wali -> salah. Baris 5: jenis kelamin dan tanggal tidak valid.
        $s->fromArray(['Tanpa Wali', 'L', null, 'Jilid 1', null, null], null, 'A4');
        $s->setCellValueExplicit('A5', 'Salah Data', DataType::TYPE_STRING);
        $s->setCellValueExplicit('B5', 'X', DataType::TYPE_STRING);
        $s->setCellValueExplicit('C5', '31/02/2015', DataType::TYPE_STRING);
        $s->setCellValueExplicit('E5', 'Wali', DataType::TYPE_STRING);

        $respons = $this->post($this->url('impor/santri/periksa'), ['berkas' => $this->simpanXlsx($lembar)])->assertOk();
        $respons->assertSee('Kelas baru yang akan dibuat', false)->assertSee('Tahfiz', false)->assertSee('Nama wali wajib diisi', false);
        $token = $this->tokenDari($respons->getContent());

        $this->post($this->url('impor/santri/simpan'), ['token' => $token])->assertRedirect(route('santri.daftar'));

        $this->assertSame(2, $this->dalamTenant(fn () => Santri::query()->count()));
        $aisyah = $this->dalamTenant(fn () => Santri::query()->with('kelas')->where('nama', 'Aisyah Putri')->first());
        $this->assertSame('2015-12-25', $aisyah->tanggal_lahir->toDateString());
        $this->assertSame('P', $aisyah->jenis_kelamin);
        $this->assertSame('Jilid 1', $aisyah->kelas->nama, 'Kelas yang sudah ada dipakai (tanpa membedakan huruf besar kecil).');
        $umar = $this->dalamTenant(fn () => Santri::query()->with('kelas')->where('nama', 'Umar')->first());
        $this->assertSame('2016-03-05', $umar->tanggal_lahir->toDateString());
        $this->assertSame('081234567891', $umar->telp_wali, 'Nomor HP dari angka Excel dilengkapi 0 di depan.');
        $this->assertSame('Tahfiz', $umar->kelas->nama);
        $this->assertSame(2, $this->dalamTenant(fn () => KelasSantri::query()->count()));
        $this->assertSame(true, $umar->aktif);
    }

    public function test_impor_qurban_dan_akun_kas_menghitung_angka_rupiah_dengan_benar(): void
    {
        $this->dalamTenant(fn () => Jamaah::create(['nama' => 'Pak Hasan', 'kontak' => null, 'aktif' => true]));

        $respons = $this->post($this->url('impor/qurban/periksa'), ['berkas' => $this->xlsx([
            ['Nama', 'Target (Rp)'],
            ['Pak Hasan', '3.500.000'],
            ['Bu Siti', 'Rp 1.000.000'],
            ['Pak Umar', null],
            ['Pak Salah', 'banyak'],
        ])])->assertOk();
        $this->post($this->url('impor/qurban/simpan'), ['token' => $this->tokenDari($respons->getContent())])->assertRedirect();

        $penabung = $this->dalamTenant(fn () => PenabungQurban::query()->orderBy('nama')->get(['jamaah_id', 'nama', 'target'])->map->only(['nama', 'target'])->all());
        $this->assertSame([
            ['nama' => 'Bu Siti', 'target' => 1000000],
            ['nama' => 'Pak Hasan', 'target' => 3500000],
            ['nama' => 'Pak Umar', 'target' => 0],
        ], $penabung);
        $this->assertNotNull($this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Pak Hasan')->value('jamaah_id')), 'Terhubung ke jamaah dengan nama sama.');
        $this->assertNull($this->dalamTenant(fn () => PenabungQurban::query()->where('nama', 'Bu Siti')->value('jamaah_id')));

        $respons = $this->post($this->url('impor/akun/periksa'), ['berkas' => $this->xlsx([
            ['Nama akun', 'Jenis', 'Saldo awal (Rp)'],
            ['Kas tunai', 'Kas', 1500000],
            ['Bank BSI', 'bank', '12.250.000'],
            ['Akun aneh', 'emas', 1000],
        ])])->assertOk()->assertSee('Saldo awal ikut dihitung', false);
        $this->post($this->url('impor/akun/simpan'), ['token' => $this->tokenDari($respons->getContent())])->assertRedirect();

        $this->assertSame(2, $this->dalamTenant(fn () => AkunKas::query()->count()));
        $this->assertSame(13_750_000, $this->dalamTenant(fn () => app(KasService::class)->saldoKasUmum(now())));
        $this->assertSame('bank', $this->dalamTenant(fn () => AkunKas::query()->where('nama', 'Bank BSI')->value('jenis')));
    }

    public function test_impor_petugas_ibadah_dan_membaca_csv(): void
    {
        $csv = UploadedFile::fake()->createWithContent('petugas.csv', "Nama;Kontak\nUst. Abdullah;0811\nUst. Yusuf;\n");
        $respons = $this->post($this->url('impor/petugas/periksa'), ['berkas' => $csv])->assertOk();
        $this->post($this->url('impor/petugas/simpan'), ['token' => $this->tokenDari($respons->getContent())])->assertRedirect();

        $this->assertSame(['Ust. Abdullah', 'Ust. Yusuf'], $this->dalamTenant(fn () => PetugasIbadah::query()->orderBy('nama')->pluck('nama')->all()));
    }

    public function test_berkas_salah_ditolak_dengan_pesan_jelas(): void
    {
        // Judul kolom wajib tidak ada.
        $respons = $this->post($this->url('impor/jamaah/periksa'), ['berkas' => $this->xlsx([['Foo', 'Bar'], ['a', 'b']])])->assertOk();
        $respons->assertSee('Judul kolom tidak ditemukan', false)->assertDontSee('Impor 0 data', false);

        // Lebih dari batas baris.
        $baris = [['Nama']];
        for ($i = 1; $i <= ImporExcelService::MAKS_BARIS + 1; $i++) {
            $baris[] = ['Orang '.$i];
        }
        $this->post($this->url('impor/jamaah/periksa'), ['berkas' => $this->xlsx($baris)])->assertOk()->assertSee('Maksimal', false);

        // Bukan berkas Excel/CSV.
        $this->withExceptionHandling();
        $this->post($this->url('impor/jamaah/periksa'), ['berkas' => UploadedFile::fake()->create('gambar.png', 10, 'image/png')])->assertSessionHasErrors('berkas');
        $this->post($this->url('impor/jamaah/periksa'), [])->assertSessionHasErrors('berkas');

        // Token dikarang atau berbentuk tidak wajar.
        $this->post($this->url('impor/jamaah/simpan'), ['token' => str_repeat('a', 40)])->assertSessionHasErrors('berkas');
        $this->post($this->url('impor/jamaah/simpan'), ['token' => '../../.env'])->assertSessionHasErrors('token');

        $this->assertSame(0, $this->dalamTenant(fn () => Jamaah::query()->count()));
    }

    public function test_izin_menurut_peran_dan_modul(): void
    {
        $this->withExceptionHandling();
        $this->dalamTenant(function () {
            User::create(['name' => 'Sekretaris', 'email' => 'sek@contoh.test', 'password' => 'rahasia123'])->assignRole('sekretaris');
            User::create(['name' => 'Petugas Kas', 'email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assignRole('petugas-kas');
        });

        // Sekretaris: boleh jamaah dan santri, tidak boleh akun kas.
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'sek@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->get($this->url('impor/santri/templat'))->assertOk();
        $this->get($this->url('impor/jamaah/templat'))->assertOk();
        $this->get($this->url('impor/akun/templat'))->assertForbidden();
        $this->post($this->url('impor/akun/periksa'), ['berkas' => $this->xlsx([['Nama akun'], ['X']])])->assertForbidden();
        $this->get($this->url('impor/tidak-ada/templat'))->assertNotFound();

        // Petugas kas: tidak ada jenis yang boleh.
        $this->post($this->url('keluar'));
        $this->post($this->url('masuk'), ['email' => 'pk@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->get($this->url('impor'))->assertForbidden();
        $this->get($this->url('impor/jamaah/templat'))->assertForbidden();
    }

    public function test_modul_nonaktif_menutup_impor_jenis_itu(): void
    {
        $this->withExceptionHandling();
        $this->put($this->url('modul'), ['modul' => ['B1', 'B3']])->assertSessionHasNoErrors();

        $this->get($this->url('impor/santri/templat'))->assertForbidden();
        $this->get($this->url('impor/akun/templat'))->assertOk();
    }

    public function test_tombol_impor_tampil_di_halaman_terkait(): void
    {
        $this->get($this->url('data-jamaah'))->assertOk()->assertSee('Impor dari Excel', false);
        $this->get($this->url('santri'))->assertOk()->assertSee('Impor dari Excel', false);
        $this->get($this->url('qurban'))->assertOk()->assertSee('Impor dari Excel', false);
    }

    /** @param  list<list<mixed>>  $baris */
    private function xlsx(array $baris): UploadedFile
    {
        $buku = new Spreadsheet();
        foreach ($baris as $r => $isi) {
            foreach ($isi as $c => $nilai) {
                if ($nilai === null) {
                    continue;
                }
                $sel = chr(ord('A') + $c).($r + 1);
                if (is_string($nilai)) {
                    $buku->getActiveSheet()->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
                } else {
                    $buku->getActiveSheet()->setCellValue($sel, $nilai);
                }
            }
        }

        return $this->simpanXlsx($buku);
    }

    private function simpanXlsx(Spreadsheet $buku): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($buku))->save($path);

        return new UploadedFile($path, 'data.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function tokenDari(string $html): string
    {
        $this->assertSame(1, preg_match('/name="token" value="([a-z0-9]{40})"/', $html, $m), 'Tombol impor tidak ditemukan di pratinjau.');

        return $m[1];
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
