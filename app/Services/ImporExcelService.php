<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\KelasSantri;
use App\Models\PenabungQurban;
use App\Models\PetugasIbadah;
use App\Models\Santri;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as BacaXlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Impor data dari Excel (atau CSV) supaya lembaga tidak mulai dari nol.
 * Berkas selalu diperiksa lebih dulu (pratinjau). Baris yang salah atau sudah ada dilewati, bukan menggagalkan semuanya.
 */
class ImporExcelService
{
    public const MAKS_BARIS = 2000;

    /**
     * Definisi tiap jenis data. Kolom: kunci, judul di templat, nama lain yang dikenali, wajib, contoh, keterangan.
     *
     * @var array<string, array<string, mixed>>
     */
    public const JENIS = [
        'jamaah' => [
            'label' => 'Data jamaah',
            'deskripsi' => 'Daftar jamaah untuk pilihan penabung qurban dan donatur.',
            'peran' => ['ketua', 'bendahara', 'sekretaris'],
            'modul' => null,
            'tujuan' => 'data-jamaah.daftar',
            'kolom' => [
                ['nama', 'Nama', ['nama', 'namalengkap', 'namajamaah'], true, 'Ahmad Fauzi', 'Wajib, maksimal 120 huruf.'],
                ['kontak', 'Kontak', ['kontak', 'telepon', 'telp', 'nohp', 'hp', 'notelepon', 'whatsapp', 'wa'], false, '081234567890', 'Boleh kosong. Nomor HP atau keterangan lain.'],
                ['alamat', 'Alamat RT/RW', ['alamatrtrw', 'alamat', 'alamatlengkap', 'rtrw'], false, 'Jl. Mawar No. 3, RT 02/RW 01', 'Boleh kosong. Alamat singkat beserta RT/RW, maksimal 255 huruf.'],
                ['desa', 'Desa', ['desa', 'kelurahan', 'desakelurahan'], false, 'Sukorejo', 'Boleh kosong, maksimal 120 huruf.'],
            ],
        ],
        'santri' => [
            'label' => 'Data santri',
            'deskripsi' => 'Peserta didik TPQ. Kelas yang belum ada dibuat otomatis.',
            'peran' => ['ketua', 'sekretaris'],
            'modul' => 'E1',
            'tujuan' => 'santri.daftar',
            'kolom' => [
                ['nama', 'Nama', ['nama', 'namasantri', 'namalengkap'], true, 'Aisyah Putri', 'Wajib, maksimal 120 huruf.'],
                ['jenis_kelamin', 'Jenis kelamin', ['jeniskelamin', 'jk', 'kelamin', 'lp'], false, 'P', 'L atau P (boleh ditulis Laki-laki atau Perempuan). Boleh kosong.'],
                ['tanggal_lahir', 'Tanggal lahir', ['tanggallahir', 'tgllahir', 'lahir'], false, '25/12/2015', 'Tulis hari/bulan/tahun, mis. 25/12/2015. Boleh kosong.'],
                ['kelas', 'Kelas', ['kelas', 'jilid'], false, 'Jilid 1', 'Nama kelas. Kelas yang belum ada dibuat otomatis. Boleh kosong.'],
                ['nama_wali', 'Nama wali', ['namawali', 'wali', 'orangtua', 'namaorangtua'], true, 'Bapak Fauzi', 'Wajib, maksimal 120 huruf.'],
                ['telp_wali', 'Telepon wali', ['telpwali', 'teleponwali', 'nohpwali', 'hpwali', 'kontakwali', 'telepon', 'telp', 'nohp'], false, '081234567890', 'Boleh kosong. Hanya angka, spasi, +, - dan tanda kurung.'],
            ],
        ],
        'qurban' => [
            'label' => 'Penabung qurban',
            'deskripsi' => 'Nama penabung dan targetnya. Saldo titipan tetap dicatat lewat setoran, bukan lewat impor.',
            'peran' => ['ketua', 'bendahara'],
            'modul' => 'B3',
            'tujuan' => 'qurban.daftar',
            'kolom' => [
                ['nama', 'Nama', ['nama', 'namapenabung', 'penabung'], true, 'Pak Hasan', 'Wajib. Bila sama persis dengan nama di Data jamaah, otomatis terhubung.'],
                ['target', 'Target (Rp)', ['target', 'targetrp', 'targetqurban'], false, '3500000', 'Angka rupiah tanpa huruf. Kosong dianggap 0.'],
            ],
        ],
        'petugas' => [
            'label' => 'Petugas ibadah',
            'deskripsi' => 'Imam, muadzin, dan khatib untuk jadwal ibadah.',
            'peran' => ['ketua', 'petugas-jadwal'],
            'modul' => 'A1',
            'tujuan' => 'jadwal-ibadah',
            'kolom' => [
                ['nama', 'Nama', ['nama', 'namapetugas'], true, 'Ust. Abdullah', 'Wajib, maksimal 120 huruf.'],
                ['kontak', 'Kontak', ['kontak', 'telepon', 'telp', 'nohp', 'hp', 'whatsapp', 'wa'], false, '081234567890', 'Boleh kosong.'],
            ],
        ],
        'akun' => [
            'label' => 'Akun kas dan saldo awal',
            'deskripsi' => 'Rekening atau kas tunai beserta saldo awalnya. Saldo awal ikut dihitung di semua laporan, jadi periksa angkanya dengan teliti.',
            'peran' => ['ketua', 'bendahara'],
            'modul' => 'B1',
            'tujuan' => 'kas.pengaturan',
            'kolom' => [
                ['nama', 'Nama akun', ['namaakun', 'nama', 'akun'], true, 'Kas tunai', 'Wajib, maksimal 120 huruf.'],
                ['jenis', 'Jenis', ['jenis', 'jenisakun'], false, 'Kas', 'Kas atau Bank. Kosong dianggap Kas.'],
                ['saldo_awal', 'Saldo awal (Rp)', ['saldoawal', 'saldo', 'saldoawalrp'], false, '1000000', 'Angka rupiah tanpa huruf. Kosong dianggap 0.'],
            ],
        ],
    ];

