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
        // Daftar jabatan takmir yang bisa diatur lembaga (tambah, ubah, nonaktifkan).
        Schema::create('jabatan_takmir', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $waktu = now();
        $awal = ['Ketua', 'Wakil ketua', 'Sekretaris', 'Wakil sekretaris', 'Bendahara', 'Wakil bendahara', 'Ketua bidang', 'Anggota'];
        foreach ($awal as $i => $nama) {
            DB::table('jabatan_takmir')->insert([
                'nama' => $nama, 'urutan' => ($i + 1) * 10, 'aktif' => true, 'created_at' => $waktu, 'updated_at' => $waktu,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan_takmir');
    }
};
