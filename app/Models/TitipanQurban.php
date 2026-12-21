<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu gerak titipan qurban: setor dari penabung, kembali ke penabung, atau dipakai untuk membeli hewan. */
class TitipanQurban extends Model
{
    public const JENIS = [
        'setor' => 'Setoran',
        'kembali' => 'Pengembalian',
        'pakai' => 'Dipakai untuk hewan',
    ];

    protected $table = 'titipan_qurban';

    protected $fillable = [
        'penabung_id', 'tanggal', 'jenis', 'nilai', 'transaksi_id', 'proyek_id', 'bukti_path', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = ['tanggal' => 'date', 'nilai' => 'integer'];

    public function penabung(): BelongsTo
    {
        return $this->belongsTo(PenabungQurban::class, 'penabung_id');
    }
}
