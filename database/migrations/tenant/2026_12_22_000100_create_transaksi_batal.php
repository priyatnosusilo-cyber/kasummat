<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Transaksi yang dibatalkan dipindah ke sini, jadi semua hitungan saldo otomatis tidak menyertakannya.
        Schema::create('transaksi_batal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id');
            $table->date('tanggal');
            $table->string('jenis', 10);
            $table->unsignedBigInteger('jumlah');
            $table->string('uraian', 255);
            $table->json('data');
            $table->string('alasan', 255);
            $table->unsignedBigInteger('dibatalkan_oleh')->nullable();
            $table->string('dibatalkan_nama', 150)->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_batal');
    }
};
