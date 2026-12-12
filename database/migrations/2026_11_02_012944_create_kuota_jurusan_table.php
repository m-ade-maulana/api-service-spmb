<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuota_jurusan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->restrictOnDelete();

            $table->foreignId('jurusan_id')
                ->constrained('jurusan')
                ->restrictOnDelete();

            $table->unsignedInteger('jumlah_kuota');

            $table->timestamps();

            $table->unique(
                ['tahun_ajaran_id', 'jurusan_id'],
                'kuota_tahun_jurusan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuota_jurusan');
    }
};
