<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pindah uang antar akun kas (mis. kas tunai disetor ke bank). Total kas tidak berubah. */
class MutasiAkun extends Model
{
    protected $table = 'mutasi_akun';

    protected $fillable = ['tanggal', 'dari_akun_id', 'ke_akun_id', 'jumlah', 'catatan', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function dari(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'dari_akun_id');
    }

    public function ke(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'ke_akun_id');
    }
}
