<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\KuitansiService;
use App\Support\PengaturanLembaga;
use App\Support\SimpanBerkas;
use App\Support\SubLembaga;
use App\Support\Terbilang;
use Dompdf\Dompdf;
use App\Models\AkunKas;
use App\Models\Jamaah;
use App\Models\PenabungQurban;
use App\Models\Proyek;
use App\Models\TitipanQurban;
use App\Services\KasService;
use App\Services\LaporanPdfService;
use App\Services\QurbanService;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Tabungan qurban (B3): penabung, setoran, pengembalian, dan dana yang dipakai membeli hewan. */
class QurbanController extends Controller
{
    /** Pilihan saringan daftar penabung. */
    public const SARING = ['belum', 'lunas', 'kosong'];

    /** Laporan tabungan qurban sebagai PDF yang bisa diunduh dan dibagikan terpisah dari menu. */
    public function laporanPdf(QurbanService $qurban, LaporanPdfService $pdf): Response
    {
        $daftar = PenabungQurban::query()->orderBy('nama')->get()->map(function (PenabungQurban $p) use ($qurban) {
            $saldo = $qurban->saldoPenabung($p);

            return [
                'penabung' => $p,
                'saldo' => $saldo,
                'persen' => $p->target > 0 ? min(100, (int) round($saldo / $p->target * 100)).'%' : '—',
            ];
        });

        $isi = $pdf->render('laporan.qurban', [
            'namaLembaga' => (string) tenant()?->nama,
            'dicetak' => now()->translatedFormat('d F Y H:i'),
            'daftar' => $daftar,
            'totalTitipan' => $qurban->totalTitipan(),
            'riwayat' => TitipanQurban::query()->with('penabung')->orderBy('tanggal')->orderBy('id')->get(),
            'jenis' => TitipanQurban::JENIS,
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ]);

        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tabungan-qurban-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    /** Tanda terima satu setoran. Bukan kuitansi infaq: uangnya titipan penabung, dan tidak membuat transaksi kas baru. */
    public function tandaTerima(TitipanQurban $titipan, QurbanService $qurban): Response
    {
        abort_unless($titipan->jenis === 'setor', 404);

        $nomor = $qurban->nomorTandaTerima(KuitansiService::kodeLembaga())[$titipan->id];
        $penabung = $titipan->penabung;
        $saldo = $qurban->saldoSampai($titipan);

        $html = view('qurban.tanda-terima', [
            'nomor' => $nomor,
            't' => $titipan,
            'penabung' => $penabung,
            'saldo' => $saldo,
            'sisa' => $penabung->target > 0 ? max(0, $penabung->target - $saldo) : null,
            'terbilang' => Terbilang::rupiah($titipan->nilai),
            'namaLembaga' => (string) tenant()?->nama,
            'alamatLembaga' => tenant()?->alamat,
            'namaUnit' => SubLembaga::nama('qurban'),
            'bendahara' => PengaturanLembaga::get('bendahara_nama'),
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tanda-terima-'.str_replace('/', '-', $nomor).'.pdf"',
        ]);
    }

    public function index(Request $request, KasService $kas, QurbanService $qurban): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $urut = $request->query('urut') === 'z-a' ? 'z-a' : 'a-z';
        $saring = in_array($request->query('saring'), self::SARING, true) ? (string) $request->query('saring') : '';

        $semua = PenabungQurban::query()->with('titipan')->get()->map(fn (PenabungQurban $p) => [
            'penabung' => $p,
            'saldo' => $qurban->saldoPenabung($p),
            // Penabung tanpa satu pun catatan titipan boleh dihapus; yang sudah pernah menyetor tidak.
            'bisaHapus' => $p->titipan->isEmpty(),
        ]);

        $cocok = fn (string $nama) => $cari === '' || str_contains(mb_strtolower($nama), mb_strtolower($cari));

        $penabung = $semua
            ->filter(fn (array $r) => $cocok((string) $r['penabung']->nama) && $this->lolosSaringan($r, $saring))
            ->sortBy(fn (array $r) => mb_strtolower((string) $r['penabung']->nama), SORT_NATURAL, $urut === 'z-a')
            ->values();

        return view('qurban.index', [
            'daftar' => $penabung,
            'setoran' => TitipanQurban::query()->with('penabung')->where('jenis', 'setor')->orderByDesc('tanggal')->orderByDesc('id')->get()
                ->filter(fn (TitipanQurban $t) => $cocok((string) $t->penabung?->nama))->values(),
            'cari' => $cari,
            'urut' => $urut,
            'saring' => $saring,
            'jumlahSemua' => $semua->count(),
            'nomorTandaTerima' => $qurban->nomorTandaTerima(KuitansiService::kodeLembaga()),
            'totalTitipan' => $qurban->totalTitipan(),
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
            'proyekKurban' => Proyek::query()->where('tipe', 'kurban')->where('status', '!=', 'ditutup')->orderBy('nama')->get(),
            'jamaah' => Jamaah::query()->where('aktif', true)->orderBy('nama')->get(),
            'bisaUbah' => (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara']),
            'tipeTitipan' => TitipanQurban::JENIS,
        ]);
    }

    /** Penabung yang belum punya catatan titipan sama sekali boleh dihapus, supaya salah ketik nama mudah dibereskan. */
    public function hapusPenabung(PenabungQurban $penabung): RedirectResponse
    {
        if (TitipanQurban::query()->where('penabung_id', $penabung->id)->exists()) {
            return back()->withErrors(['penabung' => $penabung->nama.' sudah punya catatan setoran, pengembalian, atau pemakaian, jadi tidak bisa dihapus. Catatan keuangan harus tetap utuh.']);
        }

        $nama = $penabung->nama;
        $penabung->delete();

        return back()->with('ok', 'Penabung '.$nama.' dihapus.');
    }

    /** @param  array{penabung: PenabungQurban, saldo: int}  $baris */
    private function lolosSaringan(array $baris, string $saring): bool
    {
        $target = (int) $baris['penabung']->target;

        return match ($saring) {
            'belum' => $target > 0 && $baris['saldo'] < $target,
            'lunas' => $target > 0 && $baris['saldo'] >= $target,
            'kosong' => $baris['saldo'] <= 0,
            default => true,
        };
    }

    public function simpanPenabung(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jamaah_id' => ['nullable', Rule::exists('jamaah', 'id')],
            'nama' => ['nullable', 'string', 'max:120'],
            'target' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $nama = $data['nama'] ?? null;
        if (! empty($data['jamaah_id'])) {
            $nama = Jamaah::query()->whereKey($data['jamaah_id'])->value('nama');
        }
        if (! $nama) {
            return back()->withErrors(['nama' => 'Pilih jamaah atau isi nama penabung.']);
        }

        PenabungQurban::create([
            'jamaah_id' => $data['jamaah_id'] ?? null,
            'nama' => $nama,
            'target' => $data['target'],
            'status' => 'aktif',
        ]);

        return back()->with('ok', 'Penabung '.$nama.' ditambahkan.');
    }

    public function setor(Request $request, PenabungQurban $penabung, QurbanService $qurban): RedirectResponse
    {
        $data = $this->validasiTitipan($request) + [
            'bukti_path' => ($bukti = $request->file('bukti')) ? SimpanBerkas::simpan($bukti, 'bukti-kas') : null,
        ];

        $qurban->setor($penabung, $data, $request->user()?->id);

        return back()->with('ok', 'Setoran qurban '.$penabung->nama.' dicatat sebagai titipan. Tanda terimanya ada di Riwayat setoran.');
    }

    public function kembalikan(Request $request, PenabungQurban $penabung, QurbanService $qurban): RedirectResponse
    {
        $qurban->kembalikan($penabung, $this->validasiTitipan($request), $request->user()?->id);

        return back()->with('ok', 'Pengembalian dana ke '.$penabung->nama.' dicatat.');
    }

    public function pakai(Request $request, PenabungQurban $penabung, QurbanService $qurban): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'nilai' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'proyek_id' => ['required', Rule::exists('proyek', 'id')],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $qurban->pakai($penabung, $data, $request->user()?->id);

        return back()->with('ok', 'Dana titipan '.$penabung->nama.' dicatat sebagai pembelian hewan di proyek kurban.');
    }

    /** @return array{tanggal: string, akun_id: int, nilai: int, catatan: ?string} */
    private function validasiTitipan(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'nilai' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
    }
}
