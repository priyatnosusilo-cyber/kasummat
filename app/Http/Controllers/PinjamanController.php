<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AkunKas;
use App\Models\Pinjaman;
use App\Models\PinjamanBayar;
use App\Models\Unit;
use App\Services\PinjamanService;
use App\Support\ArusPinjaman;
use App\Support\Rupiah;
use App\Support\SimpanBerkas;
use App\Models\AuditLog;
use App\Services\LaporanPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PinjamanController extends Controller
{
    public function __construct(private readonly PinjamanService $pinjaman)
    {
    }

    public function index(): View
    {
        $semua = Pinjaman::query()->with(['bayar.akun', 'akun', 'unit', 'alokasi.keProyek'])->orderByDesc('tanggal')->orderByDesc('id')->get();

        return view('kas.pinjaman', [
            // Yang belum lunas di atas.
            'daftar' => $semua->sortBy(fn (Pinjaman $p) => $p->sisa() === 0 ? 1 : 0)->values(),
            'sisa' => ArusPinjaman::sisa(),
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
            'unit' => Unit::query()->where('aktif', true)->orderBy('nama')->get(),
            'proyek' => \App\Models\Proyek::query()->where('status', '!=', 'ditutup')->orderBy('nama')->get(),
            'bisaIkhlas' => (bool) request()->user()?->hasRole('ketua'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Pinjaman::JENIS))],
            'nama' => ['required', 'string', 'max:120'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'unit_id' => ['nullable', Rule::exists('unit', 'id')->where('aktif', true)],
            'catatan' => ['nullable', 'string', 'max:500'],
            'rencana_selesai' => ['nullable', 'date', 'after:tanggal'],
            'cicilan_bulanan' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
            'akad' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'alokasi_proyek_id' => ['nullable', Rule::exists('proyek', 'id')->where(fn ($q) => $q->where('status', '!=', 'ditutup'))],
            'alokasi_jumlah' => ['nullable', 'required_with:alokasi_proyek_id', 'integer', 'min:1', 'max:999999999999'],
        ]);

        $pinjaman = $this->pinjaman->catat([
            'jenis' => $data['jenis'],
            'nama' => $data['nama'],
            'tanggal' => $data['tanggal'],
            'jumlah' => (int) $data['jumlah'],
            'akun_id' => (int) $data['akun_id'],
            'unit_id' => ($data['unit_id'] ?? null) ? (int) $data['unit_id'] : null,
            'catatan' => $data['catatan'] ?? null,
            'rencana_selesai' => $data['rencana_selesai'] ?? null,
            'cicilan_bulanan' => isset($data['cicilan_bulanan']) ? (int) $data['cicilan_bulanan'] : null,
            'akad_path' => ($akad = $request->file('akad')) ? SimpanBerkas::simpan($akad, 'akad-pinjaman') : null,
            'alokasi_proyek_id' => ($data['alokasi_proyek_id'] ?? null) ? (int) $data['alokasi_proyek_id'] : null,
            'alokasi_jumlah' => ($data['alokasi_jumlah'] ?? null) ? (int) $data['alokasi_jumlah'] : null,
        ], $request->user()?->id);

        return redirect()->route('kas.pinjaman')->with('ok', 'Pinjaman '.$pinjaman->nama.' '.Rupiah::format($pinjaman->jumlah).' dicatat.');
    }

    /** Catatan, rencana pengembalian, dan berkas akad boleh dilengkapi kapan saja karena tidak mengubah uang. */
    public function catatan(Request $request, Pinjaman $pinjaman): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
            'rencana_selesai' => ['nullable', 'date', 'after:'.$pinjaman->tanggal->toDateString()],
            'cicilan_bulanan' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
            'akad' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $ubah = [
            'catatan' => $data['catatan'] ?? null,
            'rencana_selesai' => $data['rencana_selesai'] ?? null,
            'cicilan_bulanan' => isset($data['cicilan_bulanan']) ? (int) $data['cicilan_bulanan'] : null,
        ];
        if ($akad = $request->file('akad')) {
            $ubah['akad_path'] = SimpanBerkas::simpan($akad, 'akad-pinjaman');
        }
        $pinjaman->update($ubah);
        AuditLog::catat($request->user()?->id, 'ubah_keterangan', 'pinjaman', $pinjaman->id, $ubah);

        return redirect()->route('kas.pinjaman')->with('ok', 'Keterangan '.$pinjaman->nama.' disimpan.');
    }

    /** Pemberi talangan mengikhlaskan sebagian atau seluruh sisa utang (khusus ketua). */
    public function ikhlaskan(Request $request, Pinjaman $pinjaman): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'tanggal' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$pinjaman->tanggal->toDateString()],
            'catatan' => ['required', 'string', 'min:5', 'max:500'],
        ], ['catatan.required' => 'Tulis dasar pengikhlasan, mis. surat pernyataan tanggal sekian.']);

        $this->pinjaman->ikhlaskan($pinjaman, (int) $data['jumlah'], $data['tanggal'], $data['catatan'], $request->user()?->id);

        return redirect()->route('kas.pinjaman')->with('ok', Rupiah::format((int) $data['jumlah']).' utang kepada '.$pinjaman->nama.' dicatat diikhlaskan.');
    }

    /** Kartu utang/piutang satu orang sebagai PDF, dengan kolom tanda tangan kedua pihak. */
    public function kartu(Pinjaman $pinjaman, LaporanPdfService $pdf): Response
    {
        $pinjaman->load(['bayar.akun', 'akun', 'unit', 'alokasi.keProyek']);

        $isi = $pdf->render('laporan.kartu-pinjaman', [
            'p' => $pinjaman,
            'namaLembaga' => (string) tenant()?->nama,
            'dicetak' => now()->translatedFormat('d F Y H:i'),
            'dicetakKaki' => 'Dicetak '.now()->translatedFormat('d F Y H:i').' oleh '.request()->user()?->name,
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ]);

        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="kartu-pinjaman-'.$pinjaman->id.'-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    public function akad(Pinjaman $pinjaman): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($pinjaman->akad_path && Storage::disk('local')->exists($pinjaman->akad_path), 404);

        return Storage::disk('local')->response($pinjaman->akad_path);
    }

    public function bayar(Request $request, Pinjaman $pinjaman): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$pinjaman->tanggal->toDateString()],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->pinjaman->bayar($pinjaman, [
            'tanggal' => $data['tanggal'],
            'jumlah' => (int) $data['jumlah'],
            'akun_id' => (int) $data['akun_id'],
            'catatan' => $data['catatan'] ?? null,
        ], $request->user()?->id);

        return redirect()->route('kas.pinjaman')->with('ok', 'Pembayaran '.Rupiah::format((int) $data['jumlah']).' dicatat.');
    }

    public function hapus(Request $request, Pinjaman $pinjaman): RedirectResponse
    {
        $this->pinjaman->hapus($pinjaman, $request->user()?->id);

        return redirect()->route('kas.pinjaman')->with('ok', 'Pinjaman dihapus.');
    }

    public function hapusBayar(Request $request, PinjamanBayar $bayar): RedirectResponse
    {
        $this->pinjaman->hapusBayar($bayar, $request->user()?->id);

        return redirect()->route('kas.pinjaman')->with('ok', 'Pembayaran dihapus.');
    }
}
