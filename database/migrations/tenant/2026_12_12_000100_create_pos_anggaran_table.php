<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pos anggaran: rincian anggaran di dalam satu proyek (mis. hewan, pemotongan, distribusi daging).
        Schema::create('pos_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->unsignedBigInteger('anggaran')->default(0);
            $table->timestamps();

            $table->unique(['proyek_id', 'nama']);
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->foreignId('pos_id')->nullable()->after('proyek_id')->constrained('pos_anggaran')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pos_id');
        });
        Schema::dropIfExists('pos_anggaran');
    }
};
