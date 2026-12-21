<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('telp', 30)->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas_santri')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Satu baris per guru per hari. Jam hanya diisi untuk yang hadir (jam datang).
        Schema::create('absen_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('status', 10);
            $table->time('jam')->nullable();
            $table->string('sumber', 10);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->unique(['guru_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absen_guru');
        Schema::dropIfExists('guru');
    }
};
