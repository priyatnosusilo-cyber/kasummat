<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daftar jamaah lembaga. */
class Jamaah extends Model
{
    protected $table = 'jamaah';

    protected $fillable = ['nama', 'kontak', 'alamat', 'desa', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];
}
