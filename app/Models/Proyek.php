<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kantong dana proyek di dalam buku kas (blueprint B4). */
class Proyek extends Model
{
    public const TIPE = [
        'umum' => 'Umum',
        'kurban' => 'Kurban',
    ];

    public const STATUS = [
        'rencana' => 'Rencana',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'ditutup' => 'Ditutup',
    ];

    protected $table = 'proyek';

    protected $fillable = ['nama', 'unit_id', 'tipe', 'mulai', 'selesai', 'anggaran', 'penanggung_jawab', 'status', 'tampil_publik'];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date', 'anggaran' => 'integer', 'tampil_publik' => 'boolean'];

    public function pos(): HasMany
    {
        return $this->hasMany(PosAnggaran::class, 'proyek_id')->orderBy('nama');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiKas::class, 'proyek_id');
    }
}
