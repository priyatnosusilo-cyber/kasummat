<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pinjaman atau talangan beserta pembayarannya. */
class Pinjaman extends Model
{
    public const JENIS = [
        'talangan' => 'Talangan (kas meminjam)',
        'dipinjam' => 'Dipinjamkan (kas dipinjam orang)',
    ];

    protected $table = 'pinjaman';

    protected $fillable = ['jenis', 'nama', 'tanggal', 'jumlah', 'akun_id', 'unit_id', 'catatan', 'rencana_selesai', 'cicilan_bulanan', 'akad_path', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer', 'rencana_selesai' => 'date', 'cicilan_bulanan' => 'integer'];

    /** Alokasi talangan ke dana proyek, dicatat sebagai pindah dana. */
    public function alokasi(): HasMany
    {
        return $this->hasMany(PindahPos::class, 'pinjaman_id');
    }

    public function dibayar(): int
    {
        return (int) $this->bayar->where('jenis', '!=', 'ikhlas')->sum('jumlah');
    }

    public function diikhlaskan(): int
    {
        return (int) $this->bayar->where('jenis', 'ikhlas')->sum('jumlah');
    }

    /**
     * Yang semestinya sudah dibayar sampai hari ini menurut rencana cicilan bulanan
     * (mulai bulan setelah talangan diterima). Null bila tidak ada rencana.
     */
    public function targetSampaiKini(): ?int
    {
        if ($this->jenis !== 'talangan' || ! $this->cicilan_bulanan) {
            return null;
        }

        $bulan = max(0, (int) $this->tanggal->copy()->startOfMonth()->diffInMonths(now()->startOfMonth()));

        return min($this->jumlah, $bulan * $this->cicilan_bulanan);
    }

    public function bayar(): HasMany
    {
        return $this->hasMany(PinjamanBayar::class, 'pinjaman_id')->orderBy('tanggal')->orderBy('id');
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function sisa(): int
    {
        return $this->jumlah - (int) $this->bayar->sum('jumlah');
    }
}
