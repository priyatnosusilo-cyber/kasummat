<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use App\Models\Proyek;
use App\Models\Tenant;
use App\Models\TindakLanjut;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Models\ZakatFitrah;
use App\Services\KasService;
use App\Services\QurbanService;
use App\Support\AngkaKeuangan;
use App\Support\RingkasanPekan;
use App\Support\Rupiah;
use App\Support\TabAkses;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class BerandaController extends Controller
{
    public function index(KasService $kas, QurbanService $qurban): View
    {
        $lembaga = tenant();
        $pengguna = request()->user();
        $punyaKas = (bool) $lembaga?->punyaModul('B1');

        // Angka kartu sama persis dengan Ringkasan dana (satu sumber: AngkaKeuangan).
        $angka = $punyaKas
            ? AngkaKeuangan::ringkas($kas, $qurban)
            : ['saldoAkun' => 0, 'kasUmum' => 0, 'titipan' => 0, 'danaBebas' => 0, 'pinjaman' => ['utang' => 0, 'piutang' => 0]];

        // Catatan: hanya yang modul dan tab-nya dipakai pengguna ini.
        $boleh = fn (string $tab, ?string $modul = null): bool => ($modul === null || (bool) $lembaga?->punyaModul($modul))
            && TabAkses::boleh($pengguna, $tab);

        $catatan = [];

        // Utang talangan yang masih harus dikembalikan; bila dana saat ini belum menutupnya, sebut kekurangannya.
        if ($punyaKas && $angka['pinjaman']['utang'] > 0) {
            $utang = $angka['pinjaman']['utang'];
            $kurang = $utang - $angka['saldoAkun'];
            $bisaBukaPinjaman = $boleh('kas', 'B1') && $pengguna?->hasAnyRole(['ketua', 'bendahara']);
            $catatan[] = [
                'teks' => 'Utang talangan '.Rupiah::format($utang).' belum dikembalikan'
                    .($kurang > 0 ? '; dana saat ini belum cukup menutupnya (kurang '.Rupiah::format($kurang).').' : '.'),
                'rute' => $bisaBukaPinjaman ? 'kas.pinjaman' : null,
                'tautan' => 'Lihat pinjaman',
            ];
        }

        if ($boleh('zakat', 'B4')) {
            $saldoZakat = (int) ZakatFitrah::query()->where('jenis', 'penerimaan')->sum('nilai')
                - (int) ZakatFitrah::query()->where('jenis', 'setoran')->sum('nilai');
            if ($saldoZakat > 0) {
                $catatan[] = ['teks' => 'Saldo zakat fitrah '.Rupiah::format($saldoZakat).' belum disetor ke penyalur.', 'rute' => 'zakat.daftar', 'tautan' => 'Buka zakat fitrah'];
            }
        }

        if ($boleh('kas', 'B1')) {
            $bulanLalu = now()->subMonthNoOverflow()->startOfMonth();
            $punyaTransaksi = TransaksiKas::query()
                ->whereBetween('tanggal', [$bulanLalu->toDateString(), $bulanLalu->copy()->endOfMonth()->toDateString()])
                ->exists();
            if ($punyaTransaksi && ! $kas->sudahDitutup($bulanLalu->format('Y-m'))) {
                $catatan[] = ['teks' => 'Buku kas '.$bulanLalu->translatedFormat('F Y').' belum ditutup.', 'rute' => 'kas', 'tautan' => 'Buka buku kas'];
            }
        }

        if ($boleh('proyek', 'B4')) {
            // Pengeluaran proyek melebihi dana yang sudah masuk (dana belum cukup menutup belanja).
            $danaProyek = TransaksiKas::query()->whereNotNull('proyek_id')
                ->selectRaw("proyek_id, SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as masuk, SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as keluar")
                ->groupBy('proyek_id')->get()->keyBy('proyek_id');
            $lewat = Proyek::query()->get()
                ->filter(fn (Proyek $p) => (int) ($danaProyek[$p->id]->keluar ?? 0) > (int) ($danaProyek[$p->id]->masuk ?? 0));
            foreach ($lewat as $p) {
                $catatan[] = ['teks' => 'Proyek '.$p->nama.' sudah belanja melebihi dana yang masuk.', 'rute' => 'proyek.daftar', 'tautan' => 'Lihat proyek'];
            }
        }

        if ($boleh('rapat', 'C2')) {
            $tindakTerlambat = TindakLanjut::query()->where('status', '!=', 'selesai')
                ->whereNotNull('tenggat')->whereDate('tenggat', '<', now()->toDateString())->count();
            if ($tindakTerlambat > 0) {
                $catatan[] = ['teks' => $tindakTerlambat.' tindak lanjut rapat sudah lewat tenggat.', 'rute' => 'rapat.daftar', 'tautan' => 'Lihat rapat'];
            }
        }

        // Pintasan: hanya tindakan yang paling sering dipakai (maksimal tiga), menurut peran dan modul pengguna.
        $peranKas = (bool) $pengguna?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']);
        $peranRapat = (bool) $pengguna?->hasAnyRole(['ketua', 'sekretaris']);
        $calon = [
            ['Catat kas masuk', 'kas.baru', ['jenis' => 'masuk'], $peranKas && $boleh('kas', 'B1')],
            ['Catat kas keluar', 'kas.baru', ['jenis' => 'keluar'], $peranKas && $boleh('kas', 'B1')],
            // Satu pintu: kuitansi diterbitkan bersama kas masuk.
            ['Buat kuitansi', $boleh('kas', 'B1') ? 'kas.baru' : 'kuitansi.baru', $boleh('kas', 'B1') ? ['jenis' => 'masuk', 'kuitansi' => 1] : [], $peranKas && $boleh('kuitansi', 'B2')],
            ['Buat pengumuman', 'pengumuman', [], $peranRapat && $boleh('pengumuman')],
            ['Rapat baru', 'rapat.baru', [], $peranRapat && $boleh('rapat', 'C2')],
        ];
        $pintasan = collect($calon)->filter(fn (array $c) => $c[3])
            ->map(fn (array $c) => ['label' => $c[0], 'url' => route($c[1], $c[2])])
            ->take(3)->values()->all();

        return view('beranda', [
            'pintasan' => $pintasan,
            'jadwalMinggu' => $this->jadwalMinggu($lembaga, $pengguna),
            'punyaKas' => $punyaKas,
            'punyaQurban' => (bool) $lembaga?->punyaModul('B3'),
            'saldoAkun' => $angka['saldoAkun'],
            'kasUmum' => $angka['kasUmum'],
            'danaBebas' => $angka['danaBebas'],
            'titipan' => $angka['titipan'],
            'pinjaman' => $angka['pinjaman'],
            'catatan' => $catatan,
        ]);
    }

    /**
     * Ringkasan jadwal ibadah untuk pekan ini (Senin sampai Ahad). Null bila modul A1 atau tab jadwal tidak tersedia.
     *
     * @return array{pekan: string, baris: list<array{jenis: string, tanggal: string, nama: string, pengganti: ?string}>, belumDiisi: int}|null
     */
    private function jadwalMinggu(?Tenant $lembaga, ?User $pengguna): ?array
    {
        if (! $lembaga?->punyaModul('A1') || ! TabAkses::boleh($pengguna, 'jadwal')) {
            return null;
        }

        return RingkasanPekan::buat();
    }
}
