<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DaftarAkunRequest;
use App\Http\Requests\DaftarLembagaStepRequest;
use App\Http\Requests\DaftarModulRequest;
use App\Models\Tenant;
use App\Services\PendaftaranLembaga;
use App\Support\Modul;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

/**
 * Pendaftaran tiga langkah: akun, lembaga, lalu modul. Data tiap langkah disimpan di sesi
 * pusat dan baru dibuat menjadi lembaga setelah langkah terakhir.
 */
class PendaftaranController extends Controller
{
    private const SESI = 'pendaftaran';

    public function mulai(): RedirectResponse
    {
        return redirect()->route('daftar.akun');
    }

    public function akun(): View
    {
        return view('daftar.akun', ['d' => $this->data()]);
    }

    public function simpanAkun(DaftarAkunRequest $request): RedirectResponse
    {
        $v = $request->validated();

        // Kata sandi disimpan dalam bentuk hash, tidak pernah dalam bentuk teks biasa.
        $this->tulisSesi([
            'nama_pendaftar' => $v['nama_pendaftar'],
            'email' => $v['email'],
            'password' => Hash::make($v['password']),
        ]);

        return redirect()->route('daftar.lembaga');
    }

    public function lembaga(): View|RedirectResponse
    {
        if (! isset($this->data()['email'])) {
            return redirect()->route('daftar.akun');
        }

        return view('daftar.lembaga', [
            'd' => $this->data(),
            'indukPilihan' => Tenant::query()
                ->whereIn('tipe', ['yayasan', 'pcm', 'prm'])
                ->orderBy('nama')
                ->get(['id', 'nama', 'tipe']),
        ]);
    }

    public function simpanLembaga(DaftarLembagaStepRequest $request): RedirectResponse
    {
        if (! isset($this->data()['email'])) {
            return redirect()->route('daftar.akun');
        }

        $this->tulisSesi($request->validated());

        return redirect()->route('daftar.modul');
    }

    public function modul(): View|RedirectResponse
    {
        if (! isset($this->data()['kode'])) {
            return redirect()->route('daftar.lembaga');
        }

        return view('daftar.modul', [
            'd' => $this->data(),
            'modulPilihan' => Modul::dapatDiatur(),
            'modulBawaan' => Modul::bawaan(),
        ]);
    }

    public function simpan(DaftarModulRequest $request, PendaftaranLembaga $pendaftaran): RedirectResponse
    {
        $data = $this->data();

        if (! isset($data['email'], $data['kode'])) {
            return redirect()->route('daftar.akun');
        }

        $data = array_merge($data, $request->validated());
        $data['modul'] = array_values($data['modul'] ?? []);

        $lembaga = $pendaftaran->daftar($data);

        session()->forget(self::SESI);

        // Lembaga langsung dibuka di alamatnya, mis. /l/alhuda/masuk.
        return redirect()->route('masuk', ['tenant' => $lembaga->id, 'baru' => 1]);
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        return session(self::SESI, []);
    }

    /** @param  array<string, mixed>  $tambahan */
    private function tulisSesi(array $tambahan): void
    {
        session()->put(self::SESI, array_merge($this->data(), $tambahan));
    }
}
