<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Token acak untuk tautan tanda terima setoran qurban yang dibagikan ke penabung, tanpa login. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titipan_qurban', function (Blueprint $table) {
            $table->string('token', 40)->nullable()->unique()->after('jenis');
        });

        foreach (DB::table('titipan_qurban')->where('jenis', 'setor')->whereNull('token')->pluck('id') as $id) {
            DB::table('titipan_qurban')->where('id', $id)->update(['token' => Str::random(40)]);
        }
    }

    public function down(): void
    {
        Schema::table('titipan_qurban', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });
    }
};
