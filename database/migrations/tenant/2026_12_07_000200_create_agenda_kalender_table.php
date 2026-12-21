<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_kalender', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('judul', 150);
            $table->string('jenis', 20)->default('umum'); // libur, hari_besar, umum
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_kalender');
    }
};
