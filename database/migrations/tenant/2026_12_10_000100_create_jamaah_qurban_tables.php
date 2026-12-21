<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar jamaah lembaga (dipakai untuk penabung qurban dan pilihan donatur).
        Schema::create('jamaah', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('kontak', 60)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('penabung_qurban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jamaah_id')->nullable()->constrained('jamaah')->nullOnDelete();
            $table->string('nama', 120);
            $table->unsignedBigInteger('target')->default(0);
            $table->string('status', 15)->default('aktif'); // aktif, selesai, dibatalkan
            $table->timestamps();
        });

        // Titipan: dana penabung yang belum menjadi pendapatan lembaga. Jenis: setor, kembali, pakai (untuk hewan).
        Schema::create('titipan_qurban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penabung_id')->constrained('penabung_qurban')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 10);
            $table->unsignedBigInteger('nilai');
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksi_kas')->nullOnDelete();
            $table->foreignId('proyek_id')->nullable()->constrained('proyek')->nullOnDelete();
            $table->string('bukti_path', 255)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('titipan_qurban');
        Schema::dropIfExists('penabung_qurban');
        Schema::dropIfExists('jamaah');
    }
};
