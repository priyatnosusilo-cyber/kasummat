<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunKas;
use App\Models\JadwalIbadah;
use App\Models\KategoriKas;
use App\Models\Kuitansi;
use App\Models\Pengumuman;
use App\Models\PengurusTakmir;
use App\Models\PeriodeTakmir;
use App\Models\PetugasIbadah;
use App\Models\TransaksiKas;
use App\Support\JenisIbadah;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

/**
 * Ekspor semua data lembaga sebagai satu berkas ZIP: buku data (Excel), laporan kas per bulan (PDF),
 * dan kuitansi (PDF). Berkas sementara dibuat di folder privat dan dihapus setelah diunduh.
 */
class EksporSemuaService
{
    public function __construct(
        private readonly KasEksporService $eksporKas,
        private readonly KuitansiPdfService $pdfKuitansi,
    ) {
    }

    /** Mengembalikan path berkas ZIP sementara. Pemanggil bertanggung jawab menghapusnya. */
    public function buat(string $namaLembaga, ?string $alamat): string
    {
        Storage::disk('local')->makeDirectory('ekspor');
        $path = Storage::disk('local')->path('ekspor/semua-data-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.zip');

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Berkas ekspor tidak bisa dibuat.');
        }

        $zip->addFromString('buku-data.xlsx', $this->bukuData());

        foreach ($this->bulanBerisi() as $bulan) {
            $zip->addFromString('laporan-kas/'.$bulan->format('Y-m').'.pdf', $this->eksporKas->pdf($bulan, $namaLembaga));
        }

        foreach (Kuitansi::query()->orderBy('tahun')->orderBy('nomor_urut')->get() as $k) {
            $zip->addFromString('kuitansi/'.str_replace('/', '-', $k->nomor).'.pdf', $this->pdfKuitansi->pdf($k, $namaLembaga, $alamat));
        }

        $zip->addFromString('BACA-SAYA.txt', "Ekspor data {$namaLembaga} dibuat ".now()->translatedFormat('d F Y H:i')."\n"
            ."buku-data.xlsx: data akun, kategori, transaksi, kuitansi, takmir, petugas ibadah, jadwal, dan pengumuman.\n"
            ."laporan-kas/: laporan kas per bulan.\n"
            ."kuitansi/: salinan PDF kuitansi.\n");

        $zip->close();

