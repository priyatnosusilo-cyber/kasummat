<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan berkas unggahan. Foto JPG/PNG yang besar dikecilkan (sisi terpanjang 1800 px, JPEG kualitas 80)
 * supaya hemat ruang server; PDF dan foto yang sudah kecil disimpan apa adanya.
 */
class SimpanBerkas
{
    public const SISI_MAKS = 1800;

    public const BATAS_BYTE = 400 * 1024;

    /** @return string jalur relatif di disk "local" */
    public static function simpan(UploadedFile $berkas, string $folder): string
    {
        $isi = self::kecilkan($berkas);
        if ($isi === null) {
            return (string) $berkas->store($folder, 'local');
        }

        $jalur = trim($folder, '/').'/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($jalur, $isi);

        return $jalur;
    }

    /** Isi JPEG hasil pengecilan, atau null bila berkas dibiarkan seperti aslinya. */
    public static function kecilkan(UploadedFile $berkas): ?string
    {
        $jalur = $berkas->getRealPath();
        $info = $jalur ? @getimagesize($jalur) : false;
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || ! function_exists('imagecreatetruecolor')) {
            return null;
        }

        [$lebar, $tinggi] = $info;
        $skala = min(1, self::SISI_MAKS / max($lebar, $tinggi));
        if ($berkas->getSize() <= self::BATAS_BYTE && $skala >= 1) {
            return null;
        }

        $asal = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($jalur) : @imagecreatefromjpeg($jalur);
        if ($asal === false) {
            return null;
        }

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $putar = (int) (@exif_read_data($jalur)['Orientation'] ?? 1);
            $sudut = [3 => 180, 6 => -90, 8 => 90][$putar] ?? 0;
            if ($sudut !== 0 && ($diputar = imagerotate($asal, $sudut, 0)) !== false) {
                $asal = $diputar;
                [$lebar, $tinggi] = [imagesx($asal), imagesy($asal)];
                $skala = min(1, self::SISI_MAKS / max($lebar, $tinggi));
            }
        }

        $baruLebar = max(1, (int) round($lebar * $skala));
        $baruTinggi = max(1, (int) round($tinggi * $skala));
        $kanvas = imagecreatetruecolor($baruLebar, $baruTinggi);
        imagefill($kanvas, 0, 0, (int) imagecolorallocate($kanvas, 255, 255, 255));
        imagecopyresampled($kanvas, $asal, 0, 0, 0, 0, $baruLebar, $baruTinggi, $lebar, $tinggi);

        ob_start();
        imagejpeg($kanvas, null, 80);
        $hasil = (string) ob_get_clean();

        return $hasil !== '' && strlen($hasil) < $berkas->getSize() ? $hasil : null;
    }
}
