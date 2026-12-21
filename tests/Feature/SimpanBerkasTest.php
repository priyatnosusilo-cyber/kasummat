<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\SimpanBerkas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Foto besar dikecilkan saat disimpan; PDF dan foto kecil dibiarkan. */
class SimpanBerkasTest extends TestCase
{
    public function test_foto_besar_dikecilkan_menjadi_jpeg(): void
    {
        Storage::fake('local');
        // PNG berderau 3000x2000: besar dan sulit dikompres.
        $gambar = imagecreatetruecolor(3000, 2000);
        for ($i = 0; $i < 40000; $i++) {
            imagesetpixel($gambar, random_int(0, 2999), random_int(0, 1999), random_int(0, 0xFFFFFF));
        }
        $tmp = tempnam(sys_get_temp_dir(), 'png');
        imagepng($gambar, $tmp, 0);
        $asli = new UploadedFile($tmp, 'nota.png', 'image/png', null, true);

        $jalur = SimpanBerkas::simpan($asli, 'bukti-kas');

        $this->assertStringEndsWith('.jpg', $jalur);
        Storage::disk('local')->assertExists($jalur);
        [$lebar, $tinggi] = getimagesizefromstring(Storage::disk('local')->get($jalur));
        $this->assertSame(1800, max($lebar, $tinggi));
        $this->assertLessThan(filesize($tmp) / 3, Storage::disk('local')->size($jalur), 'Hasil jauh lebih kecil dari aslinya.');
        @unlink($tmp);
    }

    public function test_pdf_dan_foto_kecil_disimpan_apa_adanya(): void
    {
        Storage::fake('local');

        $pdf = SimpanBerkas::simpan(UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%%EOF"), 'aset/1');
        $this->assertStringEndsWith('.pdf', $pdf);

        $kecil = SimpanBerkas::simpan(UploadedFile::fake()->image('kecil.jpg', 300, 200), 'bukti-kas');
        $this->assertStringEndsWith('.jpg', $kecil);
        [$lebar] = getimagesizefromstring(Storage::disk('local')->get($kecil));
        $this->assertSame(300, $lebar);
    }
}