        return $path;
    }

    private function bukuData(): string
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Akun');
        $lembar->fromArray(['Nama', 'Jenis', 'Saldo awal', 'Aktif'], null, 'A1');
        $r = 2;
        foreach (AkunKas::query()->orderBy('nama')->get() as $a) {
            $lembar->fromArray([$a->nama, $a->jenis, $a->saldo_awal, $a->aktif ? 'Ya' : 'Tidak'], null, 'A'.$r++);
        }

        $this->lembarBaru($buku, 'Kategori', ['Nama', 'Kelompok'], KategoriKas::query()->orderBy('nama')->get()
            ->map(fn ($k) => [$k->nama, $k->kelompok ?? ''])->all());

        $this->lembarBaru($buku, 'Transaksi', ['Tanggal', 'Akun', 'Jenis', 'Kategori', 'Jumlah', 'Uraian'],
            TransaksiKas::query()->with(['akun', 'kategori'])->orderBy('tanggal')->orderBy('id')->get()
                ->map(fn ($t) => [$t->tanggal->format('d/m/Y'), $t->akun->nama, $t->jenis, $t->kategori?->nama ?? '', $t->jumlah, $t->uraian])
                ->all());

        $this->lembarBaru($buku, 'Dibatalkan', ['Tanggal', 'Jenis', 'Jumlah', 'Uraian', 'Alasan', 'Oleh', 'Waktu batal'],
            \App\Models\TransaksiBatal::query()->orderBy('tanggal')->orderBy('id')->get()
                ->map(fn ($b) => [$b->tanggal->format('d/m/Y'), $b->jenis, $b->jumlah, $b->uraian, $b->alasan, $b->dibatalkan_nama ?? '', $b->created_at->format('d/m/Y H:i')])
                ->all());

        $this->lembarBaru($buku, 'Kuitansi', ['Nomor', 'Jenis', 'Tanggal', 'Donatur', 'Jumlah', 'Status', 'Alasan batal'],
            Kuitansi::query()->orderBy('tahun')->orderBy('nomor_urut')->get()
                ->map(fn ($k) => [$k->nomor, $k->jenis, $k->tanggal->format('d/m/Y'), $k->anonim ? 'Hamba Allah' : ($k->donatur ?? ''), $k->jumlah, $k->status, $k->void_alasan ?? ''])
                ->all());

        $this->lembarBaru($buku, 'Periode takmir', ['Nama', 'Mulai', 'Selesai', 'Nomor SK'],
            PeriodeTakmir::query()->orderBy('mulai')->get()
                ->map(fn ($p) => [$p->nama, $p->mulai->format('d/m/Y'), $p->selesai?->format('d/m/Y') ?? '', $p->sk_nomor ?? ''])
                ->all());

        $this->lembarBaru($buku, 'Pengurus takmir', ['Jabatan', 'Bidang', 'Nama', 'Mulai', 'Selesai'],
            PengurusTakmir::query()->orderBy('mulai')->get()
                ->map(fn ($p) => [$p->jabatan, $p->bidang ?? '', $p->nama, $p->mulai->format('d/m/Y'), $p->selesai?->format('d/m/Y') ?? ''])
                ->all());

        $this->lembarBaru($buku, 'Petugas ibadah', ['Nama', 'Kontak', 'Aktif'],
            PetugasIbadah::query()->orderBy('nama')->get()
                ->map(fn ($p) => [$p->nama, $p->kontak ?? '', $p->aktif ? 'Ya' : 'Tidak'])
                ->all());

        $this->lembarBaru($buku, 'Jadwal ibadah', ['Tanggal', 'Jenis', 'Petugas', 'Pengganti', 'Catatan'],
            JadwalIbadah::query()->with(['petugas', 'pengganti'])->orderBy('tanggal')->orderBy('jenis')->get()
                ->map(fn ($j) => [$j->tanggal->format('d/m/Y'), JenisIbadah::label($j->jenis), $j->petugas?->nama ?? '', $j->pengganti?->nama ?? '', $j->catatan ?? ''])
                ->all());

        $this->lembarBaru($buku, 'Pengumuman', ['Judul', 'Isi', 'Tampil mulai', 'Tampil sampai', 'Aktif'],
            Pengumuman::query()->orderBy('id')->get()
                ->map(fn ($p) => [$p->judul, $p->isi, $p->tampil_mulai?->format('d/m/Y') ?? '', $p->tampil_sampai?->format('d/m/Y') ?? '', $p->aktif ? 'Ya' : 'Tidak'])
                ->all());

        $pinjaman = \App\Support\ArusPinjaman::daftar(null, Carbon::now()->endOfYear());
        if ($pinjaman->isNotEmpty()) {
            $this->lembarBaru($buku, 'Pinjaman', ['Tanggal', 'Keterangan', 'Nama', 'Jumlah (masuk +, keluar -)', 'Catatan'],
                $pinjaman->map(fn (array $p) => [$p['tanggal']->format('d/m/Y'), $p['jenis'], $p['nama'], $p['nilai'], $p['catatan'] ?? ''])->all());
        }

        $guru = \App\Models\Guru::query()->with(['kelas', 'absen' => fn ($q) => $q->orderBy('tanggal')])->orderBy('nama')->get();
        if ($guru->isNotEmpty()) {
            $this->lembarBaru($buku, 'Guru', ['Nama', 'No. HP', 'Kelas', 'Aktif'],
                $guru->map(fn ($g) => [$g->nama, $g->telp ?? '', $g->kelas?->nama ?? '', $g->aktif ? 'Ya' : 'Tidak'])->all());
            $this->lembarBaru($buku, 'Absen guru', ['Tanggal', 'Nama', 'Status', 'Jam datang'],
                $guru->flatMap(fn ($g) => $g->absen->map(fn ($a) => [$a->tanggal->format('d/m/Y'), $g->nama, $a->status, $a->jamPendek()]))->values()->all());
        }

        $aset = \App\Models\Aset::query()->orderBy('nama')->get();
        if ($aset->isNotEmpty()) {
            $this->lembarBaru($buku, 'Aset', ['Nomor', 'Nama', 'Jenis', 'Jenis surat', 'Nomor surat', 'Lokasi'],
                $aset->map(fn ($a) => [$a->nomor(), $a->nama, $a->jenis, $a->surat_jenis ?? '', $a->surat_nomor ?? '', $a->lokasi ?? ''])->all());
        }

        $buku->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($buku))->save('php://output');

        return (string) ob_get_clean();
    }

    /** @param  array<int, string>  $kepala  @param  array<int, array<int, mixed>>  $baris */
    private function lembarBaru(Spreadsheet $buku, string $judul, array $kepala, array $baris): void
    {
        $lembar = $buku->createSheet();
        $lembar->setTitle(mb_substr($judul, 0, 31));
        $lembar->fromArray($kepala, null, 'A1');
        foreach ($baris as $i => $isi) {
            $lembar->fromArray($isi, null, 'A'.($i + 2));
        }
    }

    /** @return array<int, Carbon> bulan yang punya transaksi, urut dari yang paling lama */
    private function bulanBerisi(): array
    {
        $transaksi = TransaksiKas::query()
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as bulan")
            ->groupBy('bulan')
            ->pluck('bulan');
        // Bulan yang hanya berisi pinjaman atau pembayarannya juga punya laporan.
        $pinjaman = \App\Support\ArusPinjaman::daftar(null, Carbon::now()->endOfYear())
            ->map(fn (array $p) => $p['tanggal']->format('Y-m'));

        return $transaksi->toBase()->concat($pinjaman)->unique()->sort()->values()
            ->map(fn (string $b) => Carbon::createFromFormat('Y-m', $b)->startOfMonth())
            ->all();
    }
}
