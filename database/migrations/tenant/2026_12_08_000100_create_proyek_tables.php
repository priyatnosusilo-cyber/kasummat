<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proyek adalah kantong dana di dalam buku kas yang sama. Tipe: umum atau kurban.
        Schema::create('proyek', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('tipe', 20)->default('umum');
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->unsignedBigInteger('anggaran')->default(0);
            $table->string('penanggung_jawab', 120)->nullable();
            $table->string('status', 15)->default('berjalan'); // rencana, berjalan, selesai, ditutup
            $table->timestamps();
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->foreignId('proyek_id')->nullable()->after('kategori_id')->constrained('proyek')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proyek_id');
        });
        Schema::dropIfExists('proyek');
    }
};
