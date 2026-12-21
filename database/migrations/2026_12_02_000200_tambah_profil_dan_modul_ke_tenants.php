<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('tipe', 30)->nullable()->after('nama');
            $table->string('parent_id')->nullable()->after('tipe');
            $table->string('ormas', 60)->nullable()->after('parent_id');
            $table->string('sistem_hijriah', 10)->default('khgt')->after('ormas');
            $table->string('penyalur', 120)->default('KLL Sukorejo')->after('sistem_hijriah');
            $table->string('nomor_mandat', 60)->nullable()->after('penyalur');
            $table->string('alamat', 255)->nullable()->after('nomor_mandat');
            $table->decimal('lintang', 10, 7)->nullable()->after('alamat');
            $table->decimal('bujur', 10, 7)->nullable()->after('lintang');
            $table->json('modul')->nullable()->after('bujur');
            $table->unsignedBigInteger('pendaftar_id')->nullable()->after('modul');

            $table->foreign('parent_id')->references('id')->on('tenants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn([
                'tipe', 'parent_id', 'ormas', 'sistem_hijriah', 'penyalur',
                'nomor_mandat', 'alamat', 'lintang', 'bujur', 'modul', 'pendaftar_id',
            ]);
        });
    }
};
