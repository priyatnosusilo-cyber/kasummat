<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelas santri, mis. Jilid 1, Jilid 2, atau Tahfiz. Ketua atau sekretaris yang menambahkannya. */
class KelasSantri extends Model
{
    protected $table = 'kelas_santri';

    protected $fillable = ['nama', 'urutan', 'tarif_infaq'];

    public function santri(): HasMany
    {
        return $this->hasMany(Santri::class, 'kelas_id');
    }
}
