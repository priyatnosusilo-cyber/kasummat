<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sub lembaga (unit), mis. Masjid B dan TPQ C di bawah satu lembaga. Kasnya tetap satu buku,
        // dibedakan per pos unit. unit_id kosong berarti pos umum lembaga.
        Schema::create('unit', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120)->unique();
            $table->string('jenis', 20)->default('lain');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('akun_id')->constrained('unit')->restrictOnDelete();
        });
        Schema::table('kuitansi', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('jenis')->constrained('unit')->restrictOnDelete();
        });
        Schema::table('proyek', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('nama')->constrained('unit')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['transaksi_kas', 'kuitansi', 'proyek'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropConstrainedForeignId('unit_id'));
        }
        Schema::dropIfExists('unit');
    }
};
