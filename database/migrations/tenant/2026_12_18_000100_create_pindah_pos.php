<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pindah dana antar pos sub lembaga. Uang tidak keluar dari kas, jadi bukan transaksi kas:
        // tidak dihitung sebagai penerimaan atau penggunaan. unit kosong berarti pos umum.
        Schema::create('pindah_pos', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('dari_unit_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->foreignId('ke_unit_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->string('alasan', 255);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindah_pos');
    }
};
