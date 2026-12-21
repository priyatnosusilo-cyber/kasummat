<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('infaq_barang', function (Blueprint $table) {
            $table->string('penerima', 120)->nullable()->after('donatur');
            $table->foreignId('proyek_id')->nullable()->after('peruntukan')->constrained('proyek')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('infaq_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proyek_id');
            $table->dropColumn('penerima');
        });
    }
};
