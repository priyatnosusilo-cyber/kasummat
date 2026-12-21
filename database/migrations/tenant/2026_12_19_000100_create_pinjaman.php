<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pinjaman dan talangan: uang kas berpindah, tetapi bukan penerimaan atau penggunaan.
        // talangan = kas meminjam dari orang; dipinjam = kas meminjamkan.
        Schema::create('pinjaman', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('nama', 120);
            $table->date('tanggal');
            $table->unsignedBigInteger('jumlah');
            $table->foreignId('akun_id')->constrained('akun_kas')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->string('catatan', 500)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });

        Schema::create('pinjaman_bayar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedBigInteger('jumlah');
            $table->foreignId('akun_id')->constrained('akun_kas')->restrictOnDelete();
            $table->string('catatan', 500)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjaman_bayar');
        Schema::dropIfExists('pinjaman');
    }
};
