<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Peserta didik (santri TPQ). Data wali termasuk data pribadi, jadi hanya ditampilkan ke pengurus yang berhak. */
class Santri extends Model
{
    protected $table = 'santri';

    protected $fillable = ['nama', 'jenis_kelamin', 'tanggal_lahir', 'kelas_id', 'nama_wali', 'telp_wali', 'foto_path', 'aktif', 'bebas_infaq'];

    protected $casts = ['tanggal_lahir' => 'date', 'aktif' => 'boolean', 'bebas_infaq' => 'boolean'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasSantri::class, 'kelas_id');
    }
}
