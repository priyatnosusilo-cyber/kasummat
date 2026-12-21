<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu catatan buku zakat fitrah: penerimaan dari muzakki, atau setoran ke penyalur. */
class ZakatFitrah extends Model
{
    protected $table = 'zakat_fitrah';

    protected $fillable = [
        'tanggal', 'jenis', 'muzakki', 'jumlah_jiwa', 'nilai', 'penyalur', 'bukti_setor',
        'kuitansi_id', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = ['tanggal' => 'date', 'nilai' => 'integer', 'jumlah_jiwa' => 'integer'];

    public function kuitansi(): BelongsTo
    {
        return $this->belongsTo(Kuitansi::class, 'kuitansi_id');
    }
}
