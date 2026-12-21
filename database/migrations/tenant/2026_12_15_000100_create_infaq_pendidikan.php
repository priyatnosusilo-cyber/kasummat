<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas_santri', function (Blueprint $table) {
            // Tarif per bulan bersifat opsional; tanpa tarif, rekap hanya mencatat apa yang masuk.
            $table->unsignedInteger('tarif_infaq')->nullable()->after('urutan');
        });

        Schema::table('santri', function (Blueprint $table) {
            $table->boolean('bebas_infaq')->default(false)->after('aktif');
        });

        Schema::create('infaq_pendidikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->char('bulan', 7); // YYYY-MM: bulan yang dibayar
            $table->date('tanggal');
            $table->unsignedBigInteger('jumlah');
            $table->foreignId('kuitansi_id')->constrained('kuitansi')->restrictOnDelete();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index(['santri_id', 'bulan']);
            $table->index('bulan');
        });

        if (! DB::table('kategori_kas')->where('nama', 'Infaq pendidikan')->exists()) {
            DB::table('kategori_kas')->insert(['nama' => 'Infaq pendidikan', 'kelompok' => 'Penerimaan', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('infaq_pendidikan');
        Schema::table('santri', fn (Blueprint $t) => $t->dropColumn('bebas_infaq'));
        Schema::table('kelas_santri', fn (Blueprint $t) => $t->dropColumn('tarif_infaq'));
    }
};
