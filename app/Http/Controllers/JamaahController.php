<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaKalender;
use App\Models\KelasSantri;
use App\Models\Pengumuman;
use App\Models\Santri;
use App\Models\TransaksiKas;
use App\Models\TutupBuku;
use App\Services\InfaqPendidikanService;
use App\Services\KasService;
use App\Support\ArusPinjaman;
use App\Support\AngkaArab;
use App\Support\DanaProyek;
use App\Support\HalamanPublik;
use App\Support\HariLibur;
use App\Support\KalenderKhgt;
use App\Support\PengaturanLembaga;
use App\Support\SubLembaga;
use App\Support\RingkasanPekan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Generator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman depan publik (tanpa login): bagian-bagian yang dihidupkan ketua, mis. kalender, jadwal, pengumuman, laporan kas.
 * Rincian transaksi dan bukti hanya muncul bila ketua mengaktifkannya (PengaturanLembaga::laporanJamaah).
 * Nama donatur tidak pernah ditampilkan: transaksi tidak menyimpan nama donatur, hanya uraian bebas.
 */
class JamaahController extends Controller
{
    public function index(KasService $kas, InfaqPendidikanService $infaq): View
    {
        $alamat = route('jamaah');
        $tampil = fn (string $bagian): bool => HalamanPublik::tampil($bagian);
        $sekarang = now();

        $kalender = $tampil('kalender') ? $this->kalenderBulanIni($sekarang) : null;

        $proyek = $tampil('proyek')
            ? DanaProyek::daftar()->where('tampil_publik', true)->values()
            : collect();

        $santri = null;
        if ($tampil('santri')) {
            $santri = ['total' => Santri::query()->where('aktif', true)->count(), 'perKelas' => collect()];
            if (HalamanPublik::santriPerKelas()) {
                $santri['perKelas'] = KelasSantri::query()
                    ->withCount(['santri as aktif_count' => fn ($q) => $q->where('aktif', true)])
                    ->orderBy('urutan')->orderBy('nama')->get()
                    ->filter(fn (KelasSantri $k) => $k->aktif_count > 0)->values();
            }
        }

        $infaqPublik = null;
        if ($tampil('infaq')) {
            $ta = InfaqPendidikanService::tahunAjaranUntuk($sekarang);
            $perBulan = $infaq->totalPerBulan($ta);
            $infaqPublik = [
                'ta' => $ta,
                'total' => array_sum($perBulan),
                'perBulan' => collect($perBulan)->filter(fn (int $n, string $b) => $b <= $sekarang->format('Y-m'))->all(),
                'maks' => max(1, ...array_values($perBulan)),
            ];
        }

        return view('jamaah.index', [
            'namaLembaga' => tenant()?->nama,
            'pengumuman' => $tampil('pengumuman') ? Pengumuman::query()->tampil()->limit(10)->get() : null,
            'laporan' => $tampil('laporan') ? TutupBuku::query()->orderByDesc('bulan')->limit(24)->get() : null,
            'kalender' => $kalender,
            'jadwalPekan' => $tampil('jadwal') ? RingkasanPekan::buat() : null,
            'ramadan' => $tampil('ramadan') ? \App\Support\JadwalRamadan::ringkasan() : null,
            'kajian' => $tampil('kajian')
                ? AgendaKalender::query()->where('jenis', 'kajian')
                    ->whereBetween('tanggal', [$sekarang->toDateString(), $sekarang->copy()->addDays(30)->toDateString()])
                    ->orderBy('tanggal')->orderBy('id')->limit(8)->get()
                : null,
            'saldo' => $saldo = $tampil('saldo') ? $kas->saldoKasUmum($sekarang) : null,
            'saldoUnit' => $saldo === null ? [] : SubLembaga::saldo($saldo, $sekarang, 'Umum'),
            'pinjaman' => $tampil('pinjaman') ? ArusPinjaman::sisa() : null,
            'daftarUnit' => SubLembaga::aktif(),
            'namaUnit' => ['jadwal' => SubLembaga::nama('jadwal'), 'santri' => SubLembaga::nama('santri')],
            'proyek' => $tampil('proyek') ? $proyek : null,
            'santri' => $santri,
            'infaq' => $infaqPublik,
            'sudahMasuk' => auth()->check(),
            'qr' => (string) app(Generator::class)->format('svg')->size(160)->margin(1)->generate($alamat),
            'linkWa' => 'https://wa.me/?text='.rawurlencode('Informasi '.tenant()?->nama.': '.$alamat),
        ]);
    }

