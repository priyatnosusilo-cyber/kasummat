<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu orang di satu jabatan takmir. Riwayat pergantian disimpan sebagai baris dengan tanggal selesai. */
class PengurusTakmir extends Model
{
    protected $table = 'pengurus_takmir';

    protected $fillable = ['periode_id', 'jabatan', 'bidang', 'nama', 'kontak', 'mulai', 'selesai', 'catatan'];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeTakmir::class, 'periode_id');
    }
}
