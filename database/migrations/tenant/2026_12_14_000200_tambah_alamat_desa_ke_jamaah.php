<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jamaah', function (Blueprint $table) {
            // Keduanya tidak wajib. "alamat" berisi alamat singkat termasuk RT/RW.
            $table->string('alamat', 255)->nullable()->after('kontak');
            $table->string('desa', 120)->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('jamaah', function (Blueprint $table) {
            $table->dropColumn(['alamat', 'desa']);
        });
    }
};
