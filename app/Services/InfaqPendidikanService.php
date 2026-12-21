<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InfaqPendidikan;
use App\Models\KelasSantri;
use App\Models\Santri;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rekap infaq pendidikan wali santri. Tahun ajaran berjalan Juli sampai Juni. Setiap pembayaran
 * menerbitkan kuitansi (yang sekaligus mencatat kas masuk), jadi angka di sini selalu cocok dengan buku kas.
 * Nominal bebas: tarif per kelas hanya patokan untuk menghitung tunggakan, bukan syarat pembayaran.
 */
class InfaqPendidikanService
{
    public function __construct(private readonly KuitansiService $kuitansi)
    {
    }

    /** Tahun mulai tahun ajaran yang memuat tanggal itu (Juli 2026 sampai Juni 2027 = 2026). */
    public static function tahunAjaranUntuk(CarbonInterface $tanggal): int
    {
        return $tanggal->month >= 7 ? $tanggal->year : $tanggal->year - 1;
    }

    /** @return array<int, string> dua belas bulan "YYYY-MM", Juli sampai Juni. */
    public static function bulanTahunAjaran(int $ta): array
    {
        $hasil = [];
        for ($i = 0; $i < 12; $i++) {
            $hasil[] = Carbon::create($ta, 7, 1)->addMonths($i)->format('Y-m');
        }

        return $hasil;
    }

    /**
     * @return array{
     *   bulan: array<int, string>,
     *   baris: array<int, array{santri: Santri, per_bulan: array<string, array{total: int, riwayat: array<int, array<string, mixed>>}>, total: int, tunggakan: ?int}>,
     *   terkumpul: int, target: ?int, menunggak: int, bulanJatuhTempo: array<int, string>
     * }
     */
    public function rekap(int $ta, ?int $kelasId, string $cari, ?CarbonInterface $sekarang = null): array
    {
        $sekarang ??= now();
        $bulan = self::bulanTahunAjaran($ta);
        $jatuhTempo = array_values(array_filter($bulan, fn (string $b) => $b <= $sekarang->format('Y-m')));

        $santri = Santri::query()->with('kelas')->where('aktif', true)
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', '%'.$cari.'%'))
            ->orderBy('nama')->get();

        $pembayaran = InfaqPendidikan::query()
            ->with('kuitansi:id,nomor,status')
            ->whereIn('santri_id', $santri->pluck('id'))
            ->whereBetween('bulan', [$bulan[0], $bulan[11]])
            ->whereHas('kuitansi', fn ($q) => $q->where('status', 'aktif'))
            ->orderBy('tanggal')->orderBy('id')
            ->get()->groupBy('santri_id');

        $baris = [];
        $terkumpul = 0;
        $target = null;
        $menunggak = 0;

        foreach ($santri as $s) {
            $perBulan = [];
            foreach ($bulan as $b) {
                $perBulan[$b] = ['total' => 0, 'riwayat' => []];
            }
            foreach ($pembayaran->get($s->id, collect()) as $p) {
                $perBulan[$p->bulan]['total'] += $p->jumlah;
                $perBulan[$p->bulan]['riwayat'][] = [
                    'tanggal' => $p->tanggal->translatedFormat('j M Y'),
                    'jumlah' => $p->jumlah,
                    'nomor' => $p->kuitansi?->nomor,
                    'kuitansi_id' => $p->kuitansi_id,
                    'catatan' => $p->catatan,
                ];
            }

            $total = array_sum(array_column($perBulan, 'total'));
            $terkumpul += $total;

            $tarif = $s->kelas?->tarif_infaq;
            $tunggakan = null;
            if (! $s->bebas_infaq && $tarif !== null && $tarif > 0) {
                $tunggakan = 0;
                foreach ($jatuhTempo as $b) {
                    $tunggakan += max(0, $tarif - $perBulan[$b]['total']);
                }
                $target = ($target ?? 0) + $tarif * count($jatuhTempo);
                if ($tunggakan > 0) {
                    $menunggak++;
                }
            }

            $baris[] = ['santri' => $s, 'per_bulan' => $perBulan, 'total' => $total, 'tunggakan' => $tunggakan];
        }

        return ['bulan' => $bulan, 'baris' => $baris, 'terkumpul' => $terkumpul, 'target' => $target, 'menunggak' => $menunggak, 'bulanJatuhTempo' => $jatuhTempo];
    }

    /**
     * Mencatat satu pembayaran: menerbitkan kuitansi (kas masuk) lalu menautkannya ke santri dan bulan.
     *
     * @param  array{bulan: string, tanggal: string, akun_id: int, jumlah: int, catatan: ?string}  $data
     */
    public function catat(Santri $santri, array $data, ?int $oleh, string $kodeLembaga): InfaqPendidikan
    {
        if (! $santri->aktif) {
            throw ValidationException::withMessages(['santri_id' => 'Santri ini tidak aktif.']);
        }

        $namaBulan = Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01')->translatedFormat('F Y');

        return DB::transaction(function () use ($santri, $data, $oleh, $kodeLembaga, $namaBulan) {
            $kuitansi = $this->kuitansi->terbitkan([
                'tanggal' => Carbon::parse($data['tanggal']),
                'akun_id' => $data['akun_id'],
                'jenis' => 'infaq-pendidikan',
                'donatur' => $santri->nama_wali,
                'anonim' => false,
                'jumlah' => $data['jumlah'],
                'uraian' => 'Infaq pendidikan '.$santri->nama.' — '.$namaBulan.($data['catatan'] ? ' ('.$data['catatan'].')' : ''),
            ], $oleh, $kodeLembaga);

            $infaq = InfaqPendidikan::create([
                'santri_id' => $santri->id,
                'bulan' => $data['bulan'],
                'tanggal' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'kuitansi_id' => $kuitansi->id,
                'catatan' => $data['catatan'],
                'dibuat_oleh' => $oleh,
            ]);

            AuditLog::catat($oleh, 'tambah', 'infaq_pendidikan', $infaq->id, ['santri' => $santri->nama, 'bulan' => $data['bulan'], 'jumlah' => $data['jumlah']]);

            return $infaq;
        });
    }

    /** Total infaq per bulan dalam satu tahun ajaran (kuitansi aktif saja), tanpa rincian per santri. @return array<string, int> */
    public function totalPerBulan(int $ta): array
    {
        $bulan = self::bulanTahunAjaran($ta);
        $hasil = array_fill_keys($bulan, 0);

        InfaqPendidikan::query()
            ->whereBetween('bulan', [$bulan[0], $bulan[11]])
            ->whereHas('kuitansi', fn ($q) => $q->where('status', 'aktif'))
            ->get(['bulan', 'jumlah'])
            ->each(function (InfaqPendidikan $p) use (&$hasil) {
                $hasil[$p->bulan] += $p->jumlah;
            });

        return $hasil;
    }

    public function kelasBertarif(): int
    {
        return KelasSantri::query()->whereNotNull('tarif_infaq')->count();
    }
}
