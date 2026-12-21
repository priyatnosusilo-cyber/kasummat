<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petugas_ibadah', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('kontak', 60)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Satu baris = satu jenis tugas pada satu tanggal. Jenis: imam_sholat, muadzin, khatib_jumat, imam_jumat.
        Schema::create('jadwal_ibadah', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->foreignId('petugas_id')->nullable()->constrained('petugas_ibadah')->nullOnDelete();
            $table->foreignId('pengganti_id')->nullable()->constrained('petugas_ibadah')->nullOnDelete();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['tanggal', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_ibadah');
        Schema::dropIfExists('petugas_ibadah');
    }
};
