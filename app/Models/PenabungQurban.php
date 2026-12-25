<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penabung qurban: dana yang disetor adalah titipan, bukan pendapatan lembaga. */
class PenabungQurban extends Model
{
    protected $table = 'penabung_qurban';

    protected $fillable = ['jamaah_id', 'nama', 'target', 'status'];

    protected $casts = ['target' => 'integer'];

    public function jamaah(): BelongsTo
    {
        return $this->belongsTo(Jamaah::class, 'jamaah_id');
    }

    public function titipan(): HasMany
    {
        return $this->hasMany(TitipanQurban::class, 'penabung_id')->orderBy('tanggal')->orderBy('id');
    }
}
