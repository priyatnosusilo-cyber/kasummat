<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\KunciHp;
use App\Models\User;
use App\Services\KunciHpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Kunci HP: ketua membuat tautan masuk sekali pakai, menandai HP yang sudah masuk, dan mencabut HP. */
class KunciHpController extends Controller
{
    public function __construct(private readonly KunciHpService $kunciHp)
    {
    }

    /** Halaman konfirmasi dari tautan. Tidak memakai tautannya, karena WhatsApp ikut membuka tautan untuk pratinjau. */
    public function buka(string $token): View
    {
        $kunci = $this->kunciHp->cariTautan($token);

        return view('kunci-hp.buka', [
            'kunci' => $kunci !== null && $kunci->menunggu() && $kunci->user !== null && KunciHpService::boleh($kunci->user) ? $kunci : null,
            'token' => $token,
            'namaLembaga' => (string) tenant()?->nama,
        ]);
    }

    public function pasang(Request $request, string $token): RedirectResponse
    {
        $kunci = $this->kunciHp->cariTautan($token);

        if ($kunci === null || ! $kunci->menunggu() || $kunci->user === null || ! KunciHpService::boleh($kunci->user)) {
            return redirect()->route('kunci-hp.buka', ['token' => $token]);
        }

        // HP ini mungkin sedang dipakai orang lain: keluarkan dulu, lalu masuk sebagai pemilik tautan.
        // Sesi tidak dikosongkan seluruhnya: penanda lembaga dari IsolasiSesi harus tetap ada.
        Auth::logout();
        $request->session()->forget(KunciHpService::SESI);

        $cookie = $this->kunciHp->pasang($kunci, $request);
        Auth::login($kunci->user);
        $request->session()->regenerate();
        $request->session()->put(KunciHpService::SESI, $kunci->id);

        return redirect()->route('beranda')
            ->with('ok', 'Assalamu\'alaikum, '.$kunci->user->name.'. HP ini sudah diingat, jadi lain kali cukup buka Kas-UMMAT tanpa mengetik sandi.')
            ->withCookie($cookie);
    }

    public function buatTautan(Request $request, User $pengguna): RedirectResponse
    {
        if ($galat = $this->tolak($request, $pengguna)) {
            return $galat;
        }

        $token = $this->kunciHp->buatTautan($pengguna, $request->user()?->id);

        return back()->with('kunci_baru', [
            'user_id' => $pengguna->id,
            'nama' => $pengguna->name,
            'url' => route('kunci-hp.buka', ['token' => $token]),
        ]);
    }

    public function otomatis(Request $request, User $pengguna): RedirectResponse
    {
        if ($galat = $this->tolak($request, $pengguna)) {
            return $galat;
        }

        $this->kunciHp->tandaiOtomatis($pengguna, $request->user()?->id);

        return back()->with('ok', 'Siap. Begitu '.$pengguna->name.' membuka Kas-UMMAT lagi di HP tempat ia masih masuk, HP itu langsung diingat. Berlaku '.KunciHpService::HARI_OTOMATIS.' hari; bila ternyata ia sudah keluar, kirim tautan masuk.');
    }

    public function cabut(Request $request, KunciHp $kunci): RedirectResponse
    {
        $this->kunciHp->cabut($kunci, 'ketua', $request->user()?->id);

        return back()->with('ok', $kunci->dipasang_at !== null
            ? 'Kunci HP '.$kunci->user?->name.' ('.$kunci->label.') dicabut. HP itu langsung keluar.'
            : 'Tautan atau penanda untuk '.$kunci->user?->name.' dibatalkan.');
    }

    private function tolak(Request $request, User $pengguna): ?RedirectResponse
    {
        if ($pengguna->id === $request->user()?->id || $pengguna->hasRole('ketua')) {
            return back()->withErrors(['kunci' => 'Ketua tetap masuk dengan kata sandi. Kunci HP hanya untuk pengurus lain.']);
        }
        if ($pengguna->nonaktif()) {
            return back()->withErrors(['kunci' => $pengguna->name.' sedang nonaktif. Aktifkan dulu akunnya.']);
        }

        return null;
    }
}
