<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\Unit;
use App\Services\EksporSemuaService;
use App\Support\AturanHierarki;
use App\Support\HalamanPublik;
use App\Support\Lembaga;
use App\Support\LogoLembaga;
use App\Support\PengaturanLembaga;
use App\Support\SubLembaga;
use App\Support\TemaWarna;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pengaturan lembaga untuk ketua: unduh semua data, dan ajukan hapus lembaga dengan masa tenggang 30 hari. */
class LembagaController extends Controller
{
    public const MASA_TENGGANG_HARI = 30;

    public function pengaturan(): View
    {
        $lembaga = tenant();

        return view('lembaga.pengaturan', [
            'lembaga' => $lembaga,
            'indukPilihan' => Tenant::query()
                ->whereKeyNot($lembaga->getTenantKey())
                ->where(fn ($q) => $q->whereIn('tipe', ['yayasan', 'pcm', 'prm'])->orWhere('id', $lembaga->parent_id))
                ->orderBy('nama')
                ->get(['id', 'nama', 'tipe']),
            'dihapusPada' => $lembaga?->dihapus_pada,
            'adaLogo' => LogoLembaga::ada(),
            'levelLaporan' => PengaturanLembaga::laporanJamaah(),
            'bagianPublik' => HalamanPublik::BAGIAN,
            'publikAktif' => collect(array_keys(HalamanPublik::BAGIAN))->filter(fn (string $k) => HalamanPublik::aktif($k))->values()->all(),
            'publikTersedia' => collect(array_keys(HalamanPublik::BAGIAN))->mapWithKeys(fn (string $k) => [$k => HalamanPublik::tersedia($k)])->all(),
            'publikDepan' => HalamanPublik::halamanDepan(),
            'publikSantriKelas' => HalamanPublik::santriPerKelas(),
            'daftarProyek' => \App\Models\Proyek::query()->orderBy('nama')->get(['id', 'nama', 'status', 'tampil_publik']),
            'daftarUnit' => \App\Models\Unit::query()->orderBy('nama')->get(),
            'kegiatanUnit' => collect(SubLembaga::KEGIATAN)->filter(fn (array $k) => (bool) $lembaga?->punyaModul($k[1]))->all(),
            'unitKegiatan' => collect(array_keys(SubLembaga::KEGIATAN))->mapWithKeys(fn (string $k) => [$k => SubLembaga::untuk($k)?->id])->all(),
        ]);
    }

