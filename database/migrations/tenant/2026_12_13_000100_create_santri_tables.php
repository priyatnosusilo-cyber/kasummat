<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_santri', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->unsignedSmallInteger('urutan')->default(100);
            $table->timestamps();
        });

        Schema::create('santri', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('jenis_kelamin', 1)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas_santri')->nullOnDelete();
            $table->string('nama_wali', 120);
            $table->string('telp_wali', 30)->nullable();
            // Foto disimpan di penyimpanan privat lembaga, hanya bisa dibuka pengurus yang login.
            $table->string('foto_path', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('santri');
        Schema::dropIfExists('kelas_santri');
    }
};
