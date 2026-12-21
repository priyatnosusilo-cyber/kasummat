<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kuitansi infaq atau sedekah. Tidak diedit; koreksi dengan membatalkan lalu menerbitkan nomor baru. */
class Kuitansi extends Model
{
    protected $table = 'kuitansi';

    protected $fillable = [
        'jenis', 'kategori_id', 'unit_id', 'nomor', 'tahun', 'nomor_urut', 'tanggal', 'donatur', 'anonim', 'jumlah', 'terbilang',
        'uraian', 'bermaterai', 'bendahara_nama', 'token', 'transaksi_id', 'status', 'void_alasan',
        'void_oleh', 'void_at', 'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'anonim' => 'boolean',
        'bermaterai' => 'boolean',
        'jumlah' => 'integer',
        'void_at' => 'datetime',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKas::class, 'transaksi_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKas::class, 'kategori_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
}
