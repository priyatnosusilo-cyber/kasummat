<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jabatan takmir yang diatur lembaga. Pengurus memakai nama jabatan ini saat dicatat. */
class JabatanTakmir extends Model
{
    protected $table = 'jabatan_takmir';

    protected $fillable = ['nama', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'urutan' => 'integer'];
}
