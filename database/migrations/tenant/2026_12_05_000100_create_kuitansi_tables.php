<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan lembaga untuk kuitansi: kode nomor, nama bendahara, ambang materai.
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 60)->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        // Nomor terakhir per jenis dan tahun. Dikunci saat menerbitkan agar nomor tidak pernah kembar.
        Schema::create('nomor_seri_kuitansi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('terakhir')->default(0);
            $table->unique(['jenis', 'tahun']);
        });

        // Kuitansi tidak diedit. Koreksi dilakukan dengan membatalkan (void) lalu menerbitkan nomor baru.
        Schema::create('kuitansi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('nomor', 60)->unique();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');
            $table->date('tanggal');
            $table->string('donatur', 120)->nullable();
            $table->boolean('anonim')->default(false);
            $table->unsignedBigInteger('jumlah');
            $table->text('terbilang');
            $table->string('uraian', 255)->nullable();
            $table->boolean('bermaterai')->default(false);
            $table->string('bendahara_nama', 120)->nullable();
            $table->string('token', 40)->unique();
            $table->unsignedBigInteger('transaksi_id')->nullable();
            $table->string('status', 10)->default('aktif');
            $table->string('void_alasan', 255)->nullable();
            $table->unsignedBigInteger('void_oleh')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->unique(['jenis', 'tahun', 'nomor_urut']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuitansi');
        Schema::dropIfExists('nomor_seri_kuitansi');
        Schema::dropIfExists('pengaturan');
    }
};
