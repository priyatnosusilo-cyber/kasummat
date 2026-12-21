<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Orang yang bertugas sebagai imam, muadzin, khatib, atau imam Jumat. */
class PetugasIbadah extends Model
{
    protected $table = 'petugas_ibadah';

    protected $fillable = ['nama', 'kontak', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];
}
