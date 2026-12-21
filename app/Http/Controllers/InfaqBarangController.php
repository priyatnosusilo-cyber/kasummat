<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SimpanBerkas;
use App\Models\InfaqBarang;
use App\Models\InfaqBarangPenggunaan;
use App\Models\Jamaah;
use App\Models\Proyek;
use App\Services\InfaqBarangNotaService;
use App\Services\InfaqBarangService;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Infaq barang (modul B2): barang yang disumbangkan, rencana alokasinya, dan catatan penggunaannya. */
class InfaqBarangController extends Controller
{
    public function __construct(private readonly InfaqBarangService $layanan)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, InfaqBarang::STATUS) ? $status : null;

        $semua = InfaqBarang::query()->withSum('penggunaan', 'jumlah')->orderByDesc('tanggal')->orderByDesc('id')->get();
        $daftar = $status === null ? $semua : $semua->filter(fn (InfaqBarang $i) => $i->status() === $status)->values();

        return view('infaq-barang.index', [
            'daftar' => $daftar,
            'status' => $status,
            'jumlahPerStatus' => $semua->countBy(fn (InfaqBarang $i) => $i->status())->all(),
            'totalNilai' => (int) $semua->sum('perkiraan_nilai'),
            'total' => $semua->count(),
            'jamaah' => Jamaah::query()->where('aktif', true)->orderBy('nama')->get(),
            'proyekAktif' => $this->proyekAktif(),
            'bisaCatat' => $this->bisaCatat($request),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['foto_path'] = ($foto = $request->file('foto')) ? SimpanBerkas::simpan($foto, 'infaq-barang') : null;
        unset($data['foto']);

        $infaq = $this->layanan->catat($this->donatur($data), $request->user()?->id);

        return redirect()->route('infaq-barang.lihat', $infaq)->with('ok', 'Infaq barang '.$infaq->nama_barang.' dicatat.');
    }

    public function lihat(Request $request, InfaqBarang $infaq): View
    {
        $infaq->load(['penggunaan.proyek', 'jamaah', 'proyek', 'pembuat']);

        return view('infaq-barang.lihat', [
            'infaq' => $infaq,
            'terpakai' => $infaq->terpakai(),
            'proyek' => $this->proyekAktif(),
            'bisaCatat' => $this->bisaCatat($request),
            'bisaHapus' => $this->bisaHapus($request),
        ]);
    }

    public function ubahForm(InfaqBarang $infaq): View
    {
        return view('infaq-barang.ubah', [
            'infaq' => $infaq,
            'jamaah' => Jamaah::query()->where('aktif', true)->orderBy('nama')->get(),
            'proyekAktif' => $this->proyekAktif($infaq->proyek_id),
        ]);
    }

    /** Nota (bukti terima) infaq barang: nama penerima dari pengurus dan pengguna yang mencatat. */
    public function nota(InfaqBarang $infaq, InfaqBarangNotaService $nota): Response
    {
        $infaq->load(['proyek', 'pembuat']);
        $tenant = tenant();

        return response($nota->pdf($infaq, (string) $tenant?->nama, $tenant?->alamat), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$infaq->nomor().'.pdf"',
        ]);
    }

    public function ubah(Request $request, InfaqBarang $infaq): RedirectResponse
    {
        $data = $this->validasi($request);
        if (($foto = $request->file('foto')) && ($fotoBaru = SimpanBerkas::simpan($foto, 'infaq-barang'))) {
            if ($infaq->foto_path) {
                Storage::disk('local')->delete($infaq->foto_path);
            }
            $data['foto_path'] = $fotoBaru;
        }
        unset($data['foto']);

        $this->layanan->ubah($infaq, $this->donatur($data), $request->user()?->id);

        return redirect()->route('infaq-barang.lihat', $infaq)->with('ok', 'Data infaq barang diubah.');
    }

    public function catatPenggunaan(Request $request, InfaqBarang $infaq): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:'.$infaq->tanggal->toDateString(), 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'alokasi' => ['required', 'string', 'max:200'],
            'proyek_id' => ['nullable', Rule::exists('proyek', 'id')],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal.after_or_equal' => 'Tanggal penggunaan tidak boleh sebelum tanggal barang diterima.',
            'tanggal.before_or_equal' => 'Tanggal penggunaan tidak boleh di masa depan.',
            'alokasi.required' => 'Tulis barang ini dipakai atau disalurkan untuk apa.',
        ]);

        $this->layanan->catatPenggunaan($infaq, $data, $request->user()?->id);

        return redirect()->route('infaq-barang.lihat', $infaq)->with('ok', 'Penggunaan '.$data['jumlah'].' '.$infaq->satuan.' dicatat.');
    }

    public function hapusPenggunaan(Request $request, InfaqBarangPenggunaan $catatan): RedirectResponse
    {
        $infaq = $catatan->infaq;
        $this->layanan->hapusPenggunaan($catatan, $request->user()?->id);

        return redirect()->route('infaq-barang.lihat', $infaq)->with('ok', 'Catatan penggunaan dihapus.');
    }

    public function foto(InfaqBarang $infaq): StreamedResponse
    {
        abort_unless($infaq->foto_path && Storage::disk('local')->exists($infaq->foto_path), 404);

        return Storage::disk('local')->response($infaq->foto_path);
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jamaah_id' => ['nullable', Rule::exists('jamaah', 'id')],
            'donatur' => ['nullable', 'string', 'max:120'],
            'anonim' => ['nullable', 'boolean'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'satuan' => ['required', 'string', 'max:30'],
            'perkiraan_nilai' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'peruntukan' => ['nullable', 'string', 'max:255'],
            'penerima' => ['nullable', 'string', 'max:120'],
            'proyek_id' => ['nullable', Rule::exists('proyek', 'id')],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'jumlah.min' => 'Jumlah barang minimal 1. Untuk takaran kecil, pakai satuan yang lebih kecil (mis. gram).',
        ]);

        $data['anonim'] = (bool) ($data['anonim'] ?? false);
        // Penerima = pengurus yang menerima barang; bila dikosongkan, pakai nama pengguna yang mencatat.
        $data['penerima'] = trim((string) ($data['penerima'] ?? '')) !== '' ? trim((string) $data['penerima']) : $request->user()?->name;
        $data['proyek_id'] = empty($data['proyek_id']) ? null : (int) $data['proyek_id'];

        return $data;
    }

    /**
     * Donatur: pilihan dari Data jamaah (nama ikut tersimpan), atau diketik langsung. Boleh kosong bila atas nama Hamba Allah.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function donatur(array $data): array
    {
        if (! empty($data['jamaah_id'])) {
            $data['donatur'] = Jamaah::query()->whereKey($data['jamaah_id'])->value('nama');
        }

        if (! $data['anonim'] && empty($data['donatur'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'donatur' => 'Pilih jamaah atau tulis nama donatur. Bila tidak ingin dicantumkan, centang "Atas nama Hamba Allah".',
            ]);
        }

        $data['perkiraan_nilai'] = isset($data['perkiraan_nilai']) && $data['perkiraan_nilai'] !== '' ? (int) $data['perkiraan_nilai'] : null;

        return $data;
    }

    /** Proyek yang masih berjalan, ditambah proyek yang sudah terpilih (agar tetap tampil walau sudah ditutup). */
    private function proyekAktif(?int $termasuk = null)
    {
        return Proyek::query()->where(fn ($q) => $q->where('status', '!=', 'ditutup')->when($termasuk, fn ($w) => $w->orWhere('id', $termasuk)))
            ->orderBy('nama')->get();
    }

    private function bisaCatat(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']);
    }

    private function bisaHapus(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara']);
    }
}
