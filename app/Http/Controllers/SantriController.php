<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SimpanBerkas;
use App\Models\KelasSantri;
use App\Models\Santri;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Data santri (peserta didik TPQ): biodata, kelas, dan kontak wali. Foto tersimpan privat.
 * Lihat dibatasi tab "santri"; ubah dibatasi ketua dan sekretaris.
 */
class SantriController extends Controller
{
    private const FOTO_DIR = 'foto-santri';

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $kelasDipilih = $request->query('kelas');

        $daftar = Santri::query()
            ->with('kelas')
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', '%'.$cari.'%'))
            ->when(is_numeric($kelasDipilih), fn ($q) => $q->where('kelas_id', (int) $kelasDipilih))
            ->orderBy('nama')
            ->get();

        return view('santri.index', [
            'daftar' => $daftar,
            'kelas' => KelasSantri::query()->withCount('santri')->orderBy('urutan')->orderBy('nama')->get(),
            'cari' => $cari,
            'kelasDipilih' => $kelasDipilih,
            'bisaUbah' => (bool) $request->user()?->hasAnyRole(['ketua', 'sekretaris']),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan());
        $data['foto_path'] = $this->simpanFoto($request);
        unset($data['foto']);

        $santri = Santri::create($data + ['aktif' => true]);

        return redirect()->route('santri.daftar')->with('ok', 'Santri '.$santri->nama.' ditambahkan.');
    }

    public function ubahForm(Santri $santri): View
    {
        return view('santri.ubah', [
            'santri' => $santri,
            'kelas' => KelasSantri::query()->orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function perbarui(Request $request, Santri $santri): RedirectResponse
    {
        $data = $request->validate($this->aturan());

        if ($fotoBaru = $this->simpanFoto($request)) {
            if ($santri->foto_path) {
                Storage::disk('local')->delete($santri->foto_path);
            }
            $data['foto_path'] = $fotoBaru;
        }
        unset($data['foto']);

        $santri->update($data);

        return redirect()->route('santri.daftar')->with('ok', 'Data '.$santri->nama.' diperbarui.');
    }

    /** Menonaktifkan atau mengaktifkan kembali santri. Data tidak dihapus, supaya riwayat tetap ada. */
    public function status(Santri $santri): RedirectResponse
    {
        $santri->update(['aktif' => ! $santri->aktif]);

        return back()->with('ok', $santri->aktif ? $santri->nama.' diaktifkan kembali.' : $santri->nama.' dinonaktifkan.');
    }

    public function foto(Santri $santri): StreamedResponse|Response
    {
        abort_unless($santri->foto_path && Storage::disk('local')->exists($santri->foto_path), 404);

        return Storage::disk('local')->response($santri->foto_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function simpanKelas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', Rule::unique('kelas_santri', 'nama')],
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        KelasSantri::create($data);

        return back()->with('ok', 'Kelas '.$data['nama'].' ditambahkan.');
    }

    public function perbaruiKelas(Request $request, KelasSantri $kelas): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', Rule::unique('kelas_santri', 'nama')->ignore($kelas->id)],
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $kelas->update($data);

        return back()->with('ok', 'Kelas '.$kelas->nama.' diperbarui.');
    }

    /** Kelas yang masih dipakai santri tidak boleh dihapus; pindahkan santrinya dulu. */
    public function hapusKelas(KelasSantri $kelas): RedirectResponse
    {
        $jumlah = $kelas->santri()->count();
        if ($jumlah > 0) {
            return back()->withErrors(['kelas' => 'Kelas '.$kelas->nama.' masih dipakai '.$jumlah.' santri. Pindahkan santrinya ke kelas lain dulu.']);
        }

        $nama = $kelas->nama;
        $kelas->delete();

        return back()->with('ok', 'Kelas '.$nama.' dihapus.');
    }

    /** @return array<string, array<int, mixed>> */
    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'kelas_id' => ['nullable', Rule::exists('kelas_santri', 'id')],
            'nama_wali' => ['required', 'string', 'max:120'],
            'telp_wali' => ['nullable', 'string', 'max:30'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    private function simpanFoto(Request $request): ?string
    {
        return ($foto = $request->file('foto')) ? SimpanBerkas::simpan($foto, self::FOTO_DIR) : null;
    }
}
