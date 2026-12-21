<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aset', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jenis', 20);
            $table->foreignId('unit_id')->nullable()->constrained('unit')->nullOnDelete();
            $table->string('kondisi', 20)->default('baik');
            $table->string('penanggung_jawab', 120)->nullable();
            $table->string('asal', 10)->nullable();
            $table->string('pemberi', 150)->nullable();
            $table->date('tanggal_perolehan')->nullable();
            $table->unsignedBigInteger('nilai')->nullable();
            $table->string('surat_jenis', 80)->nullable();
            $table->string('surat_nomor', 120)->nullable();
            $table->date('surat_tanggal')->nullable();
            $table->string('alamat', 255)->nullable();
            // Koordinat "lintang, bujur" atau tautan peta.
            $table->string('lokasi', 500)->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('aset_berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->cascadeOnDelete();
            $table->string('tipe', 10);
            $table->string('nama', 200);
            $table->string('path', 255);
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset_berkas');
        Schema::dropIfExists('aset');
    }
};
