<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\KategoriKas;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TransaksiKas;
use App\Services\KasService;
use App\Services\QurbanService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk Masjid Al Huda: 100 jamaah, kas masuk dan keluar tiga bulan, dan tabungan qurban.
 * Saldo total seluruh akun dibuat tepat Rp 10.000.000. Dua bulan pertama sudah ditutup.
 * Hanya untuk pengembangan lokal.
 */
class DummyAlHudaSeeder extends Seeder
{
    private const KODE = 'alhuda';

    private const TARGET_SALDO = 10000000;

    /** Data proyek (proyek kurban dan pemakaian titipan qurban untuk proyek itu). Dimatikan di DummyAlHudaTanpaProyekSeeder. */
    protected bool $sertakanProyek = true;

    public function run(): void
    {
        $lembaga = Tenant::query()->whereKey(self::KODE)->first();
        if ($lembaga === null) {
            $this->command?->error('Lembaga alhuda belum ada. Daftarkan dulu lewat halaman pendaftaran.');

            return;
        }

        tenancy()->initialize($lembaga);
        try {
            if (Jamaah::query()->count() >= 100) {
                $this->command?->info('Data dummy Masjid Al Huda sudah ada. Dilewati.');

                return;
            }

            mt_srand(20261201);

            $lembaga->update(['modul' => ['B1', 'B2', 'D1', 'B3', 'B4', 'A1', 'C1', 'C2', 'D2'], 'nama' => 'Masjid Al Huda']);

            $this->akun();
            $this->jamaah();
            $this->kasBulanan();
            $this->tutupBuku(['2026-09', '2026-10']);
            $this->qurban();
            $this->sesuaikanSaldo();
        } finally {
            tenancy()->end();
        }

        $this->command?->info('Data dummy Masjid Al Huda siap.');
    }

    private function akun(): void
    {
        AkunKas::query()->firstOrCreate(['nama' => 'Kas tunai'], ['jenis' => 'kas', 'saldo_awal' => 0, 'aktif' => true]);
        AkunKas::query()->firstOrCreate(['nama' => 'Rekening bank Mandiri'], ['jenis' => 'bank', 'saldo_awal' => 0, 'aktif' => true]);

        if ($this->sertakanProyek) {
            Proyek::query()->firstOrCreate(['nama' => 'Kurban Idul Adha 1448 H'], [
                'tipe' => 'kurban', 'anggaran' => 25000000, 'status' => 'berjalan',
                'mulai' => '2026-11-01', 'selesai' => '2027-05-30', 'penanggung_jawab' => 'Panitia kurban',
            ]);
        }
    }

    private function jamaah(): void
    {
        $depan = ['Ahmad', 'Muhammad', 'Abdul', 'Siti', 'Fatimah', 'Nur', 'Rina', 'Dewi', 'Sri', 'Budi', 'Eko', 'Hasan', 'Umar', 'Yusuf', 'Ibrahim', 'Zainal', 'Wahyu', 'Agus', 'Rahmat', 'Hendra', 'Dian', 'Lestari', 'Nadia', 'Rizki', 'Fajar', 'Hanif', 'Aisyah', 'Khadijah', 'Maryam', 'Salim'];
        $belakang = ['Susanto', 'Wibowo', 'Pratama', 'Hidayat', 'Kurniawan', 'Saputra', 'Rahayu', 'Utomo', 'Nugroho', 'Setiawan', 'Wijaya', 'Firmansyah', 'Maulana', 'Ramadhani', 'Anggraini', 'Hakim'];

        $nama = [];
        foreach ($depan as $d) {
            foreach ($belakang as $b) {
                $nama[] = $d.' '.$b;
            }
        }
        shuffle($nama);

        for ($i = 0; $i < 100; $i++) {
            Jamaah::query()->create([
                'nama' => $nama[$i],
                'kontak' => '08'.mt_rand(1000000000, 9999999999),
                'aktif' => true,
            ]);
        }
    }

