<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TitipanQurban;
use App\Services\KuitansiService;
use App\Services\TandaTerimaQurbanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Tab Tanda terima pada Tabungan qurban: cari, saring, urutkan, cetak, dan bagikan ke penabung.
 * Tautan publik (verifikasi dan unduh) dibuka dengan token acak, tanpa login.
 */
class TandaTerimaQurbanController extends Controller
{
    public const URUT = [
        'baru' => 'Terbaru dulu',
        'lama' => 'Terlama dulu',
        'besar' => 'Nilai terbesar',
        'kecil' => 'Nilai terkecil',
        'a-z' => 'Nama A-Z',
        'z-a' => 'Nama Z-A',
    ];

    /** Batas tanda terima dalam satu PDF gabungan, supaya server tidak kehabisan memori. */
    public const BATAS_CETAK = 100;

    public const PER_HALAMAN = 50;

    public function __construct(private readonly TandaTerimaQurbanService $tandaTerima)
    {
    }

    public function daftar(Request $request): View
    {
        $semua = $this->tandaTerima->daftar(KuitansiService::kodeLembaga());
        [$hasil, $saring] = $this->saring($request, $semua);

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $daftar = new LengthAwarePaginator(
            $hasil->forPage($halaman, self::PER_HALAMAN)->values(),
            $hasil->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $namaLembaga = (string) tenant()?->nama;

        return view('qurban.tanda-terima-daftar', $saring + [
            'daftar' => $daftar,
            'jumlahSemua' => $semua->count(),
            'totalHasil' => (int) $hasil->sum(fn (array $b) => $b['t']->nilai),
            'jumlahHasil' => $hasil->count(),
            'tahunAda' => $semua->map(fn (array $b) => $b['t']->tanggal->year)->unique()->sortDesc()->values(),
            'tautanWa' => fn (array $b) => $this->tandaTerima->tautanWa($b, $namaLembaga),
            'urlUnduh' => fn (array $b) => $this->tandaTerima->urlUnduh($b['t']),
            'adaNomorWa' => fn (array $b) => TandaTerimaQurbanService::nomorWa($b['t']->penabung?->jamaah?->kontak) !== null,
            'pilihanUrut' => self::URUT,
            'batasCetak' => self::BATAS_CETAK,
        ]);
    }

    /** Satu tanda terima untuk pengurus: dibuka di browser supaya bisa langsung dicetak, atau diunduh dengan ?unduh=1. */
    public function pdf(Request $request, TitipanQurban $titipan): Response
    {
        abort_unless($titipan->jenis === 'setor', 404);

        $baris = $this->tandaTerima->baris($titipan, KuitansiService::kodeLembaga());

        return $this->kirimPdf($this->tandaTerima->pdf([$baris]), 'tanda-terima-'.str_replace('/', '-', $baris['nomor']), $request->boolean('unduh'));
    }

    /** Semua hasil saringan dalam satu PDF, satu tanda terima per halaman. */
    public function cetak(Request $request): Response|RedirectResponse
    {
        [$hasil] = $this->saring($request, $this->tandaTerima->daftar(KuitansiService::kodeLembaga()));

        if ($hasil->isEmpty()) {
            return back()->withErrors(['cetak' => 'Tidak ada tanda terima yang cocok untuk dicetak.']);
        }
        if ($hasil->count() > self::BATAS_CETAK) {
            return back()->withErrors(['cetak' => 'Hasilnya '.$hasil->count().' tanda terima. Persempit dulu (misalnya pilih rentang tanggal) sampai paling banyak '.self::BATAS_CETAK.', lalu cetak lagi.']);
        }

        return $this->kirimPdf($this->tandaTerima->pdf($hasil), 'tanda-terima-qurban-'.now()->format('Y-m-d'), false);
    }

    /** Halaman keaslian dari QR: tanpa nama penabung, seperti verifikasi kuitansi. */
    public function verifikasi(string $token): View
    {
        $titipan = $this->cari($token);
        $baris = $this->tandaTerima->baris($titipan, KuitansiService::kodeLembaga());

        return view('qurban.tanda-terima-verifikasi', [
            'b' => $baris,
            'namaLembaga' => (string) tenant()?->nama,
            'urlUnduh' => route('qurban.tanda-terima.unduh', ['token' => $token]),
        ]);
    }

    /** PDF untuk penabung, dari tautan WhatsApp. */
    public function unduh(string $token): Response
    {
        $baris = $this->tandaTerima->baris($this->cari($token), KuitansiService::kodeLembaga());

        return $this->kirimPdf($this->tandaTerima->pdf([$baris]), 'tanda-terima-'.str_replace('/', '-', $baris['nomor']), false);
    }

    private function cari(string $token): TitipanQurban
    {
        $titipan = strlen($token) === 40
            ? TitipanQurban::query()->where('token', $token)->where('jenis', 'setor')->first()
            : null;

        abort_if($titipan === null, 404);

        return $titipan;
    }

    private function kirimPdf(string $isi, string $nama, bool $unduh): Response
    {
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($unduh ? 'attachment' : 'inline').'; filename="'.$nama.'.pdf"',
        ]);
    }

    /**
     * @param  Collection<int, array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int}>  $semua
     * @return array{0: Collection<int, array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int}>, 1: array<string, mixed>}
     */
    private function saring(Request $request, Collection $semua): array
    {
        $cari = Str::squish((string) $request->query('cari', ''));
        $tahun = (int) $request->query('tahun', 0);
        $dari = $this->tanggal($request->query('dari'));
        $sampai = $this->tanggal($request->query('sampai'));
        $urut = array_key_exists((string) $request->query('urut'), self::URUT) ? (string) $request->query('urut') : 'baru';

        $kecil = mb_strtolower($cari);
        $angka = preg_replace('/\D+/', '', $cari);

        $hasil = $semua->filter(function (array $b) use ($kecil, $angka, $tahun, $dari, $sampai) {
            $t = $b['t'];
            if ($tahun > 0 && $t->tanggal->year !== $tahun) {
                return false;
            }
            if ($dari !== null && $t->tanggal->toDateString() < $dari) {
                return false;
            }
            if ($sampai !== null && $t->tanggal->toDateString() > $sampai) {
                return false;
            }
            if ($kecil === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) $t->penabung?->nama), $kecil)
                || str_contains(mb_strtolower($b['nomor']), $kecil)
                || ($angka !== '' && ctype_digit(str_replace(['.', ' ', 'rp'], '', $kecil)) && (string) $t->nilai === $angka);
        });

        $nama = fn (array $b) => mb_strtolower((string) $b['t']->penabung?->nama);
        $waktu = fn (array $b) => $b['t']->tanggal->format('Ymd').sprintf('%012d', $b['t']->id);
        $nilai = fn (array $b) => $b['t']->nilai;

        // Kunci utama sesuai pilihan; bila sama, yang terbaru dulu.
        $urutkan = fn (callable $kunci, int $arah) => $hasil->sort(
            fn (array $a, array $b) => ($arah * ($kunci($a) <=> $kunci($b))) ?: ($waktu($b) <=> $waktu($a))
        );

        $hasil = match ($urut) {
            'lama' => $urutkan($waktu, 1),
            'besar' => $urutkan($nilai, -1),
            'kecil' => $urutkan($nilai, 1),
            'a-z' => $urutkan($nama, 1),
            'z-a' => $urutkan($nama, -1),
            default => $urutkan($waktu, -1),
        };

        return [$hasil->values(), [
            'cari' => $cari,
            'tahun' => $tahun,
            'dari' => $dari,
            'sampai' => $sampai,
            'urut' => $urut,
            'menyaring' => $cari !== '' || $tahun > 0 || $dari !== null || $sampai !== null || $urut !== 'baru',
        ]];
    }

    private function tanggal(mixed $nilai): ?string
    {
        $nilai = (string) $nilai;

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) && strtotime($nilai) !== false ? $nilai : null;
    }
}
