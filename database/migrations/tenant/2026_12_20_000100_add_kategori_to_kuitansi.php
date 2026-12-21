<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kuitansi', function (Blueprint $table) {
            $table->foreignId('kategori_id')->nullable()->after('jenis')->constrained('kategori_kas')->nullOnDelete();
        });

        // Kuitansi lama mengambil kategori dari transaksi kasnya.
        DB::statement('UPDATE kuitansi k JOIN transaksi_kas t ON t.id = k.transaksi_id SET k.kategori_id = t.kategori_id');
    }

    public function down(): void
    {
        Schema::table('kuitansi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_id');
        });
    }
};
