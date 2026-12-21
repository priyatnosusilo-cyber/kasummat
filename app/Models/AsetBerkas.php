<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto atau dokumen sebuah aset. Berkasnya tersimpan privat per lembaga. */
class AsetBerkas extends Model
{
    protected $table = 'aset_berkas';

    protected $fillable = ['aset_id', 'tipe', 'nama', 'path', 'ukuran'];
}
