<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Agenda kalender umum (D2): libur nasional, hari besar, dan kegiatan lintas ormas. */
class AgendaKalender extends Model
{
    public const JENIS = [
        'libur' => 'Libur nasional',
        'hari_besar' => 'Hari besar',
        'kajian' => 'Kajian',
        'umum' => 'Agenda',
    ];

    protected $table = 'agenda_kalender';

    protected $fillable = ['tanggal', 'judul', 'jenis'];

    protected $casts = ['tanggal' => 'date'];
}
