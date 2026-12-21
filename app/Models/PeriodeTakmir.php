<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Periode kepengurusan takmir (mis. 2026–2031), dengan SK masa bakti. */
class PeriodeTakmir extends Model
{
    protected $table = 'periode_takmir';

    protected $fillable = ['nama', 'mulai', 'selesai', 'sk_nomor', 'sk_tanggal', 'catatan'];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'sk_tanggal' => 'date',
    ];

    public function pengurus(): HasMany
    {
        return $this->hasMany(PengurusTakmir::class, 'periode_id');
    }
}
