<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sub lembaga (unit) di bawah lembaga, mis. masjid atau TPQ dengan nama sendiri. */
class Unit extends Model
{
    public const JENIS = ['masjid' => 'Masjid / mushola', 'tpq' => 'TPQ / madrasah', 'lain' => 'Lainnya'];

    protected $table = 'unit';

    protected $fillable = ['nama', 'jenis', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    /** Unit yang sudah dipakai di kas, kuitansi, atau proyek tidak boleh dihapus, hanya dinonaktifkan. */
    public function terpakai(): bool
    {
        return TransaksiKas::query()->where('unit_id', $this->id)->exists()
            || Kuitansi::query()->where('unit_id', $this->id)->exists()
            || Proyek::query()->where('unit_id', $this->id)->exists()
            || Pinjaman::query()->where('unit_id', $this->id)->exists()
            || PindahPos::query()->where('dari_unit_id', $this->id)->orWhere('ke_unit_id', $this->id)->exists();
    }
}