    /**
     * Memperbaiki data yang diisi saat pendaftaran. Alamat web (kode lembaga) tidak ikut diubah karena
     * dipakai pada link yang sudah dibagikan dan sebagai penanda database lembaga.
     */
    public function simpanData(Request $request): RedirectResponse
    {
        $lembaga = tenant();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(array_keys(Lembaga::TIPE))],
            'induk_id' => ['nullable', 'string', 'max:63'],
            'ormas' => ['nullable', Rule::in(array_keys(Lembaga::ORMAS))],
            'sistem_hijriah' => ['required', Rule::in(array_keys(Lembaga::HIJRIAH))],
            'alamat' => ['nullable', 'string', 'max:255'],
            'lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'bujur' => ['nullable', 'numeric', 'between:-180,180'],
            'penyalur' => ['nullable', 'string', 'max:120'],
            'nomor_mandat' => ['nullable', 'string', 'max:60'],
        ]);

        // Daftar lembaga ada di database pusat, jadi calon induk diperiksa lewat model Tenant.
        $induk = ($data['induk_id'] ?? null) ?: null;
        if ($induk !== null && (! Tenant::query()->whereKey($induk)->exists()
            || AturanHierarki::membentukLingkaran((string) $lembaga->getTenantKey(), $induk))) {
            return back()->withInput()->withErrors(['induk_id' => 'Induk lembaga tidak bisa dipakai.']);
        }

        unset($data['induk_id']);
        $baru = array_merge($data, [
            'parent_id' => $induk,
            'penyalur' => ($data['penyalur'] ?? null) ?: Lembaga::PENYALUR_BAWAAN,
        ]);
        $lembaga->fill($baru);
        $berubah = array_keys($lembaga->getDirty());
        $lembaga->save();

        if ($berubah !== []) {
            AuditLog::catat($request->user()?->id, 'ubah_data_lembaga', 'lembaga', 0, ['kolom' => $berubah]);
        }

        return back()->with('ok', 'Data lembaga disimpan.');
    }

    public function simpanWarna(Request $request): RedirectResponse
    {
        $data = $request->validate(['warna' => ['required', Rule::in(array_keys(TemaWarna::PILIHAN))]]);
        PengaturanLembaga::set(TemaWarna::KUNCI, $data['warna']);

        return back()->with('ok', 'Warna tampilan diganti ke '.TemaWarna::PILIHAN[$data['warna']][0].'.');
    }

    public function simpanUnit(Request $request): RedirectResponse
    {
        $data = $this->validasiUnit($request);
        Unit::create($data + ['aktif' => true]);

        return back()->with('ok', 'Sub lembaga '.$data['nama'].' ditambahkan.');
    }

    public function ubahUnit(Request $request, Unit $unit): RedirectResponse
    {
        $unit->update($this->validasiUnit($request, $unit) + ['aktif' => $request->boolean('aktif')]);

        return back()->with('ok', 'Sub lembaga disimpan.');
    }

    /** Unit yang sudah punya catatan kas, kuitansi, atau proyek hanya bisa dinonaktifkan agar riwayatnya tetap utuh. */
    public function hapusUnit(Unit $unit): RedirectResponse
    {
        if ($unit->terpakai()) {
            return back()->withErrors(['unit' => $unit->nama.' sudah dipakai di kas, kuitansi, atau proyek. Matikan centang Aktif, jangan dihapus.']);
        }

        $unit->delete();

        return back()->with('ok', 'Sub lembaga dihapus.');
    }

    /** Ketua memilih unit untuk tiap kegiatan (santri, jadwal, takmir, qurban, zakat). */
    public function simpanUnitKegiatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kegiatan' => ['nullable', 'array'],
            'kegiatan.*' => ['nullable', Rule::exists('unit', 'id')->where('aktif', true)],
        ]);

        SubLembaga::simpanPemetaan($data['kegiatan'] ?? []);

        return back()->with('ok', 'Nama sub lembaga per kegiatan disimpan.');
    }

    /** @return array{nama: string, jenis: string} */
    private function validasiUnit(Request $request, ?Unit $unit = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('unit', 'nama')->ignore($unit?->id)],
            'jenis' => ['required', Rule::in(array_keys(Unit::JENIS))],
        ]);
    }

    /** Ketua memilih bagian halaman depan publik yang ditampilkan, dan proyek mana yang boleh dilihat umum. */
    public function simpanHalamanPublik(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bagian' => ['nullable', 'array'],
            'bagian.*' => ['string', Rule::in(array_keys(HalamanPublik::BAGIAN))],
            'proyek' => ['nullable', 'array'],
            'proyek.*' => ['integer'],
        ]);

        HalamanPublik::simpan($data['bagian'] ?? [], $request->boolean('depan'), $request->boolean('santri_kelas'));

        $dipilih = array_map('intval', $data['proyek'] ?? []);
        \App\Models\Proyek::query()->update(['tampil_publik' => false]);
        if ($dipilih !== []) {
            \App\Models\Proyek::query()->whereIn('id', $dipilih)->update(['tampil_publik' => true]);
        }

        return back()->with('ok', 'Pengaturan halaman publik disimpan.');
    }

    /** Ketua memilih seberapa rinci laporan kas yang boleh dilihat jamaah tanpa login. */
    public function simpanLaporanJamaah(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(PengaturanLembaga::LAPORAN_JAMAAH_LEVEL)],
        ]);

        PengaturanLembaga::set('laporan_jamaah', $data['level']);

        return back()->with('ok', 'Pengaturan laporan untuk jamaah disimpan.');
    }

    /** Logo lembaga untuk ditampilkan di menu dan halaman masuk. Tidak perlu login. */
    public function logo(): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless(LogoLembaga::ada(), 404);

        return Storage::disk('local')->response(LogoLembaga::path(), null, ['Cache-Control' => 'public, max-age=3600']);
    }

    public function simpanLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        LogoLembaga::simpan($request->file('logo'));

        return back()->with('ok', 'Logo lembaga diperbarui.');
    }

    public function hapusLogo(): RedirectResponse
    {
        LogoLembaga::hapus();

        return back()->with('ok', 'Logo lembaga dihapus. Menu kembali memakai inisial.');
    }

    public function ekspor(EksporSemuaService $ekspor): BinaryFileResponse
    {
        $lembaga = tenant();
        $path = $ekspor->buat((string) $lembaga?->nama, $lembaga?->alamat);

        return response()->download($path, 'semua-data-'.$lembaga?->getTenantKey().'.zip')->deleteFileAfterSend(true);
    }

    public function ajukanHapus(Request $request): RedirectResponse
    {
        $lembaga = tenant();

        $request->validate([
            'konfirmasi' => ['required', 'string'],
        ]);

        if ($request->input('konfirmasi') !== $lembaga?->getTenantKey()) {
            throw ValidationException::withMessages([
                'konfirmasi' => 'Ketik kode lembaga ('.$lembaga?->getTenantKey().') untuk konfirmasi.',
            ]);
        }

        $tanggal = now()->addDays(self::MASA_TENGGANG_HARI);
        $lembaga->update(['dihapus_pada' => $tanggal]);

        return back()->with('ok', 'Lembaga dijadwalkan dihapus pada '.$tanggal->translatedFormat('d F Y').'. Pembatalan masih bisa dilakukan sampai tanggal itu.');
    }

    public function batalHapus(): RedirectResponse
    {
        tenant()->update(['dihapus_pada' => null]);

        return back()->with('ok', 'Penghapusan lembaga dibatalkan.');
    }
}
