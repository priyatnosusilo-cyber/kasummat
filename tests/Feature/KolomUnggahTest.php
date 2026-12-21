<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Kolom unggah yang menerima gambar punya tombol "Ambil foto" (kamera HP) dan mengecilkan gambar besar. */
class KolomUnggahTest extends TestCase
{
    public function test_kolom_gambar_punya_tombol_kamera_dan_pengecil(): void
    {
        $html = Blade::render('<x-berkas id="uji" name="bukti" accept=".jpg,.jpeg,.png,.pdf" />');

        $this->assertStringContainsString('Ambil foto', $html);
        $this->assertStringContainsString('capture="environment"', $html);
        $this->assertStringContainsString('data-kecilkan', $html);
        $this->assertStringContainsString('Pilih berkas', $html);
    }

    public function test_kolom_tanpa_gambar_atau_dimatikan_tidak_memakai_kamera(): void
    {
        $excel = Blade::render('<x-berkas id="uji" name="berkas" accept=".xlsx,.xls,.csv" />');
        $this->assertStringNotContainsString('Ambil foto', $excel);
        $this->assertStringNotContainsString('data-kecilkan', $excel);

        $logo = Blade::render('<x-berkas id="uji" name="logo" accept=".png,.jpg,.jpeg" :kamera="false" />');
        $this->assertStringNotContainsString('Ambil foto', $logo);
        $this->assertStringContainsString('data-kecilkan', $logo);
    }

    public function test_semua_kolom_unggah_di_aplikasi_memakai_komponen_yang_sama(): void
    {
        // Tidak boleh ada <input type="file"> mentah di luar komponen, supaya tidak ada kolom yang hanya bisa pilih berkas.
        $mentah = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $berkas) {
            if (! str_ends_with($berkas->getFilename(), '.blade.php') || str_ends_with($berkas->getPathname(), 'components'.DIRECTORY_SEPARATOR.'berkas.blade.php')) {
                continue;
            }
            if (str_contains((string) file_get_contents($berkas->getPathname()), 'type="file"')) {
                $mentah[] = $berkas->getPathname();
            }
        }

        $this->assertSame([], $mentah, 'Pakai <x-berkas> untuk kolom unggah.');
    }
}
