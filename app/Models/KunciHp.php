<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu Kunci HP: menunggu dipasang (tautan atau otomatis), lalu aktif di satu HP sampai kedaluwarsa atau dicabut. */
class KunciHp extends Model
{
    protected $table = 'kunci_hp';

    protected $fillable = [
        'user_id', 'cara', 'tautan_hash', 'menunggu_sampai', 'dipasang_at', 'rahasia_hash',
        'berlaku_sampai', 'terakhir_dipakai', 'label', 'dicabut_at', 'alasan_cabut', 'dibuat_oleh',
    ];

    protected $casts = [
        'menunggu_sampai' => 'datetime',
        'dipasang_at' => 'datetime',
        'berlaku_sampai' => 'datetime',
        'terakhir_dipakai' => 'datetime',
        'dicabut_at' => 'datetime',
    ];

    protected $hidden = ['tautan_hash', 'rahasia_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aktif(): bool
    {
        return $this->dipasang_at !== null && $this->dicabut_at === null
            && $this->berlaku_sampai !== null && $this->berlaku_sampai->isFuture();
    }

    public function menunggu(): bool
    {
        return $this->dipasang_at === null && $this->dicabut_at === null
            && $this->menunggu_sampai !== null && $this->menunggu_sampai->isFuture();
    }

    /** @param  Builder<KunciHp>  $q */
    public function scopeAktif(Builder $q): void
    {
        $q->whereNotNull('dipasang_at')->whereNull('dicabut_at')->where('berlaku_sampai', '>', now());
    }

    /** @param  Builder<KunciHp>  $q */
    public function scopeMenunggu(Builder $q): void
    {
        $q->whereNull('dipasang_at')->whereNull('dicabut_at')->where('menunggu_sampai', '>', now());
    }
}
