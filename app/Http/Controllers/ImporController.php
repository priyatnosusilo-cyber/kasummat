<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\ImporExcelService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Impor data awal dari Excel: unduh templat, periksa berkas (pratinjau), lalu simpan. */
class ImporController extends Controller
{
    private const FOLDER = 'impor-sementara';

    public function __construct(private readonly ImporExcelService $impor)
    {
    }

    public function index(Request $request): View
    {
        $boleh = $this->jenisBoleh($request);
        abort_if($boleh === [], 403);

        $jumlah = [
            'jamaah' => fn () => \App\Models\Jamaah::query()->count(),
            'santri' => fn () => \App\Models\Santri::query()->count(),
            'qurban' => fn () => \App\Models\PenabungQurban::query()->count(),
            'petugas' => fn () => \App\Models\PetugasIbadah::query()->count(),
            'akun' => fn () => \App\Models\AkunKas::query()->count(),
        ];

        return view('impor.index', [
            'jenis' => collect($boleh)->mapWithKeys(fn (string $k) => [$k => ImporExcelService::JENIS[$k] + ['tercatat' => $jumlah[$k]()]])->all(),
        ]);
    }

    public function templat(Request $request, string $jenis): Response
    {
        $this->izin($request, $jenis);

        return response($this->impor->templat($jenis), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="templat-impor-'.$jenis.'.xlsx"',
        ]);
    }

    public function periksa(Request $request, string $jenis): View|RedirectResponse
    {
        $this->izin($request, $jenis);

        $request->validate(
            ['berkas' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:2048']],
            ['berkas.required' => 'Pilih berkas Excel terlebih dahulu.', 'berkas.mimes' => 'Berkas harus berformat .xlsx, .xls, atau .csv.', 'berkas.max' => 'Ukuran berkas maksimal 2 MB.'],
        );

        $this->bersihkanLama();

        $ekstensi = strtolower($request->file('berkas')->getClientOriginalExtension());
        $ekstensi = in_array($ekstensi, ['xlsx', 'xls'], true) ? $ekstensi : 'csv';
        $token = Str::lower(Str::random(40));
        $nama = $token.'.'.$ekstensi;
        Storage::disk('local')->putFileAs(self::FOLDER, $request->file('berkas'), $nama);

        try {
            $hasil = $this->impor->periksa(Storage::disk('local')->path(self::FOLDER.'/'.$nama), $jenis);
        } catch (\Throwable) {
            Storage::disk('local')->delete(self::FOLDER.'/'.$nama);

            return redirect()->route('impor')->withErrors(['berkas' => 'Berkas tidak bisa dibaca. Pastikan memakai templat dan tidak rusak atau diberi kata sandi.']);
        }

        if ($hasil['siap'] === []) {
            Storage::disk('local')->delete(self::FOLDER.'/'.$nama);
            $token = null;
        }

        return view('impor.pratinjau', [
            'def' => ImporExcelService::JENIS[$jenis],
            'jenis' => $jenis,
            'hasil' => $hasil,
            'token' => $token,
            'berkasAsal' => $request->file('berkas')->getClientOriginalName(),
        ]);
    }

    public function simpan(Request $request, string $jenis): RedirectResponse
    {
        $this->izin($request, $jenis);

        $data = $request->validate(['token' => ['required', 'regex:/^[a-z0-9]{40}$/']]);
        $path = collect(Storage::disk('local')->files(self::FOLDER))
            ->first(fn (string $f) => Str::startsWith(basename($f), $data['token'].'.'));
        if ($path === null) {
            return redirect()->route('impor')->withErrors(['berkas' => 'Berkas sementara sudah kedaluwarsa. Unggah ulang berkasnya.']);
        }

        $hasil = $this->impor->periksa(Storage::disk('local')->path($path), $jenis);
        $jumlah = $this->impor->simpan($hasil);
        Storage::disk('local')->delete($path);

        AuditLog::catat($request->user()?->id, 'impor', 'impor_'.$jenis, null, [
            'ditambah' => $jumlah, 'duplikat' => count($hasil['duplikat']), 'galat' => count($hasil['galat']),
        ]);

        $def = ImporExcelService::JENIS[$jenis];
        $pesan = $jumlah.' data '.mb_strtolower($def['label']).' berhasil diimpor.';
        if ($hasil['duplikat'] !== []) {
            $pesan .= ' '.count($hasil['duplikat']).' dilewati karena sudah ada.';
        }
        if ($hasil['galat'] !== []) {
            $pesan .= ' '.count($hasil['galat']).' baris diabaikan karena salah.';
        }

        return redirect()->route($def['tujuan'])->with('ok', $pesan);
    }

    /** Berkas sementara lebih dari sehari dihapus. */
    private function bersihkanLama(): void
    {
        foreach (Storage::disk('local')->files(self::FOLDER) as $berkas) {
            if (Storage::disk('local')->lastModified($berkas) < now()->subDay()->getTimestamp()) {
                Storage::disk('local')->delete($berkas);
            }
        }
    }

    /** Jenis data yang boleh diimpor pengguna ini: peran sesuai dan modulnya aktif. @return list<string> */
    private function jenisBoleh(Request $request): array
    {
        $pengguna = $request->user();

        return array_values(array_filter(
            array_keys(ImporExcelService::JENIS),
            function (string $kunci) use ($pengguna) {
                $def = ImporExcelService::JENIS[$kunci];

                return (bool) $pengguna?->hasAnyRole($def['peran'])
                    && ($def['modul'] === null || (bool) tenant()?->punyaModul($def['modul']));
            },
        ));
    }

    private function izin(Request $request, string $jenis): void
    {
        abort_unless(isset(ImporExcelService::JENIS[$jenis]), 404);
        abort_unless(in_array($jenis, $this->jenisBoleh($request), true), 403);
    }
}
