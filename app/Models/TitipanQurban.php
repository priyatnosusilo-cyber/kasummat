<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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
        'penabung_id', 'tanggal', 'jenis', 'token', 'nilai', 'transaksi_id', 'proyek_id', 'bukti_path', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = ['tanggal' => 'date', 'nilai' => 'integer'];

    /** Setoran mendapat token acak untuk tautan tanda terima yang dibagikan ke penabung. */
    protected static function booted(): void
    {
        static::creating(function (TitipanQurban $t) {
            if ($t->jenis === 'setor' && empty($t->token)) {
                $t->token = Str::random(40);
            }
        });
    }

    public function penabung(): BelongsTo
    {
        return $this->belongsTo(PenabungQurban::class, 'penabung_id');
    }
}
