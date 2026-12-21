<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Guru atau ustadzah TPQ. */
class Guru extends Model
{
    protected $table = 'guru';

    protected $fillable = ['nama', 'telp', 'kelas_id', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasSantri::class, 'kelas_id');
    }

    public function absen(): HasMany
    {
        return $this->hasMany(AbsenGuru::class, 'guru_id');
    }
}
