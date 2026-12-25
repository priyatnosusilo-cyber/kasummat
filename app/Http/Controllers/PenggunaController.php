<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\JejakPengguna;
use App\Support\Peran;
use App\Support\TabAkses;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Pengguna lembaga dan aksesnya (khusus ketua): peran, dan tab yang boleh dibuka tiap orang. */
class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = User::query()->with('roles')->orderBy('name')->get();
        $jumlahKetua = $daftar->filter(fn (User $u) => $u->hasRole('ketua'))->count();

        $kunciBaru = $request->session()->get('kunci_baru');
        if (is_array($kunciBaru)) {
            $kunciBaru['qr'] = 'data:image/svg+xml;base64,'.base64_encode(
                (string) app(\SimpleSoftwareIO\QrCode\Generator::class)->format('svg')->size(200)->margin(1)->generate($kunciBaru['url'])
            );
            $kunciBaru['wa'] = 'https://wa.me/?text='.rawurlencode(
                'Assalamu\'alaikum, '.$kunciBaru['nama'].".\n\nIni tautan masuk Kas-UMMAT ".tenant()?->nama.' untuk HP Anda. Buka, lalu tekan "Masuk dan ingat HP ini". Setelah itu tidak perlu sandi lagi.'
                ."\n\n".$kunciBaru['url']."\n\nTautan berlaku ".\App\Services\KunciHpService::JAM_TAUTAN.' jam dan hanya sekali pakai. Mohon jangan diteruskan ke orang lain.'
            );
        }

        return view('pengguna.index', [
            'daftar' => $daftar,
            'kunciHp' => \App\Models\KunciHp::query()->whereNull('dicabut_at')->orderByDesc('id')->get()
                ->filter(fn (\App\Models\KunciHp $k) => $k->aktif() || $k->menunggu())->groupBy('user_id'),
            'kunciBaru' => $kunciBaru,
            'peran' => Peran::DAFTAR,
            'tab' => TabAkses::DAFTAR,
            // Hanya akun yang belum pernah mencatat apa pun yang boleh dihapus; sisanya cukup dinonaktifkan.
            'bisaHapus' => $daftar->mapWithKeys(fn (User $u) => [$u->id => $u->id !== $request->user()?->id
                && ! ($u->hasRole('ketua') && $jumlahKetua <= 1)
                && ! JejakPengguna::ada($u->id)])->all(),
        ]);
    }

    /** Hapus akun pengurus yang belum punya catatan apa pun. Yang sudah mencatat hanya bisa dinonaktifkan. */
    public function hapus(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === $request->user()?->id) {
            return back()->withErrors(['hapus' => 'Akun sendiri tidak bisa dihapus dari sini.']);
        }

        if ($pengguna->hasRole('ketua') && User::query()->role('ketua')->count() <= 1) {
            return back()->withErrors(['hapus' => 'Ini satu-satunya ketua. Angkat ketua lain dulu sebelum menghapus akun ini.']);
        }

        if (JejakPengguna::ada($pengguna->id)) {
            return back()->withErrors(['hapus' => $pengguna->name.' sudah punya catatan di lembaga ini, jadi akunnya tidak bisa dihapus. Pakai Nonaktifkan supaya catatannya tetap bisa ditelusuri.']);
        }

        $nama = $pengguna->name;
        $pengguna->syncRoles([]);
        $pengguna->delete();

        return back()->with('ok', 'Akun '.$nama.' dihapus.');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);

        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password'],
            'tab_akses' => $data['tabs'] ?? TabAkses::bawaanPeran($data['peran']),
        ]);
        $user->syncRoles([$data['peran']]);

        return back()->with('ok', 'Pengguna '.$data['nama'].' ditambahkan.');
    }

    public function ubah(Request $request, User $pengguna): RedirectResponse
    {
        $data = $this->validasi($request, $pengguna);

        if ($pengguna->id === $request->user()?->id && $data['peran'] !== 'ketua') {
            return back()->withErrors(['peran' => 'Peran ketua sendiri tidak bisa diturunkan dari sini. Minta ketua lain yang mengubahnya.']);
        }

        $pengguna->update(['tab_akses' => $data['tabs'] ?? []]);
        $pengguna->syncRoles([$data['peran']]);

        return back()->with('ok', 'Akses '.$pengguna->name.' diperbarui.');
    }

    /** Ketua mengisi kata sandi baru untuk pengurus lain (tanpa email). Kata sandi sendiri diganti lewat halaman akun. */
    public function resetSandi(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === $request->user()?->id) {
            return back()->withErrors(['password' => 'Untuk kata sandi sendiri, pakai "Ganti kata sandi" di menu samping.']);
        }

        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:100']]);

        $pengguna->update(['password' => $data['password']]);
        $pengguna->setRememberToken(Str::random(60));
        $pengguna->save();

        return back()->with('ok', 'Kata sandi '.$pengguna->name.' diganti. Sampaikan kata sandi barunya langsung, lalu minta diganti sendiri setelah masuk.');
    }

    public function ubahStatus(Request $request, User $pengguna): RedirectResponse
    {
        $data = $request->validate(['aksi' => ['required', Rule::in(['nonaktifkan', 'aktifkan'])]]);

        if ($pengguna->id === $request->user()?->id) {
            return back()->withErrors(['aksi' => 'Akun sendiri tidak bisa dinonaktifkan.']);
        }

        if ($data['aksi'] === 'nonaktifkan') {
            $pengguna->forceFill(['nonaktif_pada' => now()])->save();
            $pengguna->setRememberToken(Str::random(60));
            $pengguna->save();
            app(\App\Services\KunciHpService::class)->cabutSemua($pengguna, 'nonaktif', $request->user()?->id);

            return back()->with('ok', $pengguna->name.' dinonaktifkan dan tidak bisa masuk lagi.');
        }

        $pengguna->forceFill(['nonaktif_pada' => null])->save();

        return back()->with('ok', $pengguna->name.' diaktifkan kembali.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request, ?User $pengguna): array
    {
        $aturan = [
            'peran' => ['required', Rule::in(array_keys(Peran::DAFTAR))],
            'tabs' => ['nullable', 'array'],
            'tabs.*' => [Rule::in(array_keys(TabAkses::DAFTAR))],
        ];

        if ($pengguna === null) {
            $aturan += [
                'nama' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ];
        }

        $data = $request->validate($aturan);
        // Tidak ada kotak yang dicentang: pengguna baru memakai tab bawaan perannya (null); pada ubah, berarti tanpa tab.
        $data['tabs'] = $request->has('tabs') ? array_values($request->input('tabs', [])) : null;

        return $data;
    }
}
