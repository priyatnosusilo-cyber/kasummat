<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu catatan penggunaan infaq barang: dipakai atau disalurkan untuk apa, kapan, dan berapa banyak. */
class InfaqBarangPenggunaan extends Model
{
    protected $table = 'infaq_barang_penggunaan';

    protected $fillable = ['infaq_barang_id', 'tanggal', 'jumlah', 'alokasi', 'proyek_id', 'catatan', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function infaq(): BelongsTo
    {
        return $this->belongsTo(InfaqBarang::class, 'infaq_barang_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }
}
