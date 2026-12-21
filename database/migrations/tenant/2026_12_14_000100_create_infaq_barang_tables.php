<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Infaq berupa barang. Tidak masuk buku kas; nilai hanya perkiraan untuk catatan.
        Schema::create('infaq_barang', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('jamaah_id')->nullable()->constrained('jamaah')->nullOnDelete();
            $table->string('donatur', 120)->nullable();
            $table->boolean('anonim')->default(false);
            $table->string('nama_barang', 150);
            $table->unsignedInteger('jumlah');
            $table->string('satuan', 30);
            $table->unsignedBigInteger('perkiraan_nilai')->nullable();
            // Tujuan yang diinginkan donatur atau rencana alokasi, mis. "untuk renovasi serambi".
            $table->string('peruntukan', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->string('foto_path', 255)->nullable();
            $table->foreignId('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });

        // Catatan penggunaan: barang dipakai atau disalurkan untuk apa, kapan, dan berapa banyak.
        Schema::create('infaq_barang_penggunaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('infaq_barang_id')->constrained('infaq_barang')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('jumlah');
            $table->string('alokasi', 200);
            $table->foreignId('proyek_id')->nullable()->constrained('proyek')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('infaq_barang_penggunaan');
        Schema::dropIfExists('infaq_barang');
    }
};
