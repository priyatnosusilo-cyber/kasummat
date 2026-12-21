<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_takmir', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->string('sk_nomor', 80)->nullable();
            $table->date('sk_tanggal')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Satu baris = satu orang di satu jabatan. Pergantian: isi tanggal selesai pada baris lama, lalu tambah baris baru.
        Schema::create('pengurus_takmir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_takmir')->restrictOnDelete();
            $table->string('jabatan', 80);
            $table->string('bidang', 80)->nullable();
            $table->string('nama', 120);
            $table->string('kontak', 60)->nullable();
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengurus_takmir');
        Schema::dropIfExists('periode_takmir');
    }
};
