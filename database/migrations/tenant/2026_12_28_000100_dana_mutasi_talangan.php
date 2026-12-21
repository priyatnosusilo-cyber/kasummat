<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pindah dana kini juga bisa dari atau ke proyek. Bila terisi, unit mengikuti unit proyeknya.
        Schema::table('pindah_pos', function (Blueprint $table) {
            $table->foreignId('dari_proyek_id')->nullable()->after('ke_unit_id')->constrained('proyek')->restrictOnDelete();
            $table->foreignId('ke_proyek_id')->nullable()->after('dari_proyek_id')->constrained('proyek')->restrictOnDelete();
            $table->foreignId('pinjaman_id')->nullable()->after('ke_proyek_id')->constrained('pinjaman')->restrictOnDelete();
        });

        // Pindah uang antar akun (mis. setor kas tunai ke bank): bukan penerimaan atau penggunaan.
        Schema::create('mutasi_akun', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('dari_akun_id')->constrained('akun_kas')->restrictOnDelete();
            $table->foreignId('ke_akun_id')->constrained('akun_kas')->restrictOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();
            $table->index('tanggal');
        });

        // Talangan: rencana pengembalian dan berkas akad.
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->date('rencana_selesai')->nullable()->after('catatan');
            $table->unsignedBigInteger('cicilan_bulanan')->nullable()->after('rencana_selesai');
            $table->string('akad_path')->nullable()->after('cicilan_bulanan');
        });

        // Jenis "ikhlas": pemberi talangan mengikhlaskan sisa utang. Mengurangi utang tanpa uang keluar.
        Schema::table('pinjaman_bayar', function (Blueprint $table) {
            $table->string('jenis', 10)->default('bayar')->after('pinjaman_id');
            $table->foreignId('akun_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_bayar', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->dropColumn(['rencana_selesai', 'cicilan_bulanan', 'akad_path']);
        });
        Schema::dropIfExists('mutasi_akun');
        Schema::table('pindah_pos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pinjaman_id');
            $table->dropConstrainedForeignId('ke_proyek_id');
            $table->dropConstrainedForeignId('dari_proyek_id');
        });
    }
};
