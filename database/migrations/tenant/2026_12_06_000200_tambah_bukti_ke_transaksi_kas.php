<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            // Lampiran bukti (foto nota atau PDF), disimpan di penyimpanan privat lembaga.
            $table->string('bukti_path', 255)->nullable()->after('uraian');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropColumn('bukti_path');
        });
    }
};
