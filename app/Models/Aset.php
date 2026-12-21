<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Aset lembaga (tanah, bangunan, kendaraan, dan lain-lain) berikut surat dan lokasinya. */
class Aset extends Model
{
    public const JENIS = ['tanah' => 'Tanah', 'bangunan' => 'Bangunan', 'kendaraan' => 'Kendaraan', 'elektronik' => 'Elektronik', 'perlengkapan' => 'Perlengkapan', 'lainnya' => 'Lainnya'];

    public const ASAL = ['wakaf' => 'Wakaf', 'hibah' => 'Hibah', 'beli' => 'Beli', 'lainnya' => 'Lainnya'];

    public const KONDISI = ['baik' => 'Baik', 'ringan' => 'Rusak ringan', 'berat' => 'Rusak berat'];

    protected $table = 'aset';

    protected $fillable = [
        'nama', 'jenis', 'unit_id', 'kondisi', 'penanggung_jawab', 'asal', 'pemberi', 'tanggal_perolehan', 'nilai',
        'surat_jenis', 'surat_nomor', 'surat_tanggal', 'alamat', 'lokasi', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = ['tanggal_perolehan' => 'date', 'surat_tanggal' => 'date', 'nilai' => 'integer'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(AsetBerkas::class, 'aset_id');
    }

    /** Nomor inventaris yang tampil di daftar. */
    public function nomor(): string
    {
        return 'AST-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Alamat peta untuk tombol "Buka di Maps"; kosong bila isian lokasi bukan koordinat atau tautan. */
    public function tautanPeta(): ?string
    {
        $lokasi = trim((string) $this->lokasi);
        if (preg_match('/^(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$/', $lokasi, $m) === 1) {
            return 'https://www.google.com/maps?q='.$m[1].','.$m[2];
        }

        return str_starts_with(strtolower($lokasi), 'https://') ? $lokasi : null;
    }
}