    /**
     * Kalender bulan berjalan untuk halaman depan: tanggal Masehi, tanggal Hijriah, dan agenda (bila modul D2 aktif).
     *
     * @return array{judul: string, hijriah: ?string, sel: list<array<string, mixed>>, agenda: Collection<int, AgendaKalender>, keterangan: Collection<int, array<string, mixed>>}
     */
    private function kalenderBulanIni(Carbon $sekarang): array
    {
        $khgt = new KalenderKhgt((string) config('kalender.khgt_tambahan', ''));
        $bulan = $sekarang->copy()->startOfMonth();
        $agenda = tenant()?->punyaModul('D2')
            ? AgendaKalender::query()->whereBetween('tanggal', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])->orderBy('tanggal')->orderBy('id')->get()
            : collect();
        $adaAgenda = $agenda->map(fn (AgendaKalender $a) => $a->tanggal->toDateString())->flip();
        $merahAgenda = $agenda->filter(fn (AgendaKalender $a) => in_array($a->jenis, ['libur', 'hari_besar'], true))
            ->map(fn (AgendaKalender $a) => $a->tanggal->toDateString())->flip();

        $sel = [];
        $tanggal = $bulan->copy()->startOfWeek(Carbon::SUNDAY);
        $akhir = $bulan->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
        $awalTampil = $tanggal->copy();
        $libur = HariLibur::untuk($tanggal, $akhir, $khgt);
        while ($tanggal->lte($akhir)) {
            $k = $khgt->lengkap($tanggal);
            $sel[] = [
                'hari' => $tanggal->day,
                'luar' => $tanggal->month !== $bulan->month,
                'ini' => $tanggal->isSameDay($sekarang),
                'agenda' => $adaAgenda->has($tanggal->toDateString()),
                'merah' => $tanggal->isSunday() || isset($libur[$tanggal->toDateString()]) || $merahAgenda->has($tanggal->toDateString()),
                'hijriah' => $k['hijriah'] !== null ? AngkaArab::ubah($k['tglHijriah']) : null,
                // Nama bulan Hijriah ditulis di sel pertama, sel terakhir, dan tanggal 1 Hijriah.
                'bulanH' => $k['hijriah'] !== null && ($k['tglHijriah'] === 1 || $tanggal->isSameDay($awalTampil) || $tanggal->isSameDay($akhir))
                    ? $k['namaBlHijriah'] : null,
            ];
            $tanggal->addDay();
        }

        $awal = $khgt->lengkap($bulan->copy())['namaBlHijriah'];
        $akhirH = $khgt->lengkap($bulan->copy()->endOfMonth())['namaBlHijriah'];
        $tahunH = $khgt->lengkap($bulan->copy()->addDays(14))['thHijriah'];

