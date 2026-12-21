<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Pengguna nonaktif tidak bisa masuk, tetapi riwayat "dicatat oleh" tetap utuh.
            $table->timestamp('nonaktif_pada')->nullable()->after('tab_akses');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nonaktif_pada');
        });
    }
};
