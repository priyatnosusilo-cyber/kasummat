<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;

/**
 * Induk lembaga bersifat opsional dan tidak dibatasi tipe: lembaga apa pun boleh berdiri sendiri atau
 * berada di bawah lembaga lain. Satu-satunya yang dijaga adalah tidak boleh membentuk lingkaran.
 */
final class AturanHierarki
{
    /** True bila menaruh $lembaga di bawah $indukId akan membentuk lingkaran. */
    public static function membentukLingkaran(string $lembagaId, ?string $indukId): bool
    {
        $sekarang = $indukId;
        $dilihat = [];

        while ($sekarang !== null) {
            if ($sekarang === $lembagaId || in_array($sekarang, $dilihat, true)) {
                return true;
            }

            $dilihat[] = $sekarang;
            $sekarang = Tenant::query()->whereKey($sekarang)->value('parent_id');
        }

        return false;
    }
}
