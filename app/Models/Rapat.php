<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ringkasan satu rapat: agenda, peserta, keputusan, dan tindak lanjutnya. */
class Rapat extends Model
{
    protected $table = 'rapat';

    protected $fillable = ['tanggal', 'judul', 'agenda', 'peserta', 'keputusan'];

    protected $casts = ['tanggal' => 'date'];

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'rapat_id')->orderBy('id');
    }
}
