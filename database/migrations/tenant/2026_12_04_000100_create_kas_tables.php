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
        // Akun kas dan bank. Saldo awal diisi sekali saat pembukaan buku kas.
        Schema::create('akun_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('jenis', 10)->default('kas');
            $table->unsignedBigInteger('saldo_awal')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kategori_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('kelompok', 80)->nullable();
            $table->timestamps();
        });

        // Jumlah selalu bilangan bulat rupiah. Transaksi tidak diedit setelah bulannya ditutup.
        Schema::create('transaksi_kas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('akun_id')->constrained('akun_kas')->restrictOnDelete();
            $table->string('jenis', 10);
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_kas')->nullOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->string('uraian', 255);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });

        Schema::create('tutup_buku', function (Blueprint $table) {
            $table->id();
            $table->string('bulan', 7)->unique();
            $table->unsignedBigInteger('ditutup_oleh')->nullable();
            $table->timestamps();
        });

        // Jejak perubahan keuangan (blueprint bagian 4): siapa, kapan, dan apa yang berubah.
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi', 40);
            $table->string('tabel', 40);
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->json('detail')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        $waktu = now();
        DB::table('kategori_kas')->insert([
            ['nama' => 'Infaq jumat', 'kelompok' => 'Penerimaan', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Sedekah', 'kelompok' => 'Penerimaan', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Donasi lain', 'kelompok' => 'Penerimaan', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Listrik dan air', 'kelompok' => 'Operasional', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Kebersihan', 'kelompok' => 'Operasional', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Pemeliharaan', 'kelompok' => 'Operasional', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Kegiatan', 'kelompok' => 'Kegiatan', 'created_at' => $waktu, 'updated_at' => $waktu],
            ['nama' => 'Lainnya', 'kelompok' => 'Lainnya', 'created_at' => $waktu, 'updated_at' => $waktu],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('tutup_buku');
        Schema::dropIfExists('transaksi_kas');
        Schema::dropIfExists('kategori_kas');
        Schema::dropIfExists('akun_kas');
    }
};
