<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku zakat fitrah terpisah dari kas umum. Penerimaan dan setoran dicatat di sini, bukan di transaksi_kas.
        Schema::create('zakat_fitrah', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis', 12); // penerimaan atau setoran
            $table->string('muzakki', 120)->nullable();
            $table->unsignedInteger('jumlah_jiwa')->nullable();
            $table->unsignedBigInteger('nilai');
            $table->string('penyalur', 120)->nullable();
            $table->string('bukti_setor', 255)->nullable();
            $table->unsignedBigInteger('kuitansi_id')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zakat_fitrah');
    }
};
