<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaKalender;
use App\Models\Tenant;
use Tests\TenantTestCase;

class AgendaKalenderTest extends TenantTestCase
{
    private const LEMBAGA = 'uji-agenda';

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarLembaga(self::LEMBAGA, 'masjid', ['nama' => 'Masjid Uji Agenda', 'modul' => ['B1', 'B2', 'D1', 'D2']]);
        $this->post($this->url('masuk'), ['email' => 'ahmad@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_agenda_libur_tampil_di_kalender_bulan_itu(): void
    {
        $this->post($this->url('agenda'), [
            'tanggal' => '2027-03-22',
            'judul' => 'Libur Idulfitri (contoh)',
            'jenis' => 'libur',
        ])->assertRedirect();

        $this->get($this->url('kalender?bulan=2027-03'))
            ->assertOk()
            ->assertSee('Libur Idulfitri (contoh)', false);

        $this->get($this->url('agenda?bulan=2027-03'))->assertOk()->assertSee('Libur Idulfitri (contoh)', false);
    }

    public function test_tanggal_beragenda_membuka_popup_dan_tanggal_hijriah_memakai_angka_arab(): void
    {
        $this->post($this->url('agenda'), ['tanggal' => '2027-03-22', 'judul' => 'Libur Idulfitri (contoh)', 'jenis' => 'libur']);
        $this->post($this->url('agenda'), ['tanggal' => '2027-03-22', 'judul' => "Halal bihalal pengurus", 'jenis' => 'umum']);

        $html = $this->get($this->url('kalender?bulan=2027-03'))->assertOk()->getContent();

        $this->assertStringContainsString('data-agenda-buka', $html);
        $this->assertStringContainsString('id="dlg-agenda"', $html);
        $this->assertStringContainsString('Halal bihalal pengurus', $html);
        $this->assertStringContainsString('Libur nasional', $html);                 // jenis ikut dikirim ke popup
        $this->assertMatchesRegularExpression('/class="kal-ar" lang="ar">[٠-٩]+</u', $html);
        $this->assertDoesNotMatchRegularExpression('/class="kal-h">\s*\d/', $html); // tidak ada angka Latin di tanggal Hijriah
        $this->assertMatchesRegularExpression('/data-agenda="[^"]*Halal bihalal pengurus[^"]*"/u', $html);   // agenda tanggal 22 ada di popup
        $this->assertStringContainsString('Hari Suci Nyepi', $html);                                            // hari libur nasional ikut di popup
    }

    public function test_agenda_bisa_dihapus(): void
    {
        $this->post($this->url('agenda'), ['tanggal' => '2027-04-01', 'judul' => 'Kegiatan sementara', 'jenis' => 'umum']);
        $id = $this->dalamTenant(fn () => AgendaKalender::query()->value('id'));

        $this->delete($this->url("agenda/{$id}"))->assertRedirect();

        $this->dalamTenant(fn () => $this->assertSame(0, AgendaKalender::query()->count()));
    }

    public function test_modul_kalender_umum_mati_menyembunyikan_agenda(): void
    {
        $this->put($this->url('modul'), ['modul' => ['B1', 'B2', 'D1']])->assertSessionHasNoErrors();

        $this->get($this->url('agenda'))->assertNotFound();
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
