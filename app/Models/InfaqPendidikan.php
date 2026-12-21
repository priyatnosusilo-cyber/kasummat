<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pembayaran infaq pendidikan wali santri untuk satu bulan. Selalu punya kuitansi (dan kas masuk lewat kuitansi). */
class InfaqPendidikan extends Model
{
    protected $table = 'infaq_pendidikan';

    protected $fillable = ['santri_id', 'bulan', 'tanggal', 'jumlah', 'kuitansi_id', 'catatan', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function kuitansi(): BelongsTo
    {
        return $this->belongsTo(Kuitansi::class);
    }
}
