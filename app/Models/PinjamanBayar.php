<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PinjamanBayar extends Model
{
    protected $table = 'pinjaman_bayar';

    protected $fillable = ['pinjaman_id', 'jenis', 'tanggal', 'jumlah', 'akun_id', 'catatan', 'dibuat_oleh'];

    /** Pembayaran mengeluarkan atau memasukkan uang; "diikhlaskan" hanya mengurangi utang. */
    public function diikhlaskan(): bool
    {
        return $this->jenis === 'ikhlas';
    }

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(Pinjaman::class, 'pinjaman_id');
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_id');
    }
}
