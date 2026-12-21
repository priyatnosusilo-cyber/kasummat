<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Infaq berupa barang. Tidak masuk buku kas. Statusnya mengikuti catatan penggunaan:
 * belum dipakai, sebagian dipakai, atau seluruhnya sudah dipakai atau disalurkan.
 */
class InfaqBarang extends Model
{
    public const STATUS = [
        'diterima' => 'Diterima, belum dipakai',
        'sebagian' => 'Sebagian dipakai',
        'selesai' => 'Seluruhnya dipakai',
    ];

    protected $table = 'infaq_barang';

    protected $fillable = [
        'tanggal', 'jamaah_id', 'donatur', 'penerima', 'anonim', 'nama_barang', 'jumlah', 'satuan',
        'perkiraan_nilai', 'peruntukan', 'proyek_id', 'catatan', 'foto_path', 'dibuat_oleh',
    ];

    protected $casts = ['tanggal' => 'date', 'anonim' => 'boolean', 'jumlah' => 'integer', 'perkiraan_nilai' => 'integer'];

    public function jamaah(): BelongsTo
    {
        return $this->belongsTo(Jamaah::class, 'jamaah_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    /** Pengguna yang mencatat (dan menerbitkan nota). */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Nomor nota, mis. IFB-0007. */
    public function nomor(): string
    {
        return 'IFB-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function penggunaan(): HasMany
    {
        return $this->hasMany(InfaqBarangPenggunaan::class, 'infaq_barang_id')->orderBy('tanggal')->orderBy('id');
    }

    /** Jumlah yang sudah dipakai. Memakai hasil withSum('penggunaan', 'jumlah') bila sudah dimuat. */
    public function terpakai(): int
    {
        return (int) ($this->attributes['penggunaan_sum_jumlah'] ?? $this->penggunaan()->sum('jumlah'));
    }

    public function sisa(): int
    {
        return max(0, $this->jumlah - $this->terpakai());
    }

    /** @return 'diterima'|'sebagian'|'selesai' */
    public function status(): string
    {
        $terpakai = $this->terpakai();

        return match (true) {
            $terpakai <= 0 => 'diterima',
            $terpakai >= $this->jumlah => 'selesai',
            default => 'sebagian',
        };
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status()];
    }
}
