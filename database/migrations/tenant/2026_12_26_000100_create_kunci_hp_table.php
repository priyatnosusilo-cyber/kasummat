<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci HP: pengurus masuk tanpa mengetik email dan sandi. Ketua membuat tautan sekali pakai
 * (atau menandai "ingat HP yang sudah masuk"); HP yang memakainya diingat sampai satu tahun
 * dan bisa dicabut ketua kapan saja. Token dan rahasia hanya disimpan sebagai hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunci_hp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('cara', 10); // tautan, otomatis
            $table->string('tautan_hash', 64)->nullable()->unique();
            $table->dateTime('menunggu_sampai')->nullable();
            $table->dateTime('dipasang_at')->nullable();
            $table->string('rahasia_hash', 64)->nullable();
            $table->dateTime('berlaku_sampai')->nullable();
            $table->dateTime('terakhir_dipakai')->nullable();
            $table->string('label', 80)->nullable();
            $table->dateTime('dicabut_at')->nullable();
            $table->string('alasan_cabut', 20)->nullable(); // ketua, keluar, diganti, nonaktif
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'dicabut_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_hp');
    }
};