    private function kasBulanan(): void
    {
        $oleh = null;
        $jamaah = Jamaah::query()->pluck('nama')->all();
        $kas = app(KasService::class);
        $akun = AkunKas::query()->where('nama', 'Kas tunai')->value('id');
        $bank = AkunKas::query()->where('nama', 'Rekening bank Mandiri')->value('id');

        $kategori = KategoriKas::query()->pluck('id', 'nama');

        foreach (['2026-09', '2026-10', '2026-11'] as $bulan) {
            $awal = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
            $akhir = $awal->copy()->endOfMonth();

            // Infaq jumat: setiap Jumat.
            for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
                if ($t->dayOfWeek !== Carbon::FRIDAY) {
                    continue;
                }
                $kas->catat([
                    'tanggal' => $t->toDateString(),
                    'akun_id' => $akun,
                    'jenis' => 'masuk',
                    'kategori_id' => $kategori['Infaq jumat'] ?? null,
                    'jumlah' => $this->nominal(150000, 450000),
                    'uraian' => 'Infaq jumat '.$t->translatedFormat('d M'),
                ], $oleh);
            }

            // Sedekah dari jamaah: tiga kali sebulan.
            foreach ([4, 13, 22] as $hari) {
                $kas->catat([
                    'tanggal' => $awal->copy()->day($hari)->toDateString(),
                    'akun_id' => $akun,
                    'jenis' => 'masuk',
                    'kategori_id' => $kategori['Sedekah'] ?? null,
                    'jumlah' => $this->nominal(50000, 300000),
                    'uraian' => 'Sedekah dari '.$jamaah[mt_rand(0, count($jamaah) - 1)],
                ], $oleh);
            }

            // Donasi lain dari bank: sekali sebulan.
            $kas->catat([
                'tanggal' => $awal->copy()->day(17)->toDateString(),
                'akun_id' => $bank,
                'jenis' => 'masuk',
                'kategori_id' => $kategori['Donasi lain'] ?? null,
                'jumlah' => $this->nominal(200000, 1000000),
                'uraian' => 'Transfer donasi pembangunan',
            ], $oleh);

            // Pengeluaran rutin.
            $keluar = [
                [10, 'Listrik dan air', 'Pembayaran listrik dan air', 900000, 1200000, $akun],
                [5, 'Kebersihan', 'Honor kebersihan masjid', 250000, 350000, $akun],
                [15, 'Pemeliharaan', 'Perbaikan kecil dan pembersihan', 100000, 800000, $akun],
                [20, 'Kegiatan', 'Kegiatan pengajian rutin', 300000, 900000, $bank],
            ];
            foreach ($keluar as [$hari, $kat, $uraian, $min, $maks, $akunKeluar]) {
                $kas->catat([
                    'tanggal' => $awal->copy()->day($hari)->toDateString(),
                    'akun_id' => $akunKeluar,
                    'jenis' => 'keluar',
                    'kategori_id' => $kategori[$kat] ?? null,
                    'jumlah' => $this->nominal($min, $maks),
                    'uraian' => $uraian,
                ], $oleh);
            }
        }
    }

    /** @param  array<int, string>  $bulan */
    private function tutupBuku(array $bulan): void
    {
        foreach ($bulan as $b) {
            app(KasService::class)->tutupBuku($b, null);
        }
    }

    private function qurban(): void
    {
        $qurban = app(QurbanService::class);
        $akun = AkunKas::query()->where('nama', 'Kas tunai')->value('id');
        $kurban = Proyek::query()->where('tipe', 'kurban')->value('id');
        $jamaah = Jamaah::query()->orderBy('id')->limit(10)->get();

        foreach ($jamaah as $i => $j) {
            $p = PenabungQurban::query()->create([
                'jamaah_id' => $j->id,
                'nama' => $j->nama,
                'target' => 3500000,
                'status' => 'aktif',
            ]);

            // Setoran dicatat di November (bulan yang masih terbuka).
            $qurban->setor($p, ['tanggal' => '2026-11-08', 'akun_id' => $akun, 'nilai' => $this->nominal(400000, 800000), 'catatan' => 'Setoran pertama'], null);
            if ($i % 2 === 0) {
                $qurban->setor($p, ['tanggal' => '2026-11-22', 'akun_id' => $akun, 'nilai' => $this->nominal(200000, 500000), 'catatan' => 'Setoran kedua'], null);
            }
        }

        // Satu penabung minta dana kembali sebagian.
        $pengembali = PenabungQurban::query()->orderBy('id')->skip(9)->first();
        if ($pengembali) {
            $sisa = $qurban->saldoPenabung($pengembali);
            if ($sisa > 0) {
                $qurban->kembalikan($pengembali, ['tanggal' => '2026-11-25', 'akun_id' => $akun, 'nilai' => min(150000, $sisa), 'catatan' => 'Dikembalikan sebagian'], null);
            }
        }

        // Dua penabung: dana dipakai untuk membeli hewan dari proyek kurban.
        foreach ($this->sertakanProyek ? PenabungQurban::query()->orderBy('id')->limit(2)->get() : collect() as $p) {
            $saldo = $qurban->saldoPenabung($p);
            if ($saldo > 0) {
                $qurban->pakai($p, [
                    'tanggal' => '2026-11-28', 'akun_id' => $akun, 'nilai' => min(600000, $saldo),
                    'proyek_id' => $kurban, 'catatan' => 'Porsi kambing',
                ], null);
            }
        }
    }

    /** Menyetel saldo awal kas tunai agar saldo kas umum tepat Rp 10.000.000 hari ini (titipan qurban tidak dihitung). */
    private function sesuaikanSaldo(): void
    {
        $kas = app(KasService::class);
        $tunai = AkunKas::query()->where('nama', 'Kas tunai')->first();
        $tunai->update(['saldo_awal' => $tunai->saldo_awal + (self::TARGET_SALDO - $kas->saldoKasUmum(now()))]);
    }

    private function nominal(int $min, int $maks): int
    {
        return (int) (round(mt_rand($min, $maks) / 1000) * 1000);
    }
}
