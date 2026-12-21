<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pos anggaran di dalam satu proyek: rincian anggaran dan realisasinya. */
class PosAnggaran extends Model
{
    protected $table = 'pos_anggaran';

    protected $fillable = ['proyek_id', 'nama', 'anggaran'];

    protected $casts = ['anggaran' => 'integer'];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiKas::class, 'pos_id');
    }
}
