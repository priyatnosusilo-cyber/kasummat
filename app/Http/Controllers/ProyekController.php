<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AkunKas;
use App\Models\PosAnggaran;
use App\Models\Proyek;
use App\Models\TransaksiKas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\KasService;
use App\Services\LaporanPdfService;
use App\Support\Rupiah;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Proyek sebagai kantong dana di dalam buku kas (B4). Dilihat semua pengurus, diatur bendahara dan ketua. */
class ProyekController extends Controller
{
    public function index(): View
    {
        $proyek = Proyek::query()->orderByDesc('id')->get();
        $realisasi = $this->realisasi();

        return view('proyek.index', [
            'daftar' => $proyek->map(fn (Proyek $p) => [
                'proyek' => $p,
                'masuk' => $realisasi[$p->id]['masuk'] ?? 0,
                'keluar' => $realisasi[$p->id]['keluar'] ?? 0,
            ]),
            'tipe' => Proyek::TIPE,
            'status' => Proyek::STATUS,
            'unit' => \App\Models\Unit::query()->orderBy('nama')->get(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        Proyek::create($this->validasi($request) + ['status' => 'berjalan']);

        return back()->with('ok', 'Proyek ditambahkan.');
    }

    public function lihat(Proyek $proyek): View
    {
        $realisasi = $this->realisasi()[$proyek->id] ?? ['masuk' => 0, 'keluar' => 0];

        return view('proyek.lihat', [
            'proyek' => $proyek,
            'pos' => $this->rincianPos($proyek),
            'transaksi' => TransaksiKas::query()->with(['akun', 'kategori', 'pos'])->where('proyek_id', $proyek->id)
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'masuk' => $realisasi['masuk'] ?? 0,
            'keluar' => $realisasi['keluar'] ?? 0,
            'tipe' => Proyek::TIPE,
            'status' => Proyek::STATUS,
            'unit' => \App\Models\Unit::query()->orderBy('nama')->get(),
            'infaqBarang' => \App\Models\InfaqBarang::query()->withSum('penggunaan', 'jumlah')
                ->where(fn ($q) => $q->where('proyek_id', $proyek->id)->orWhereHas('penggunaan', fn ($w) => $w->where('proyek_id', $proyek->id)))
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'barangDipakai' => \App\Models\InfaqBarangPenggunaan::query()->where('proyek_id', $proyek->id)->selectRaw('infaq_barang_id, SUM(jumlah) as total')
                ->groupBy('infaq_barang_id')->pluck('total', 'infaq_barang_id')->all(),
            'bisaUbah' => (bool) request()->user()?->hasAnyRole(['ketua', 'bendahara']),
            'bisaCatat' => (bool) request()->user()?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']),
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    /** Laporan satu proyek sebagai PDF yang bisa diunduh dan dibagikan terpisah dari menu. */
    public function laporanPdf(Proyek $proyek, LaporanPdfService $pdf): Response
    {
        $realisasi = $this->realisasi()[$proyek->id] ?? ['masuk' => 0, 'keluar' => 0];

        $isi = $pdf->render('laporan.proyek', [
            'proyek' => $proyek,
            'namaLembaga' => (string) tenant()?->nama,
            'dicetak' => now()->translatedFormat('d F Y H:i'),
            'tipe' => Proyek::TIPE[$proyek->tipe] ?? $proyek->tipe,
            'status' => Proyek::STATUS[$proyek->status] ?? $proyek->status,
            'masuk' => $realisasi['masuk'] ?? 0,
            'keluar' => $realisasi['keluar'] ?? 0,
            'persen' => $proyek->anggaran > 0 ? min(100, (int) round(($realisasi['masuk'] ?? 0) / $proyek->anggaran * 100)) : null,
            'pos' => $this->rincianPos($proyek),
            'transaksi' => TransaksiKas::query()->with('akun')->where('proyek_id', $proyek->id)
                ->orderBy('tanggal')->orderBy('id')->get(),
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ]);

        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="proyek-'.$proyek->id.'-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    public function ubah(Request $request, Proyek $proyek): RedirectResponse
    {
        $proyek->update($this->validasi($request) + ['status' => $request->input('status', $proyek->status)]);

        return back()->with('ok', 'Proyek diperbarui.');
    }

    /** Catat kas masuk atau keluar langsung dari halaman proyek. Masuk ke buku kas dengan proyek ini. */
    public function tambahTransaksi(Request $request, Proyek $proyek, KasService $kas): RedirectResponse
    {
        if ($proyek->status === 'ditutup') {
            return back()->withErrors(['jumlah' => 'Proyek ini sudah ditutup.']);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'uraian' => ['required', 'string', 'max:255'],
            'pos_id' => ['nullable', Rule::exists('pos_anggaran', 'id')->where('proyek_id', $proyek->id)],
        ]);

        $kas->catat($data + ['kategori_id' => null, 'proyek_id' => $proyek->id], $request->user()?->id);

        return back()->with('ok', 'Transaksi proyek dicatat.');
    }

    public function simpanPos(Request $request, Proyek $proyek): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('pos_anggaran', 'nama')->where('proyek_id', $proyek->id)],
            'anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $proyek->pos()->create($data);

        return back()->with('ok', 'Pos '.$data['nama'].' ditambahkan.');
    }

    public function ubahPos(Request $request, PosAnggaran $pos): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('pos_anggaran', 'nama')->where('proyek_id', $pos->proyek_id)->ignore($pos->id)],
            'anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $pos->update($data);

        return back()->with('ok', 'Pos diperbarui.');
    }

    public function hapusPos(PosAnggaran $pos): RedirectResponse
    {
        if ($pos->transaksi()->exists()) {
            return back()->withErrors(['pos' => 'Pos '.$pos->nama.' sudah punya transaksi. Ubah namanya atau biarkan saja.']);
        }

        $pos->delete();

        return back()->with('ok', 'Pos dihapus.');
    }

    /** Anggaran dan realisasi per pos. @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    private function rincianPos(Proyek $proyek): \Illuminate\Support\Collection
    {
        $realisasi = TransaksiKas::query()
            ->where('proyek_id', $proyek->id)->whereNotNull('pos_id')
            ->get(['pos_id', 'jenis', 'jumlah'])
            ->groupBy('pos_id');

        return $proyek->pos()->get()->map(function (PosAnggaran $ps) use ($realisasi) {
            $grup = $realisasi->get($ps->id, collect());
            $keluar = (int) $grup->where('jenis', 'keluar')->sum('jumlah');
            $masuk = (int) $grup->where('jenis', 'masuk')->sum('jumlah');

            return [
                'pos' => $ps,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'sisa' => $ps->anggaran - $keluar,
                'persen' => $ps->anggaran > 0 ? min(100, (int) round($keluar / $ps->anggaran * 100)) : 0,
            ];
        });
    }

    /** @return array<int, array{masuk: int, keluar: int}> */
    private function realisasi(): array
    {
        $hasil = [];
        foreach (TransaksiKas::query()->whereNotNull('proyek_id')->get(['proyek_id', 'jenis', 'jumlah']) as $t) {
            $hasil[$t->proyek_id][$t->jenis] = ($hasil[$t->proyek_id][$t->jenis] ?? 0) + $t->jumlah;
        }

        return $hasil;
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'unit_id' => ['nullable', Rule::exists('unit', 'id')],
            'tipe' => ['required', Rule::in(array_keys(Proyek::TIPE))],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
        ]);
    }
}
