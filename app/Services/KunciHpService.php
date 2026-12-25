<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\KunciHp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Kunci HP: masuk tanpa email dan sandi untuk pengurus selain ketua.
 *
 * - Tautan dari ketua berlaku 24 jam dan hanya sekali pakai.
 * - "Ingat HP yang sudah masuk" menunggu 30 hari sampai orangnya membuka aplikasi lagi selagi masih masuk.
 * - HP yang terpasang diingat satu tahun lewat cookie berisi rahasia acak; di database hanya hash-nya.
 */
class KunciHpService
{
    public const COOKIE = 'kunci_hp';

    public const SESI = 'kunci_hp_id';

    public const JAM_TAUTAN = 24;

    public const HARI_OTOMATIS = 30;

    public const HARI_HP = 365;

    /** Ketua tetap masuk dengan sandi: akun yang memegang kendali tidak boleh terbuka hanya karena HP-nya dipegang orang. */
    public static function boleh(User $user): bool
    {
        return ! $user->hasRole('ketua') && ! $user->nonaktif();
    }

    /** Buat tautan sekali pakai. Mengembalikan token polos, yang hanya ditampilkan sekali ke ketua. */
    public function buatTautan(User $user, ?int $oleh): string
    {
        $this->batalkanMenunggu($user, 'tautan');
        $token = Str::random(40);

        $kunci = KunciHp::create([
            'user_id' => $user->id,
            'cara' => 'tautan',
            'tautan_hash' => hash('sha256', $token),
            'menunggu_sampai' => now()->addHours(self::JAM_TAUTAN),
            'dibuat_oleh' => $oleh,
        ]);
        AuditLog::catat($oleh, 'kunci_hp.tautan', 'kunci_hp', $kunci->id, ['untuk' => $user->id]);

        return $token;
    }

    /** Pasang otomatis di HP tempat orang ini masih masuk, saat ia membuka aplikasi berikutnya. */
    public function tandaiOtomatis(User $user, ?int $oleh): KunciHp
    {
        $this->batalkanMenunggu($user, 'otomatis');

        $kunci = KunciHp::create([
            'user_id' => $user->id,
            'cara' => 'otomatis',
            'menunggu_sampai' => now()->addDays(self::HARI_OTOMATIS),
            'dibuat_oleh' => $oleh,
        ]);
        AuditLog::catat($oleh, 'kunci_hp.otomatis', 'kunci_hp', $kunci->id, ['untuk' => $user->id]);

        return $kunci;
    }

    public function cariTautan(string $token): ?KunciHp
    {
        if (strlen($token) !== 40) {
            return null;
        }

        return KunciHp::query()->where('cara', 'tautan')->where('tautan_hash', hash('sha256', $token))->first();
    }

    /** Aktifkan kunci di HP ini dan kembalikan cookie yang mengingatnya. */
    public function pasang(KunciHp $kunci, Request $request): Cookie
    {
        $rahasia = Str::random(48);

        $kunci->forceFill([
            'dipasang_at' => now(),
            'rahasia_hash' => hash('sha256', $rahasia),
            'berlaku_sampai' => now()->addDays(self::HARI_HP),
            'terakhir_dipakai' => now(),
            'label' => self::label((string) $request->userAgent()),
            'tautan_hash' => null,
        ])->save();
        AuditLog::catat($kunci->user_id, 'kunci_hp.pasang', 'kunci_hp', $kunci->id, ['label' => $kunci->label]);

        return $this->cookie($kunci->id.'.'.$rahasia, self::HARI_HP * 24 * 60);
    }

    /** Kunci aktif yang cocok dengan cookie di HP ini, atau null. */
    public function dariCookie(Request $request): ?KunciHp
    {
        $isi = (string) $request->cookie(self::COOKIE, '');
        if (! preg_match('/^(\d+)\.([A-Za-z0-9]{48})$/', $isi, $m)) {
            return null;
        }

        $kunci = KunciHp::query()->with('user')->find((int) $m[1]);

        if ($kunci === null || ! $kunci->aktif() || ! hash_equals((string) $kunci->rahasia_hash, hash('sha256', $m[2]))) {
            return null;
        }

        return $kunci->user !== null && self::boleh($kunci->user) ? $kunci : null;
    }

    public function cabut(KunciHp $kunci, string $alasan, ?int $oleh): void
    {
        if ($kunci->dicabut_at !== null) {
            return;
        }

        $kunci->forceFill(['dicabut_at' => now(), 'alasan_cabut' => $alasan])->save();
        AuditLog::catat($oleh, 'kunci_hp.cabut', 'kunci_hp', $kunci->id, ['alasan' => $alasan, 'untuk' => $kunci->user_id]);
    }

    /** Cabut semua kunci (aktif maupun menunggu) milik satu orang, mis. saat akunnya dinonaktifkan. */
    public function cabutSemua(User $user, string $alasan, ?int $oleh): void
    {
        KunciHp::query()->where('user_id', $user->id)->whereNull('dicabut_at')->get()
            ->each(fn (KunciHp $k) => $this->cabut($k, $alasan, $oleh));
    }

    public function lupakanCookie(): Cookie
    {
        return $this->cookie('', -60);
    }

    /** Catat waktu pakai paling sering sekali per jam, supaya tidak menulis database tiap halaman. */
    public function sentuh(KunciHp $kunci): void
    {
        if ($kunci->terakhir_dipakai === null || $kunci->terakhir_dipakai->lt(now()->subHour())) {
            $kunci->forceFill(['terakhir_dipakai' => now()])->saveQuietly();
        }
    }

    /** Nama singkat HP dari user agent, mis. "Android · Chrome". */
    public static function label(string $ua): string
    {
        $sistem = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Perangkat lain',
        };
        $peramban = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => null,
        };

        return $peramban ? $sistem.' · '.$peramban : $sistem;
    }

    private function batalkanMenunggu(User $user, string $cara): void
    {
        KunciHp::query()->where('user_id', $user->id)->where('cara', $cara)->menunggu()->get()
            ->each(fn (KunciHp $k) => $this->cabut($k, 'diganti', null));
    }

    private function cookie(string $isi, int $menit): Cookie
    {
        return cookie(
            self::COOKIE,
            $isi,
            $menit,
            '/l/'.tenant()?->getTenantKey(),
            null,
            request()->isSecure() || (bool) config('session.secure'),
            true,
            false,
            'lax',
        );
    }
}
