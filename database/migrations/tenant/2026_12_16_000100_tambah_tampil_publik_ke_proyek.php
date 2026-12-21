<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyek', function (Blueprint $table) {
            // Ketua memilih proyek mana yang ditampilkan di halaman publik; bawaan tidak ditampilkan.
            $table->boolean('tampil_publik')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('proyek', fn (Blueprint $t) => $t->dropColumn('tampil_publik'));
    }
};
