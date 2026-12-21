<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pindah dana di dalam satu buku kas: antar pos sub lembaga, atau dari dan ke dana proyek.
 * Bila proyek terisi, unit di sisi itu adalah unit proyeknya.
 */
class PindahPos extends Model
{
    protected $table = 'pindah_pos';

    protected $fillable = ['tanggal', 'dari_unit_id', 'ke_unit_id', 'dari_proyek_id', 'ke_proyek_id', 'pinjaman_id', 'jumlah', 'alasan', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function dari(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'dari_unit_id');
    }

    public function ke(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'ke_unit_id');
    }

    public function dariProyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'dari_proyek_id');
    }

    public function keProyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'ke_proyek_id');
    }

    public function namaDari(): string
    {
        return $this->dariProyek !== null ? 'Proyek '.$this->dariProyek->nama : ($this->dari?->nama ?? 'Umum');
    }

    public function namaKe(): string
    {
        return $this->keProyek !== null ? 'Proyek '.$this->keProyek->nama : ($this->ke?->nama ?? 'Umum');
    }
}
