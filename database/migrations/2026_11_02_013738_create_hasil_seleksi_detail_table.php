<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_seleksi_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('hasil_seleksi_id')
                ->constrained('hasil_seleksi')
                ->cascadeOnDelete();

            $table->foreignId('jurusan_id')
                ->constrained('jurusan')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('urutan_pilihan');

            $table->decimal('nilai_akhir', 8, 2)->nullable();

            $table->unsignedInteger('peringkat')->nullable();

            $table->string('status', 30)->default('PROSES');

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(
                ['hasil_seleksi_id', 'jurusan_id'],
                'hasil_seleksi_jurusan_unique'
            );

            $table->unique(
                ['hasil_seleksi_id', 'urutan_pilihan'],
                'hasil_seleksi_urutan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_seleksi_detail');
    }
};
