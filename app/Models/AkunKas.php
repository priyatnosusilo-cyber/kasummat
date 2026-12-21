<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Akun kas atau rekening bank milik lembaga. */
class AkunKas extends Model
{
    protected $table = 'akun_kas';

    protected $fillable = ['nama', 'jenis', 'saldo_awal', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'saldo_awal' => 'integer'];
}
