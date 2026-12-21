<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jejak perubahan keuangan. Hanya dicatat, tidak diubah atau dihapus dari aplikasi. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_log';

    protected $fillable = ['user_id', 'aksi', 'tabel', 'ref_id', 'detail'];

    protected $casts = ['detail' => 'array'];

    /** @param  array<string, mixed>|null  $detail */
    public static function catat(?int $userId, string $aksi, string $tabel, ?int $refId, ?array $detail = null): void
    {
        self::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'tabel' => $tabel,
            'ref_id' => $refId,
            'detail' => $detail,
        ]);
    }
}
