<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Modul;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * Satu baris = satu lembaga (masjid, lembaga ngaji, PCM, PRM, AUM).
 * Setiap lembaga punya database sendiri (database per tenant).
 *
 * @property string $id
 * @property string $nama
 * @property string|null $tipe
 * @property string|null $parent_id
 * @property string|null $ormas
 * @property string $sistem_hijriah
 * @property string|null $penyalur
 * @property string|null $nomor_mandat
 * @property array<int, string>|null $modul
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $casts = [
        'modul' => 'array',
        'lintang' => 'float',
        'bujur' => 'float',
        'dihapus_pada' => 'datetime',
    ];

    /** Kolom yang disimpan sebagai kolom tersendiri di tabel tenants. */
    public static function getCustomColumns(): array
    {
        return [
            'id', 'nama', 'tipe', 'parent_id', 'ormas', 'sistem_hijriah', 'penyalur',
            'nomor_mandat', 'alamat', 'lintang', 'bujur', 'modul', 'pendaftar_id', 'dihapus_pada',
        ];
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Inisial untuk lencana merek di header dan sidebar (maks. dua huruf). */
    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim((string) $this->nama)) ?: [];

        return collect($kata)
            ->filter()
            ->take(2)
            ->map(fn (string $k) => mb_strtoupper(mb_substr($k, 0, 1)))
            ->implode('') ?: '?';
    }

    /** Kode modul yang aktif: modul wajib ditambah pilihan lembaga (atau bawaan bila belum pernah diatur). */
    public function modulAktif(): array
    {
        $pilihan = $this->modul ?? Modul::bawaan();

        return array_values(array_unique([...Modul::wajib(), ...$pilihan]));
    }

    public function punyaModul(string $kode): bool
    {
        return in_array($kode, $this->modulAktif(), true);
    }
}
