<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jejak transaksi kas yang dibatalkan ketua: salinan datanya, alasan, dan siapa yang membatalkan. */
class TransaksiBatal extends Model
{
    protected $table = 'transaksi_batal';

    protected $fillable = ['transaksi_id', 'tanggal', 'jenis', 'jumlah', 'uraian', 'data', 'alasan', 'dibatalkan_oleh', 'dibatalkan_nama'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer', 'data' => 'array'];
}
