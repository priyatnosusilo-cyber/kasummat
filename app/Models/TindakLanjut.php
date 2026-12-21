<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    public const STATUS = [
        'belum' => 'Belum',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    protected $table = 'tindak_lanjut';

    protected $fillable = ['rapat_id', 'uraian', 'penanggung_jawab', 'tenggat', 'status'];

    protected $casts = ['tenggat' => 'date'];

    public function rapat(): BelongsTo
    {
        return $this->belongsTo(Rapat::class, 'rapat_id');
    }
}
