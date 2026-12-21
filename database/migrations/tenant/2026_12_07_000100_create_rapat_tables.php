<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapat', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('judul', 150);
            $table->text('agenda')->nullable();
            $table->text('peserta')->nullable();
            $table->text('keputusan')->nullable();
            $table->timestamps();
        });

        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapat_id')->constrained('rapat')->cascadeOnDelete();
            $table->string('uraian', 255);
            $table->string('penanggung_jawab', 120)->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status', 10)->default('belum'); // belum, berjalan, selesai
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut');
        Schema::dropIfExists('rapat');
    }
};
