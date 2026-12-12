<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')
                ->unique()
                ->constrained('pengajuan_pendaftaran')
                ->cascadeOnDelete();
            $table->foreignId('jurusan_diterima_id')
                ->nullable()
                ->constrained('jurusan')
                ->restrictOnDelete();
            $table->foreignId('aturan_seleksi_id')
                ->constrained('aturan_seleksi')
                ->restrictOnDelete();
            $table->decimal('nilai_akhir', 8, 2)->nullable();
            $table->unsignedInteger('peringkat')->nullable();
            $table->string('status_hasil', 30)->default('PROSES');
            $table->timestamp('diproses_at')->nullable();
            $table->timestamps();
            $table->index('status_hasil');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_seleksi');
    }
};
