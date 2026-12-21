<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bulan yang sudah ditutup. Transaksi di bulan ini tidak bisa lagi ditambah atau diubah. */
class TutupBuku extends Model
{
    protected $table = 'tutup_buku';

    protected $fillable = ['bulan', 'ditutup_oleh'];
}
