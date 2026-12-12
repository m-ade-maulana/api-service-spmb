<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_nilai_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_seleksi_id')
                ->constrained('hasil_seleksi')
                ->cascadeOnDelete();
            $table->string('komponen', 100);
            $table->decimal('nilai', 8, 2);
            $table->decimal('bobot', 5, 2);
            $table->decimal('nilai_terbobot', 8, 2);
            $table->timestamps();
            $table->index('hasil_seleksi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_nilai_seleksi');
    }
};
