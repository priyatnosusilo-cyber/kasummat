<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Diisi saat ketua mengajukan hapus lembaga. Database dihapus setelah masa tenggang 30 hari.
            $table->timestamp('dihapus_pada')->nullable()->after('pendaftar_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('dihapus_pada');
        });
    }
};