    /** Templat Excel: lembar "Data" berisi judul kolom saja, lembar "Petunjuk" berisi aturan dan contoh. */
    public function templat(string $jenis): string
    {
        $def = self::JENIS[$jenis];
        $buku = new Spreadsheet();

        $data = $buku->getActiveSheet();
        $data->setTitle('Data');
        foreach ($def['kolom'] as $i => [$kunci, $judul, , $wajib]) {
            $huruf = $this->huruf($i);
            $data->setCellValue($huruf.'1', $judul);
            $data->getColumnDimension($huruf)->setWidth(max(18, mb_strlen($judul) + 6));
            // Kolom telepon dan tanggal berformat teks supaya angka 0 di depan tidak hilang dan tanggal tidak berubah.
            if (in_array($kunci, ['kontak', 'telp_wali', 'tanggal_lahir'], true)) {
                $data->getStyle($huruf.'2:'.$huruf.'1000')->getNumberFormat()->setFormatCode('@');
            }
        }
        $akhir = $this->huruf(count($def['kolom']) - 1);
        $data->getStyle('A1:'.$akhir.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '088395']],
        ]);
        $data->freezePane('A2');

        $petunjuk = $buku->createSheet();
        $petunjuk->setTitle('Petunjuk');
        $petunjuk->setCellValue('A1', 'Cara mengisi: '.$def['label']);
        $petunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $petunjuk->setCellValue('A2', 'Isi data mulai dari baris 2 di lembar "Data". Jangan ubah judul kolom di baris 1. Lembar ini tidak ikut diimpor.');
        $petunjuk->fromArray(['Kolom', 'Wajib?', 'Contoh', 'Keterangan'], null, 'A4');
        $petunjuk->getStyle('A4:D4')->getFont()->setBold(true);
        $baris = 5;
        foreach ($def['kolom'] as [, $judul, , $wajib, $contoh, $ket]) {
            $petunjuk->setCellValueExplicit('A'.$baris, $judul, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $petunjuk->setCellValueExplicit('B'.$baris, $wajib ? 'Ya' : 'Tidak', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $petunjuk->setCellValueExplicit('C'.$baris, $contoh, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $petunjuk->setCellValueExplicit('D'.$baris, $ket, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $baris++;
        }
        $petunjuk->setCellValue('A'.($baris + 1), 'Data yang sudah ada (nama yang sama) dilewati, tidak ditimpa. Baris yang salah ditampilkan sebelum impor dan tidak ikut disimpan.');
        foreach (['A' => 24, 'B' => 10, 'C' => 20, 'D' => 80] as $h => $lebar) {
            $petunjuk->getColumnDimension($h)->setWidth($lebar);
        }

        $buku->setActiveSheetIndex(0);
        $tulis = new Xlsx($buku);
        ob_start();
        $tulis->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * Baca dan periksa berkas tanpa menyimpan apa pun.
     *
     * @return array{jenis: string, kolom: list<array{0: string, 1: string}>, siap: list<array{baris: int, data: array<string, mixed>}>, duplikat: list<array{baris: int, ringkas: string, alasan: string}>, galat: list<array{baris: int, ringkas: string, pesan: string}>, kelasBaru: list<string>, galatBerkas: ?string}
     */
    public function periksa(string $path, string $jenis): array
    {
        $def = self::JENIS[$jenis];
        $hasil = [
            'jenis' => $jenis,
            'kolom' => array_map(fn (array $k) => [$k[0], $k[1]], $def['kolom']),
            'siap' => [], 'duplikat' => [], 'galat' => [], 'kelasBaru' => [], 'galatBerkas' => null,
        ];

        $baris = $this->bacaBaris($path);
        [$peta, $mulai, $galatHeader] = $this->petaHeader($baris, $def['kolom']);
        if ($galatHeader !== null) {
            $hasil['galatBerkas'] = $galatHeader;

            return $hasil;
        }

        $dataBaris = array_slice($baris, $mulai + 1, null, true);
        $isi = [];
        foreach ($dataBaris as $indeks => $sel) {
            $nilai = [];
            foreach ($peta as $kunci => $kolomKe) {
                $nilai[$kunci] = $this->teks($sel[$kolomKe] ?? null);
            }
            if (collect($nilai)->every(fn ($v) => $v === '')) {
                continue; // baris kosong
            }
            // Nomor baris seperti yang dilihat pengguna di Excel (baris 1 = judul).
            $isi[$indeks + 1] = ['mentah' => $sel, 'teks' => $nilai];
        }

        if (count($isi) > self::MAKS_BARIS) {
            $hasil['galatBerkas'] = 'Berkas berisi '.count($isi).' baris. Maksimal '.self::MAKS_BARIS.' baris per impor; pecah menjadi beberapa berkas.';

            return $hasil;
        }
        if ($isi === []) {
            $hasil['galatBerkas'] = 'Tidak ada data di bawah judul kolom. Isi data mulai dari baris 2.';

            return $hasil;
        }

        $ada = $this->kunciYangAda($jenis);
        $kelasAda = $jenis === 'santri' ? KelasSantri::query()->pluck('nama')->map(fn ($n) => mb_strtolower((string) $n))->all() : [];
        $kelasBaru = [];

        foreach ($isi as $nomor => $baris) {
            [$data, $galat] = $this->siapkan($jenis, $baris['teks'], $peta, $baris['mentah']);
            $ringkas = (string) ($baris['teks']['nama'] ?? '');

            if ($galat !== []) {
                $hasil['galat'][] = ['baris' => $nomor, 'ringkas' => $ringkas, 'pesan' => implode(' ', $galat)];

                continue;
            }

            $kunci = $this->kunci($jenis, $data);
            if (isset($ada[$kunci])) {
                $alasan = is_int($ada[$kunci]) ? 'Sama dengan baris '.$ada[$kunci].' di berkas ini.' : 'Sudah ada di data lembaga.';
                $hasil['duplikat'][] = ['baris' => $nomor, 'ringkas' => $ringkas, 'alasan' => $alasan];

                continue;
            }
            $ada[$kunci] = $nomor;

            if ($jenis === 'santri' && ($data['kelas'] ?? null) !== null) {
                $k = mb_strtolower($data['kelas']);
                if (! in_array($k, $kelasAda, true) && ! isset($kelasBaru[$k])) {
                    $kelasBaru[$k] = $data['kelas'];
                }
            }

            $hasil['siap'][] = ['baris' => $nomor, 'data' => $data];
        }
        $hasil['kelasBaru'] = array_values($kelasBaru);

        return $hasil;
    }

    /**
     * Simpan baris yang lolos pemeriksaan. Hasil periksa() dihitung ulang oleh pemanggil sehingga data yang disimpan
     * selalu berasal dari berkas di server, bukan dari kiriman browser.
     *
     * @param  array{jenis: string, siap: list<array{baris: int, data: array<string, mixed>}>}  $hasil
     */
    public function simpan(array $hasil): int
    {
        $jenis = $hasil['jenis'];

        return DB::transaction(function () use ($hasil, $jenis) {
            $kelas = [];
            if ($jenis === 'santri') {
                foreach (KelasSantri::query()->get() as $k) {
                    $kelas[mb_strtolower($k->nama)] = $k->id;
                }
                $urutan = (int) KelasSantri::query()->max('urutan');
            }
            $jamaah = [];
            if ($jenis === 'qurban') {
                foreach (Jamaah::query()->get(['id', 'nama']) as $j) {
                    $jamaah[mb_strtolower($j->nama)][] = $j->id;
                }
            }

            foreach ($hasil['siap'] as $baris) {
                $d = $baris['data'];
                switch ($jenis) {
                    case 'jamaah':
                        Jamaah::create(['nama' => $d['nama'], 'kontak' => $d['kontak'], 'alamat' => $d['alamat'], 'desa' => $d['desa'], 'aktif' => true]);
                        break;
                    case 'petugas':
                        PetugasIbadah::create(['nama' => $d['nama'], 'kontak' => $d['kontak'], 'aktif' => true]);
                        break;
                    case 'akun':
                        AkunKas::create(['nama' => $d['nama'], 'jenis' => $d['jenis'], 'saldo_awal' => $d['saldo_awal'], 'aktif' => true]);
                        break;
                    case 'qurban':
                        $cocok = $jamaah[mb_strtolower($d['nama'])] ?? [];
                        PenabungQurban::create([
                            'jamaah_id' => count($cocok) === 1 ? $cocok[0] : null,
                            'nama' => $d['nama'], 'target' => $d['target'], 'status' => 'aktif',
                        ]);
                        break;
                    case 'santri':
                        $kelasId = null;
                        if ($d['kelas'] !== null) {
                            $k = mb_strtolower($d['kelas']);
                            if (! isset($kelas[$k])) {
                                $urutan = max($urutan, 90) + 10;
                                $kelas[$k] = KelasSantri::create(['nama' => $d['kelas'], 'urutan' => $urutan])->id;
                            }
                            $kelasId = $kelas[$k];
                        }
                        Santri::create([
                            'nama' => $d['nama'], 'jenis_kelamin' => $d['jenis_kelamin'], 'tanggal_lahir' => $d['tanggal_lahir'],
                            'kelas_id' => $kelasId, 'nama_wali' => $d['nama_wali'], 'telp_wali' => $d['telp_wali'], 'aktif' => true,
                        ]);
                        break;
                }
            }

            return count($hasil['siap']);
        });
    }

    /** Teks ringkas satu nilai untuk tabel pratinjau. */
    public static function tampil(string $kunci, mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '—';
        }
        if ($kunci === 'tanggal_lahir') {
            return Carbon::parse((string) $nilai)->format('d/m/Y');
        }
        if (in_array($kunci, ['target', 'saldo_awal'], true)) {
            return Rupiah::format((int) $nilai);
        }
        if ($kunci === 'jenis_kelamin') {
            return $nilai === 'L' ? 'Laki-laki' : 'Perempuan';
        }
        if ($kunci === 'jenis') {
            return $nilai === 'bank' ? 'Bank' : 'Kas tunai';
        }

        return (string) $nilai;
    }

    // ---------------------------------------------------------------- pembacaan berkas

    /** @return array<int, array<int, mixed>> */
    private function bacaBaris(string $path): array
    {
        $jenisBerkas = IOFactory::identify($path);
        if (! in_array($jenisBerkas, ['Xlsx', 'Xls', 'Csv'], true)) {
            throw new \RuntimeException('Format berkas tidak didukung.');
        }

        $pembaca = match ($jenisBerkas) {
            'Xlsx' => new BacaXlsx(),
            'Xls' => new Xls(),
            default => new Csv(),
        };
        $pembaca->setReadDataOnly(true);
        $pembaca->setReadEmptyCells(false);

        $buku = $pembaca->load($path);
        // Rumus tidak dihitung: nilainya dibaca apa adanya (lalu ditolak bila diawali "=").
        $baris = $buku->getSheet(0)->toArray(null, false, false, false);
        $buku->disconnectWorksheets();

        return $baris;
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     * @param  list<array<int, mixed>>  $kolom
     * @return array{0: array<string, int>, 1: int, 2: ?string} peta kunci→indeks kolom, indeks baris judul, pesan galat
     */
    private function petaHeader(array $baris, array $kolom): array
    {
        $normal = fn (mixed $v): string => (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $v)));

        foreach (array_slice($baris, 0, 10, true) as $indeks => $sel) {
            $peta = [];
            foreach ($sel as $kolomKe => $nilai) {
                $n = $normal($nilai);
                if ($n === '') {
                    continue;
                }
                foreach ($kolom as [$kunci, , $alias]) {
                    if (! isset($peta[$kunci]) && in_array($n, $alias, true)) {
                        $peta[$kunci] = (int) $kolomKe;
                    }
                }
            }

            $wajib = array_filter($kolom, fn (array $k) => $k[3] === true);
            $hilang = array_filter($wajib, fn (array $k) => ! isset($peta[$k[0]]));
            if ($hilang === [] && $peta !== []) {
                return [$peta, (int) $indeks, null];
            }
        }

        $judul = implode(', ', array_map(fn (array $k) => $k[1], array_filter($kolom, fn (array $k) => $k[3] === true)));

        return [[], 0, 'Judul kolom tidak ditemukan. Pakai templat dari tombol "Unduh templat" dan pastikan kolom wajib ada: '.$judul.'.'];
    }

    // ---------------------------------------------------------------- pemeriksaan baris

    /**
     * @param  array<string, string>  $t  nilai teks per kolom
     * @param  array<string, int>  $peta
     * @param  array<int, mixed>  $mentah
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function siapkan(string $jenis, array $t, array $peta, array $mentah): array
    {
        $galat = [];
        $d = [];

        $nama = $this->nama($t['nama'] ?? '', 'Nama', 120, $galat);
        $d['nama'] = $nama;

        switch ($jenis) {
            case 'jamaah':
            case 'petugas':
                $d['kontak'] = $this->bebas($t['kontak'] ?? '', 'Kontak', 60, $galat);
                if ($jenis === 'jamaah') {
                    $d['alamat'] = $this->bebas($t['alamat'] ?? '', 'Alamat', 255, $galat);
                    $d['desa'] = $this->bebas($t['desa'] ?? '', 'Desa', 120, $galat);
                }
                break;

            case 'qurban':
                $d['target'] = $this->rupiah($t['target'] ?? '', 'Target', $galat);
                break;

            case 'akun':
                $j = mb_strtolower($t['jenis'] ?? '');
                $d['jenis'] = match (true) {
                    $j === '' || in_array($j, ['kas', 'tunai', 'kas tunai'], true) => 'kas',
                    $j === 'bank' => 'bank',
                    default => null,
                };
                if ($d['jenis'] === null) {
                    $galat[] = 'Jenis harus Kas atau Bank.';
                }
                $d['saldo_awal'] = $this->rupiah($t['saldo_awal'] ?? '', 'Saldo awal', $galat);
                break;

            case 'santri':
                $d['nama_wali'] = $this->nama($t['nama_wali'] ?? '', 'Nama wali', 120, $galat);
                $d['telp_wali'] = $this->telepon($t['telp_wali'] ?? '', isset($peta['telp_wali']) ? ($mentah[$peta['telp_wali']] ?? null) : null, $galat);
                $kelas = $this->bebas($t['kelas'] ?? '', 'Kelas', 80, $galat);
                $d['kelas'] = $kelas;
                $jk = mb_strtolower($t['jenis_kelamin'] ?? '');
                $d['jenis_kelamin'] = match (true) {
                    $jk === '' => null,
                    in_array($jk, ['l', 'laki-laki', 'laki laki', 'lakilaki', 'pria', 'putra', 'ikhwan'], true) => 'L',
                    in_array($jk, ['p', 'perempuan', 'wanita', 'putri', 'akhwat'], true) => 'P',
                    default => false,
                };
                if ($d['jenis_kelamin'] === false) {
                    $galat[] = 'Jenis kelamin harus L atau P.';
                    $d['jenis_kelamin'] = null;
                }
                $d['tanggal_lahir'] = $this->tanggal($t['tanggal_lahir'] ?? '', isset($peta['tanggal_lahir']) ? ($mentah[$peta['tanggal_lahir']] ?? null) : null, $galat);
                break;
        }

        return [$d, $galat];
    }

    /** Kunci pembeda untuk mendeteksi data yang sudah ada. @param  array<string, mixed>  $d */
    private function kunci(string $jenis, array $d): string
    {
        $k = fn (mixed $v): string => mb_strtolower(trim((string) $v));

        return match ($jenis) {
            'jamaah' => $k($d['nama']).'|'.$k($d['kontak']),
            'santri' => $k($d['nama']).'|'.$k($d['nama_wali']),
            default => $k($d['nama']),
        };
    }

    /** @return array<string, true> kunci data yang sudah tersimpan */
    private function kunciYangAda(string $jenis): array
    {
        $daftar = match ($jenis) {
            'jamaah' => Jamaah::query()->get(['nama', 'kontak'])->map(fn ($r) => ['nama' => $r->nama, 'kontak' => $r->kontak]),
            'santri' => Santri::query()->get(['nama', 'nama_wali'])->map(fn ($r) => ['nama' => $r->nama, 'nama_wali' => $r->nama_wali]),
            'qurban' => PenabungQurban::query()->get(['nama'])->map(fn ($r) => ['nama' => $r->nama]),
            'petugas' => PetugasIbadah::query()->get(['nama'])->map(fn ($r) => ['nama' => $r->nama]),
            'akun' => AkunKas::query()->get(['nama'])->map(fn ($r) => ['nama' => $r->nama]),
        };

        $ada = [];
        foreach ($daftar as $baris) {
            $ada[$this->kunci($jenis, $baris + ['kontak' => null])] = true;
        }

        return $ada;
    }

    // ---------------------------------------------------------------- pembersih nilai

    private function teks(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            $nilai = (int) $nilai;
        }
        if (is_bool($nilai)) {
            $nilai = $nilai ? '1' : '0';
        }
        $teks = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $nilai);

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /** Nama wajib; tidak boleh diawali karakter rumus supaya aman bila diekspor ke Excel lagi. @param  list<string>  $galat */
    private function nama(string $nilai, string $label, int $maks, array &$galat): string
    {
        if ($nilai === '') {
            $galat[] = $label.' wajib diisi.';

            return '';
        }
        if (preg_match('/^[=+\-@]/', $nilai) === 1) {
            $galat[] = $label.' tidak boleh diawali tanda = + - atau @.';
        }
        if (mb_strlen($nilai) > $maks) {
            $galat[] = $label.' terlalu panjang (maksimal '.$maks.' huruf).';
        }

        return $nilai;
    }

    /** @param  list<string>  $galat */
    private function bebas(string $nilai, string $label, int $maks, array &$galat): ?string
    {
        if ($nilai === '') {
            return null;
        }
        if (preg_match('/^[=@]/', $nilai) === 1) {
            $galat[] = $label.' tidak boleh diawali tanda = atau @.';
        }
        if (mb_strlen($nilai) > $maks) {
            $galat[] = $label.' terlalu panjang (maksimal '.$maks.' huruf).';
        }

        return $nilai;
    }

    /** Nomor telepon. Angka dari Excel kehilangan 0 di depan, jadi nomor HP yang diawali 8 dilengkapi. @param  list<string>  $galat */
    private function telepon(string $nilai, mixed $mentah, array &$galat): ?string
    {
        if ($nilai === '') {
            return null;
        }
        if ((is_int($mentah) || is_float($mentah)) && preg_match('/^8\d{8,12}$/', $nilai) === 1) {
            $nilai = '0'.$nilai;
        }
        if (preg_match('/^\+?[0-9][0-9\s\-()]{3,29}$/', $nilai) !== 1) {
            $galat[] = 'Telepon wali tidak valid (hanya angka, spasi, +, - dan tanda kurung; maksimal 30 karakter).';
        }

        return $nilai;
    }

    /** @param  list<string>  $galat */
    private function tanggal(string $nilai, mixed $mentah, array &$galat): ?string
    {
        if ($nilai === '') {
            return null;
        }

        $tgl = null;
        if (is_int($mentah) || is_float($mentah)) {
            if ($mentah > 1 && $mentah < 80000) {
                $tgl = Carbon::instance(TanggalExcel::excelToDateTimeObject($mentah))->startOfDay();
            }
        } else {
            foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y', 'j/n/Y', 'j-n-Y'] as $format) {
                $dt = \DateTime::createFromFormat('!'.$format, $nilai);
                $err = \DateTime::getLastErrors();
                if ($dt !== false && ($err === false || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
                    $tgl = Carbon::instance($dt);
                    break;
                }
            }
        }

        if ($tgl === null || $tgl->year < 1980 || $tgl->gt(now())) {
            $galat[] = 'Tanggal lahir tidak valid (tulis hari/bulan/tahun, mis. 25/12/2015).';

            return null;
        }

        return $tgl->toDateString();
    }

    /** Angka rupiah bulat. Menerima "3500000", "3.500.000", "Rp 3.500.000". @param  list<string>  $galat */
    private function rupiah(string $nilai, string $label, array &$galat): int
    {
        if ($nilai === '') {
            return 0;
        }

        $bersih = trim((string) preg_replace('/^rp\.?\s*/i', '', $nilai));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $bersih) === 1) {
            $bersih = str_replace('.', '', $bersih);
        } elseif (preg_match('/^(\d+)[,.]0+$/', $bersih, $m) === 1) {
            $bersih = $m[1];
        }

        if (preg_match('/^\d{1,12}$/', $bersih) !== 1) {
            $galat[] = $label.' harus berupa angka rupiah bulat (mis. 3500000).';

            return 0;
        }

        return (int) $bersih;
    }

    private function huruf(int $indeks): string
    {
        return chr(ord('A') + $indeks);
    }
}
