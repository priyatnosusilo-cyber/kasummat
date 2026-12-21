<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Logo lembaga. Berkas disimpan di disk lokal milik lembaga (terpisah per lembaga),
 * dan lokasinya dicatat di pengaturan lembaga.
 */
final class LogoLembaga
{
    public const KUNCI = 'logo_path';

    public static function ada(): bool
    {
        $path = PengaturanLembaga::get(self::KUNCI);

        return $path !== null && Storage::disk('local')->exists($path);
    }

    public static function path(): ?string
    {
        return self::ada() ? PengaturanLembaga::get(self::KUNCI) : null;
    }

    /** Logo sebagai data URI (untuk PDF, yang tidak boleh mengambil gambar lewat jaringan). Null bila belum ada logo. */
    public static function dataUri(): ?string
    {
        $path = self::path();
        if ($path === null) {
            return null;
        }

        $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($path));
    }

    public static function simpan(UploadedFile $berkas): void
    {
        self::hapus();

        $path = 'logo-lembaga.'.$berkas->extension();
        Storage::disk('local')->putFileAs('', $berkas, $path);
        PengaturanLembaga::set(self::KUNCI, $path);
    }

    public static function hapus(): void
    {
        $path = PengaturanLembaga::get(self::KUNCI);

        if ($path !== null && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        PengaturanLembaga::set(self::KUNCI, null);
    }
}
