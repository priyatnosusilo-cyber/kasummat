<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SimpanBerkas;
use App\Models\Aset;
use App\Models\AsetBerkas;
use App\Models\AuditLog;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Daftar aset lembaga. Seluruhnya di balik login: surat-suratnya tidak pernah tampil di halaman publik. */
class AsetController extends Controller
{
    public function index(Request $request): View
    {
        $jenis = (string) $request->query('jenis', '');
        $cari = trim((string) $request->query('cari', ''));

        $aset = Aset::query()->with('unit')
            ->when(isset(Aset::JENIS[$jenis]), fn ($q) => $q->where('jenis', $jenis))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', '%'.addcslashes($cari, '%_\\').'%')
                ->orWhere('surat_nomor', 'like', '%'.addcslashes($cari, '%_\\').'%')))
            ->orderBy('nama')->get();

        return view('aset.index', ['aset' => $aset, 'jenis' => $jenis, 'cari' => $cari, 'bisaUbah' => $this->bisaUbah($request)]);
    }

    public function tambah(): View
    {
        return $this->formulir(new Aset(['jenis' => 'perlengkapan', 'kondisi' => 'baik']), route('aset.simpan'), 'POST', 'Tambah aset');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $aset = Aset::create($this->validasi($request) + ['dibuat_oleh' => $request->user()?->id]);
        AuditLog::catat($request->user()?->id, 'tambah', 'aset', $aset->id, ['nama' => $aset->nama]);

        return redirect()->route('aset.lihat', $aset)->with('ok', 'Aset disimpan. Tambahkan foto dan dokumennya di bawah.');
    }

    public function lihat(Request $request, Aset $aset): View
    {
        $berkas = $aset->berkas()->orderBy('id')->get();

        return view('aset.lihat', [
            'aset' => $aset->load('unit'),
            'foto' => $berkas->where('tipe', 'foto')->values(),
            'dokumen' => $berkas->where('tipe', 'dokumen')->values(),
            'bisaUbah' => $this->bisaUbah($request),
            'bisaHapus' => (bool) $request->user()?->hasRole('ketua'),
        ]);
    }

    public function ubahForm(Aset $aset): View
    {
        return $this->formulir($aset, route('aset.perbarui', $aset), 'PUT', 'Ubah aset');
    }

    public function perbarui(Request $request, Aset $aset): RedirectResponse
    {
        $aset->update($this->validasi($request));
        AuditLog::catat($request->user()?->id, 'ubah', 'aset', $aset->id, ['nama' => $aset->nama]);

        return redirect()->route('aset.lihat', $aset)->with('ok', 'Data aset diubah.');
    }

    public function hapus(Request $request, Aset $aset): RedirectResponse
    {
        Storage::disk('local')->delete($aset->berkas()->pluck('path')->all());
        AuditLog::catat($request->user()?->id, 'hapus', 'aset', $aset->id, ['nama' => $aset->nama, 'surat_nomor' => $aset->surat_nomor]);
        $aset->delete();

        return redirect()->route('aset.daftar')->with('ok', 'Aset dihapus.');
    }

    public function unggah(Request $request, Aset $aset): RedirectResponse
    {
        $request->validate([
            'foto' => ['nullable', 'array', 'max:10'],
            'foto.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'dokumen' => ['nullable', 'array', 'max:10'],
            'dokumen.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'foto.*.mimes' => 'Foto harus JPG atau PNG.',
            'foto.*.max' => 'Setiap foto maksimal 5 MB.',
            'dokumen.*.mimes' => 'Dokumen harus PDF, JPG, atau PNG.',
            'dokumen.*.max' => 'Setiap dokumen maksimal 5 MB.',
        ]);

        $jumlah = 0;
        foreach (['foto', 'dokumen'] as $tipe) {
            foreach ((array) $request->file($tipe) as $berkas) {
                $aset->berkas()->create([
                    'tipe' => $tipe,
                    'nama' => Str::limit($berkas->getClientOriginalName(), 190, ''),
                    'ukuran' => $berkas->getSize(),
                    'path' => SimpanBerkas::simpan($berkas, 'aset/'.$aset->id),
                ]);
                $jumlah++;
            }
        }

        if ($jumlah === 0) {
            return back()->withErrors(['foto' => 'Pilih foto atau dokumen dulu.']);
        }
        AuditLog::catat($request->user()?->id, 'unggah', 'aset', $aset->id, ['berkas' => $jumlah]);

        return back()->with('ok', $jumlah.' berkas diunggah.');
    }

    public function berkas(Aset $aset, AsetBerkas $berkas): StreamedResponse
    {
        abort_unless((int) $berkas->aset_id === (int) $aset->id && Storage::disk('local')->exists($berkas->path), 404);

        return Storage::disk('local')->response($berkas->path, Str::ascii($berkas->nama), ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function hapusBerkas(Request $request, Aset $aset, AsetBerkas $berkas): RedirectResponse
    {
        abort_unless((int) $berkas->aset_id === (int) $aset->id, 404);
        Storage::disk('local')->delete($berkas->path);
        AuditLog::catat($request->user()?->id, 'hapus_berkas', 'aset', $aset->id, ['nama' => $berkas->nama]);
        $berkas->delete();

        return back()->with('ok', 'Berkas dihapus.');
    }

    public function ekspor(): StreamedResponse
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Aset');
        $baris = [['Nomor', 'Nama', 'Jenis', 'Pos', 'Kondisi', 'Penanggung jawab', 'Asal', 'Pemberi', 'Tanggal perolehan', 'Nilai', 'Jenis surat', 'Nomor surat', 'Tanggal surat', 'Alamat', 'Lokasi', 'Catatan']];
        foreach (Aset::query()->with('unit')->orderBy('nama')->get() as $a) {
            $baris[] = [
                $a->nomor(), $a->nama, Aset::JENIS[$a->jenis] ?? $a->jenis, $a->unit?->nama ?? 'Umum', Aset::KONDISI[$a->kondisi] ?? $a->kondisi,
                $a->penanggung_jawab, Aset::ASAL[$a->asal] ?? '', $a->pemberi, $a->tanggal_perolehan?->format('d/m/Y'), $a->nilai,
                $a->surat_jenis, $a->surat_nomor, $a->surat_tanggal?->format('d/m/Y'), $a->alamat, $a->lokasi, $a->catatan,
            ];
        }
        // Teks ditulis sebagai teks, supaya isian yang diawali "=" tidak dijalankan sebagai rumus.
        foreach ($baris as $r => $isi) {
            foreach ($isi as $k => $nilai) {
                $sel = Coordinate::stringFromColumnIndex($k + 1).($r + 1);
                is_int($nilai) ? $lembar->setCellValue($sel, $nilai) : $lembar->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
            }
        }

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'), 'daftar-aset-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function formulir(Aset $aset, string $aksi, string $metode, string $judul): View
    {
        return view('aset.form', ['aset' => $aset, 'aksi' => $aksi, 'metode' => $metode, 'judul' => $judul, 'unit' => Unit::query()->orderBy('nama')->get()]);
    }

    private function bisaUbah(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'sekretaris']);
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(Aset::JENIS))],
            'unit_id' => ['nullable', Rule::exists('unit', 'id')],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'asal' => ['nullable', Rule::in(array_keys(Aset::ASAL))],
            'pemberi' => ['nullable', 'string', 'max:150'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'nilai' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'surat_jenis' => ['nullable', 'string', 'max:80'],
            'surat_nomor' => ['nullable', 'string', 'max:120'],
            'surat_tanggal' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:255'],
            // Tautan hanya boleh https, supaya tidak bisa disisipi skema lain.
            'lokasi' => ['nullable', 'string', 'max:500', 'not_regex:/^\s*(?!https:\/\/)[a-z][a-z0-9+.-]*:/i'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], ['lokasi.not_regex' => 'Tautan lokasi harus diawali https://']);
    }
}