        return [
            'judul' => $bulan->translatedFormat('F Y'),
            'hijriah' => $awal === null ? null : ($awal === $akhirH ? $awal : $awal.' – '.$akhirH).' '.AngkaArab::ubah($tahunH),
            'sel' => $sel,
            'agenda' => $agenda,
            // Hari libur bulan ini (tanpa Ahad biasa) dan agenda, urut tanggal, untuk daftar di bawah kalender.
            'keterangan' => collect($libur)
                ->flatMap(fn (array $nama, string $tgl) => array_map(fn (string $n) => ['tanggal' => Carbon::parse($tgl), 'judul' => $n, 'jenis' => 'Hari libur nasional', 'merah' => true], $nama))
                ->filter(fn (array $i) => $i['tanggal']->month === $bulan->month)
                ->merge($agenda->map(fn (AgendaKalender $a) => ['tanggal' => $a->tanggal, 'judul' => $a->judul, 'jenis' => AgendaKalender::JENIS[$a->jenis] ?? $a->jenis, 'merah' => in_array($a->jenis, ['libur', 'hari_besar'], true)]))
                ->sortBy(fn (array $i) => $i['tanggal']->toDateString())
                ->values(),
        ];
    }

    public function laporan(string $bulan, KasService $kas): View
    {
        abort_unless(tenant()?->punyaModul('B1') && TutupBuku::query()->where('bulan', $bulan)->exists(), 404);

        $waktu = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $rekap = $kas->rekap($waktu);
        $level = PengaturanLembaga::laporanJamaah();

        // Hanya kelompok, bukan nama donatur atau transaksi rinci.
        $perKelompok = collect($rekap['per_kategori'])
            ->groupBy(fn (array $k) => $k['kelompok'] ?? 'Lainnya')
            ->map(fn ($grup, $kelompok) => [
                'kelompok' => $kelompok,
                'masuk' => (int) collect($grup)->where('jenis', 'masuk')->sum('total'),
                'keluar' => (int) collect($grup)->where('jenis', 'keluar')->sum('total'),
            ])
            ->values();

        return view('jamaah.laporan', [
            'bulan' => $waktu,
            'rekap' => $rekap,
            'perKelompok' => $perKelompok,
            'level' => $level,
            'rincian' => $level === PengaturanLembaga::LAPORAN_RINGKASAN
                ? collect()
                : $this->rincian($waktu, (int) $rekap['saldo_awal'], $level === PengaturanLembaga::LAPORAN_RINCIAN_BUKTI),
            'namaLembaga' => tenant()?->nama,
            'alamat' => route('jamaah.laporan', ['bulan' => $bulan]),
            'qr' => (string) app(Generator::class)->format('svg')->size(140)->margin(1)->generate(route('jamaah.laporan', ['bulan' => $bulan])),
        ]);
    }

    /** Bukti (nota atau PDF) satu transaksi. Tetap dicek levelnya saat diakses, jadi begitu ketua mematikan rincian, tautan langsung mati. */
    public function bukti(string $bulan, TransaksiKas $transaksi): StreamedResponse|Response
    {
        abort_unless(tenant()?->punyaModul('B1') && PengaturanLembaga::laporanJamaah() === PengaturanLembaga::LAPORAN_RINCIAN_BUKTI, 404);
        abort_unless(TutupBuku::query()->where('bulan', $bulan)->exists(), 404);
        abort_unless(
            $transaksi->tanggal->format('Y-m') === $bulan
                && $transaksi->bukti_path
                && Storage::disk('local')->exists($transaksi->bukti_path),
            404,
        );

        return Storage::disk('local')->response($transaksi->bukti_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * Rincian transaksi satu bulan dengan saldo berjalan. Saldo awal diambil dari rekap, sehingga saldo akhir sama dengan ringkasan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rincian(Carbon $waktu, int $saldoAwal, bool $denganBukti): Collection
    {
        $saldo = $saldoAwal;
        $bulan = $waktu->format('Y-m');

        $baris = TransaksiKas::query()
            ->with(['kategori', 'pos', 'proyek'])
            ->whereBetween('tanggal', [$waktu->copy()->startOfMonth()->toDateString(), $waktu->copy()->endOfMonth()->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn (TransaksiKas $t) => [
                'tanggal' => $t->tanggal,
                'uraian' => $t->uraian,
                'kategori' => $t->kategori?->nama ?? '—',
                'sumber' => $t->pos?->nama ?? $t->proyek?->nama,
                'masuk' => $t->jenis === 'masuk' ? (int) $t->jumlah : 0,
                'keluar' => $t->jenis === 'keluar' ? (int) $t->jumlah : 0,
                'bukti' => $denganBukti && $t->bukti_path
                    ? URL::signedRoute('jamaah.laporan.bukti', ['bulan' => $bulan, 'transaksi' => $t->id])
                    : null,
            ]);

        // Pinjaman dan talangan ikut saldo berjalan, tanpa nama orang karena halaman ini publik.
        $pinjaman = ArusPinjaman::daftar($waktu->copy()->startOfMonth(), $waktu->copy()->endOfMonth())->map(fn (array $p) => [
            'tanggal' => $p['tanggal'],
            'uraian' => $p['jenis'],
            'kategori' => 'Pinjaman',
            'sumber' => null,
            'masuk' => max(0, $p['nilai']),
            'keluar' => max(0, -$p['nilai']),
            'bukti' => null,
        ]);

        return $baris->toBase()->concat($pinjaman)
            ->sortBy(fn (array $r) => $r['tanggal']->toDateString())
            ->values()
            ->map(function (array $r) use (&$saldo) {
                $saldo += $r['masuk'] - $r['keluar'];

                return $r + ['saldo' => $saldo];
            });
    }
}
