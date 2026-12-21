<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu tugas ibadah pada satu tanggal, dengan petugas dan pengganti bila ada. */
class JadwalIbadah extends Model
{
    protected $table = 'jadwal_ibadah';

    protected $fillable = ['tanggal', 'jenis', 'petugas_id', 'pengganti_id', 'catatan'];

    protected $casts = ['tanggal' => 'date'];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(PetugasIbadah::class, 'petugas_id');
    }

    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(PetugasIbadah::class, 'pengganti_id');
    }
}
