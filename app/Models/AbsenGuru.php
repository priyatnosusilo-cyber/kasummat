<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kehadiran seorang guru pada satu hari. */
class AbsenGuru extends Model
{
    public const STATUS = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

    protected $table = 'absen_guru';

    protected $fillable = ['guru_id', 'tanggal', 'status', 'jam', 'sumber', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date'];

    /** Jam datang tanpa detik, atau teks kosong. */
    public function jamPendek(): string
    {
        return $this->jam === null ? '' : substr((string) $this->jam, 0, 5);
    }
}
