<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Pengumuman untuk jamaah. Tampil pada rentang tanggal yang diisi dan selama masih aktif. */
class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'isi', 'tampil_mulai', 'tampil_sampai', 'aktif', 'dibuat_oleh'];

    protected $casts = [
        'tampil_mulai' => 'date',
        'tampil_sampai' => 'date',
        'aktif' => 'boolean',
    ];

    /** @param  Builder<Pengumuman>  $query */
    public function scopeTampil(Builder $query): Builder
    {
        $hari = now()->toDateString();

        return $query
            ->where('aktif', true)
            ->where(fn (Builder $q) => $q->whereNull('tampil_mulai')->orWhere('tampil_mulai', '<=', $hari))
            ->where(fn (Builder $q) => $q->whereNull('tampil_sampai')->orWhere('tampil_sampai', '>=', $hari))
            ->orderByDesc('id');
    }
}
