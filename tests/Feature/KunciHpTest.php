<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\KunciHp;
use App\Models\Tenant;
use App\Models\User;
use App\Services\KunciHpService;
use Illuminate\Support\Facades\Auth;
use Tests\TenantTestCase;

class KunciHpTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-kunci';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Kunci', 'modul' => ['B1', 'B2', 'B3']]);
        $this->dalamTenant(function () {
            $u = User::create(['name' => 'Bu Lis', 'email' => 'lis@contoh.test', 'password' => 'rahasia123', 'tab_akses' => ['kas']]);
            $u->assignRole('bendahara');
        });
        $this->masuk('ahmad@contoh.test');
    }

    public function test_tautan_dari_ketua_memasang_hp_dan_hp_itu_masuk_sendiri(): void
    {
        $url = $this->buatTautan();

        // WhatsApp membuka tautan untuk pratinjau: GET tidak boleh memakai tautannya.
        $this->ganti();
        $this->get($url)->assertOk()->assertSee('Masuk dan ingat HP ini');
        $this->get($url)->assertOk()->assertSee('Masuk dan ingat HP ini');

        $pasang = $this->post($url)->assertRedirect($this->url('beranda'));
        $cookie = $pasang->getCookie(KunciHpService::COOKIE);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('/l/'.self::LEMBAGA, $cookie->getPath());
        $this->assertGreaterThan(now()->addDays(360)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertSame('Bu Lis', Auth::user()?->name);

        // Tautan sekali pakai.
        $this->ganti();
        $this->get($url)->assertOk()->assertSee('Tautan tidak berlaku');
        $this->post($url)->assertRedirect($url);
        $this->assertNull(Auth::user());

        // HP yang sama, hari lain: cukup buka aplikasi.
        $this->ganti();
        $this->withCookie(KunciHpService::COOKIE, $cookie->getValue())->get($this->url('kas'))->assertOk();
        $this->assertSame('Bu Lis', Auth::user()?->name);

        $this->dalamTenant(function () {
            $k = KunciHp::query()->sole();
            $this->assertTrue($k->aktif());
            $this->assertNull($k->tautan_hash);
            $this->assertSame(64, strlen((string) $k->rahasia_hash));
        });
    }

    public function test_tautan_kedaluwarsa_setelah_24_jam(): void
    {
        $url = $this->buatTautan();
        $this->ganti();

        $this->travel(KunciHpService::JAM_TAUTAN + 1)->hours();
        $this->get($url)->assertOk()->assertSee('Tautan tidak berlaku');
        $this->post($url)->assertRedirect($url);
        $this->assertNull(Auth::user());
    }

    public function test_cookie_palsu_atau_dicabut_tidak_bisa_masuk(): void
    {
        $url = $this->buatTautan();
        $this->ganti();
        $cookie = $this->post($url)->getCookie(KunciHpService::COOKIE)->getValue();

        // Rahasia diubah satu huruf.
        $this->ganti();
        $palsu = substr($cookie, 0, -1).(str_ends_with($cookie, 'a') ? 'b' : 'a');
        $this->withCookie(KunciHpService::COOKIE, $palsu)->get($this->url('kas'))->assertRedirect();
        $this->assertNull(Auth::user());

        // Ketua mencabut: cookie asli pun tidak berlaku lagi.
        $this->dalamTenant(fn () => app(KunciHpService::class)->cabut(KunciHp::query()->sole(), 'ketua', null));
        $this->ganti();
        $this->withCookie(KunciHpService::COOKIE, $cookie)->get($this->url('kas'))->assertRedirect();
        $this->assertNull(Auth::user());
    }

    public function test_hp_yang_sedang_masuk_langsung_keluar_saat_dicabut(): void
    {
        $url = $this->buatTautan();
        $this->ganti();
        $this->post($url);
        $this->get($this->url('kas'))->assertOk();

        $this->dalamTenant(fn () => app(KunciHpService::class)->cabut(KunciHp::query()->sole(), 'ketua', null));

        $this->get($this->url('kas'))->assertRedirect($this->url('masuk'));
        $this->assertNull(Auth::user());
    }

    public function test_ingat_hp_yang_sudah_masuk_tanpa_tautan(): void
    {
        $lis = $this->idLis();
        $this->post($this->url("pengguna/{$lis}/kunci-hp/otomatis"))->assertRedirect()->assertSessionHasNoErrors();

        // Bu Lis masih masuk di HP-nya (di sini: masuk dengan sandi), lalu membuka aplikasi.
        $this->ganti();
        $this->masuk('lis@contoh.test');
        $buka = $this->get($this->url('kas'))->assertOk();
        $cookie = $buka->getCookie(KunciHpService::COOKIE);
        $this->assertNotNull($cookie, 'HP yang sudah masuk langsung diberi Kunci HP.');

        $this->dalamTenant(fn () => $this->assertTrue(KunciHp::query()->sole()->aktif()));

        // Hanya sekali: halaman berikutnya tidak memasang kunci baru.
        $this->assertNull($this->get($this->url('kas'))->getCookie(KunciHpService::COOKIE));
        $this->dalamTenant(fn () => $this->assertSame(1, KunciHp::query()->count()));

        $this->ganti();
        $this->withCookie(KunciHpService::COOKIE, $cookie->getValue())->get($this->url('kas'))->assertOk();
    }

    public function test_ketua_tidak_bisa_dibuatkan_kunci_hp(): void
    {
        $ketua = $this->dalamTenant(fn () => User::query()->where('email', 'ahmad@contoh.test')->value('id'));

        $this->post($this->url("pengguna/{$ketua}/kunci-hp/tautan"))->assertSessionHasErrors('kunci');
        $this->post($this->url("pengguna/{$ketua}/kunci-hp/otomatis"))->assertSessionHasErrors('kunci');
        $this->dalamTenant(fn () => $this->assertSame(0, KunciHp::query()->count()));
    }

    public function test_hanya_ketua_yang_membuat_tautan(): void
    {
        $this->ganti();
        $this->masuk('lis@contoh.test');
        $this->post($this->url('pengguna/'.$this->idLis().'/kunci-hp/tautan'))->assertForbidden();
    }

    public function test_keluar_dan_nonaktif_mencabut_kunci(): void
    {
        $url = $this->buatTautan();
        $this->ganti();
        $this->post($url);
        $this->post($this->url('keluar'))->assertRedirect($this->url('masuk'));
        $this->dalamTenant(fn () => $this->assertSame('keluar', KunciHp::query()->sole()->alasan_cabut));

        $this->ganti();
        $this->masuk('ahmad@contoh.test');
        $url = $this->buatTautan();
        $this->put($this->url('pengguna/'.$this->idLis().'/status'), ['aksi' => 'nonaktifkan'])->assertRedirect();
        $this->dalamTenant(fn () => $this->assertSame(0, KunciHp::query()->whereNull('dicabut_at')->count()));

        $this->ganti();
        $this->get($url)->assertSee('Tautan tidak berlaku');
    }

    public function test_halaman_pengguna_menampilkan_qr_dan_daftar_hp(): void
    {
        $lis = $this->idLis();
        $this->post($this->url("pengguna/{$lis}/kunci-hp/tautan"))->assertRedirect();
        $halaman = $this->get($this->url('pengguna'))->assertOk();
        $halaman->assertSee('Tautan masuk untuk Bu Lis')->assertSee('data:image/svg+xml;base64,', false)->assertSee('https://wa.me/?text=', false);

        // Tampil sekali saja.
        $this->get($this->url('pengguna'))->assertOk()->assertDontSee('Tautan masuk untuk Bu Lis')->assertSee('Tautan belum dibuka');

        // Membuat tautan baru membatalkan yang lama.
        $this->post($this->url("pengguna/{$lis}/kunci-hp/tautan"));
        $this->dalamTenant(fn () => $this->assertSame(1, KunciHp::query()->whereNull('dicabut_at')->count()));
    }

    public function test_label_hp_dari_user_agent(): void
    {
        $this->assertSame('Android · Chrome', KunciHpService::label('Mozilla/5.0 (Linux; Android 13; SM-A145F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36'));
        $this->assertSame('Android · Samsung Internet', KunciHpService::label('Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 SamsungBrowser/23.0 Chrome/115.0 Mobile Safari/537.36'));
        $this->assertSame('iPhone · Safari', KunciHpService::label('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1'));
    }

    private function buatTautan(): string
    {
        $this->post($this->url('pengguna/'.$this->idLis().'/kunci-hp/tautan'))->assertRedirect()->assertSessionHasNoErrors();

        return (string) session('kunci_baru')['url'];
    }

    private function idLis(): int
    {
        return $this->dalamTenant(fn () => User::query()->where('email', 'lis@contoh.test')->value('id'));
    }

    /** Seolah berpindah ke HP lain atau membuka lagi esok hari: sesi dan status masuk dikosongkan. */
    private function ganti(): void
    {
        // Sesi tes tersimpan di penyimpanan array dan dimuat lagi di permintaan berikutnya;
        // ID baru membuat permintaan berikutnya benar-benar tanpa sesi lama.
        $this->flushSession();
        $this->app['session']->driver()->setId(null);
        $this->app['auth']->forgetGuards();
        $this->defaultCookies = [];
    }

    private function masuk(string $email): void
    {
        $this->post($this->url('masuk'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect();
    }

    private function url(string $jalur): string
    {
        return 'http://localhost/l/'.self::LEMBAGA.'/'.$jalur;
    }

    /** @template T  @param  callable(): T  $fungsi  @return T */
    private function dalamTenant(callable $fungsi): mixed
    {
        tenancy()->initialize(Tenant::find(self::LEMBAGA));
        try {
            return $fungsi();
        } finally {
            tenancy()->end();
        }
    }
}
